<?php

namespace App\Http\Controllers;

use App\Services\SupabaseStorageService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;
use Exception;

/**
 * TaskController handles all task-related CRUD operations
 * All endpoints require Supabase JWT authentication
 */
class TaskController extends Controller
{
    private SupabaseStorageService $storageService;

    public function __construct(SupabaseStorageService $storageService)
    {
        $this->storageService = $storageService;
    }

    /**
     * Get authenticated user info
     * GET /api/me
     *
     * @param Request $request Request object with supabaseUserId and supabaseUser properties
     * @return \Illuminate\Http\JsonResponse
     */
    public function me(Request $request)
    {
        /** @var string $supabaseUserId */
        $supabaseUserId = $request->supabaseUserId ?? null;

        /** @var object $supabaseUser */
        $supabaseUser = $request->supabaseUser ?? null;

        return response()->json([
            'user_id' => $supabaseUserId,
            'user' => (array) $supabaseUser,
        ]);
    }

    /**
     * List all tasks assigned to the authenticated user with optional filtering and pagination
     * GET /api/tasks?priority=high&due_date_from=2024-01-01&due_date_to=2024-12-31&per_page=10&page=1
     */
    public function index(Request $request)
    {
        try {
            $userId = $request->supabaseUserId;
            $perPage = (int) $request->query('per_page', 15);
            $page = (int) $request->query('page', 1);
            $priority = $request->query('priority');
            $dueDateFrom = $request->query('due_date_from');
            $dueDateTo = $request->query('due_date_to');
            $isCompleted = $request->query('is_completed');

            // Validate pagination parameters
            $perPage = min($perPage, 100); // Max 100 items per page
            $perPage = max($perPage, 1);   // Min 1 item per page
            $page = max($page, 1);          // Min page 1

            $query = DB::table('tasks')
                ->where(function ($q) use ($userId) {
                    // Tasks assigned to user OR created by user
                    $q->where('assignee_id', $userId)
                        ->orWhere('creator_id', $userId);
                });

            // Apply filters
            if ($priority) {
                $query->where('priority', $priority);
            }

            if ($dueDateFrom) {
                $query->whereDate('due_date', '>=', $dueDateFrom);
            }

            if ($dueDateTo) {
                $query->whereDate('due_date', '<=', $dueDateTo);
            }

            if ($isCompleted !== null) {
                $query->where('is_completed', filter_var($isCompleted, FILTER_VALIDATE_BOOLEAN));
            }

            // Get total count before pagination
            $total = $query->count();

            // Apply pagination
            $tasks = $query->orderBy('due_date')
                ->offset(($page - 1) * $perPage)
                ->limit($perPage)
                ->get();

            // Add signed URLs for attachments
            $tasks = $tasks->map(function ($task) {
                if ($task->attachment_key) {
                    $task->attachment_url = $this->storageService->getSignedUrl(
                        $task->attachment_key,
                        60 // 60 second expiration
                    );
                }
                return $task;
            });

            return response()->json([
                'data' => $tasks,
                'pagination' => [
                    'total' => $total,
                    'per_page' => $perPage,
                    'current_page' => $page,
                    'last_page' => (int) ceil($total / $perPage),
                    'from' => $total > 0 ? (($page - 1) * $perPage) + 1 : null,
                    'to' => $total > 0 ? min($page * $perPage, $total) : null,
                ],
            ]);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve tasks',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get a single task by ID
     * GET /api/tasks/{id}
     */
    public function show(Request $request, string $id)
    {
        try {
            $userId = $request->supabaseUserId;

            $task = DB::table('tasks')
                ->where('id', $id)
                ->first();

            if (!$task) {
                return response()->json([
                    'message' => 'Task not found',
                ], 404);
            }

            // Check authorization: creator or assignee can view
            if ($task->creator_id !== $userId && $task->assignee_id !== $userId) {
                return response()->json([
                    'message' => 'Unauthorized',
                ], 403);
            }

            // Add signed URL if attachment exists
            if ($task->attachment_key) {
                $task->attachment_url = $this->storageService->getSignedUrl(
                    $task->attachment_key,
                    60
                );
            }

            return response()->json($task);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve task',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Create a new task with optional file upload
     * POST /api/tasks
     */
    public function store(Request $request)
    {
        try {
            // Validate input
            $validated = $request->validate([
                'title' => 'required|string|max:255',
                'description' => 'nullable|string',
                'due_date' => 'required|date_format:Y-m-d H:i:s',
                'assignee_id' => 'required|uuid',
                'priority' => 'required|in:low,medium,high',
                'attachment' => 'nullable|file|mimes:jpeg,png,pdf|max:10240',
            ]);

            $taskId = Uuid::uuid4()->toString();
            $userId = $request->supabaseUserId;
            $attachmentKey = null;
            $attachmentMime = null;

            // Handle file upload if present
            if ($request->hasFile('attachment')) {
                try {
                    $uploadResult = $this->storageService->upload(
                        $request->file('attachment'),
                        $taskId
                    );
                    $attachmentKey = $uploadResult['path'];
                    $attachmentMime = $uploadResult['mime_type'];
                } catch (Exception $e) {
                    return response()->json([
                        'message' => 'File upload failed',
                        'errors' => ['attachment' => [$e->getMessage()]],
                    ], 422);
                }
            }

            // Insert task into database
            DB::table('tasks')->insert([
                'id' => $taskId,
                'creator_id' => $userId,
                'assignee_id' => $validated['assignee_id'],
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'due_date' => $validated['due_date'],
                'priority' => $validated['priority'],
                'is_completed' => false,
                'attachment_key' => $attachmentKey,
                'attachment_mime' => $attachmentMime,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $task = DB::table('tasks')->where('id', $taskId)->first();

            if ($task->attachment_key) {
                $task->attachment_url = $this->storageService->getSignedUrl(
                    $task->attachment_key,
                    60
                );
            }

            return response()->json($task, 201);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (Exception $e) {
            \Log::error('Task creation error', ['error' => $e->getMessage()]);
            return response()->json([
                'message' => 'Failed to create task',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update a task
     * PUT /api/tasks/{id}
     */
    public function update(Request $request, string $id)
    {
        try {
            $userId = $request->supabaseUserId;

            // Get existing task
            $task = DB::table('tasks')->where('id', $id)->first();

            if (!$task) {
                return response()->json([
                    'message' => 'Task not found',
                ], 404);
            }

            // Check authorization: only assignee can mark complete, creator can edit
            $canUpdate = $task->creator_id === $userId;
            $canMarkComplete = $task->assignee_id === $userId;

            // Validate input
            $rules = [
                'title' => 'sometimes|string|max:255',
                'description' => 'nullable|string',
                'due_date' => 'sometimes|date_format:Y-m-d H:i:s',
                'priority' => 'sometimes|in:low,medium,high',
                'is_completed' => 'sometimes|boolean',
            ];

            $validated = $request->validate($rules);

            // Check completion permission
            if (isset($validated['is_completed']) && !$canMarkComplete && !$canUpdate) {
                return response()->json([
                    'message' => 'Unauthorized to mark task as complete',
                ], 403);
            }

            // Check edit permission
            if ($request->has('title') && !$canUpdate) {
                return response()->json([
                    'message' => 'Unauthorized to edit task',
                ], 403);
            }

            // Prepare update data
            $updateData = array_filter($validated, function ($value) {
                return $value !== null;
            });
            $updateData['updated_at'] = now();

            // Update task
            DB::table('tasks')->where('id', $id)->update($updateData);

            $updatedTask = DB::table('tasks')->where('id', $id)->first();

            if ($updatedTask->attachment_key) {
                $updatedTask->attachment_url = $this->storageService->getSignedUrl(
                    $updatedTask->attachment_key,
                    60
                );
            }

            return response()->json($updatedTask);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Failed to update task',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Generate a signed upload URL for direct file upload to Supabase Storage
     * POST /api/signed-upload-url
     *
     * Response: { "upload_url": "https://...", "file_path": "tasks/{uuid}/{filename}" }
     * Frontend can then PUT the file directly to Supabase Storage using this URL
     */
    public function signedUploadUrl(Request $request)
    {
        try {
            // Validate filename and MIME type
            $validated = $request->validate([
                'filename' => 'required|string|max:255',
                'mime_type' => 'required|in:image/jpeg,image/png,application/pdf',
            ]);

            $userId = $request->supabaseUserId;
            $taskId = Uuid::uuid4()->toString();

            // Construct file path
            $filePath = "tasks/{$taskId}/" . basename($validated['filename']);

            try {
                // Generate signed upload URL from storage service
                $uploadUrl = $this->storageService->getSignedUploadUrl($filePath);

                return response()->json([
                    'task_id' => $taskId,
                    'file_path' => $filePath,
                    'upload_url' => $uploadUrl,
                    'expires_in' => 3600, // 1 hour expiration
                    'instructions' => 'PUT your file to the upload_url, then create task with this file_path',
                ]);
            } catch (Exception $e) {
                return response()->json([
                    'message' => 'Failed to generate signed URL',
                    'error' => $e->getMessage(),
                ], 500);
            }
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        }
    }

    /**
     * Delete a task (creator only)
     * DELETE /api/tasks/{id}
     */
    public function destroy(Request $request, string $id)
    {
        try {
            $userId = $request->supabaseUserId;

            // Get task
            $task = DB::table('tasks')->where('id', $id)->first();

            if (!$task) {
                return response()->json([
                    'message' => 'Task not found',
                ], 404);
            }

            // Only creator can delete
            if ($task->creator_id !== $userId) {
                return response()->json([
                    'message' => 'Unauthorized: only creator can delete task',
                ], 403);
            }

            // Delete attachment if exists
            if ($task->attachment_key) {
                try {
                    $this->storageService->delete($task->attachment_key);
                } catch (Exception $e) {
                    \Log::warning('Failed to delete attachment', [
                        'path' => $task->attachment_key,
                        'error' => $e->getMessage(),
                    ]);
                    // Don't fail the task deletion if file deletion fails
                }
            }

            // Delete task
            DB::table('tasks')->where('id', $id)->delete();

            return response()->json([
                'message' => 'Task deleted successfully',
            ]);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Failed to delete task',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
