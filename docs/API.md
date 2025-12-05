# Supabase Task API Documentation

Complete API documentation for the Task Management API integrated with Supabase Auth, Postgres, and Storage.

---

## Table of Contents

1. [Authentication](#authentication)
2. [Base URL](#base-url)
3. [Required Headers](#required-headers)
4. [Endpoints](#endpoints)
5. [Request/Response Examples](#requestresponse-examples)
6. [Error Handling](#error-handling)
7. [File Upload](#file-upload)
8. [Signed URLs](#signed-urls)

---

## Authentication

### Supabase Auth Login (Frontend)

Users authenticate through Supabase Auth first. This is typically done on the frontend:

```javascript
// Frontend - Sign up
const { data, error } = await supabase.auth.signUp({
  email: 'user@example.com',
  password: 'securepassword123'
});

// Frontend - Sign in
const { data, error } = await supabase.auth.signInWithPassword({
  email: 'user@example.com',
  password: 'securepassword123'
});

// Get the JWT token
const { data } = await supabase.auth.getSession();
const token = data.session.access_token;

// Use token in API requests
const response = await fetch('http://localhost:8000/api/tasks', {
  headers: {
    'Authorization': `Bearer ${token}`
  }
});
```

### Token Verification

The backend verifies the JWT token using:
1. Fetching JWKS from: `https://<project_ref>.supabase.co/auth/v1/.well-known/jwks.json`
2. RS256 signature verification
3. Token expiration validation

If verification fails, a 401 Unauthorized response is returned.

---

## Base URL

```
http://localhost:8000/api
```

For production, replace with your deployment URL.

---

## Required Headers

All requests (except unauthenticated endpoints) must include:

```
Authorization: Bearer <your_jwt_token>
Content-Type: application/json
```

Example:
```
Authorization: Bearer eyJhbGciOiJSUzI1NiIsInR5cCI6IkpXVCJ...
Content-Type: application/json
```

---

## Endpoints

### 1. Get Authenticated User Info

**GET** `/api/me`

Returns information about the authenticated user from the JWT token.

**Request:**
```bash
curl -X GET http://localhost:8000/api/me \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -H "Content-Type: application/json"
```

**Response (200 OK):**
```json
{
  "user_id": "550e8400-e29b-41d4-a716-446655440000",
  "user": {
    "sub": "550e8400-e29b-41d4-a716-446655440000",
    "email": "user@example.com",
    "email_confirmed_at": "2024-01-15T10:30:00Z",
    "iat": 1705318200,
    "exp": 1705321800
  }
}
```

---

### 2. List Tasks (with Filtering & Pagination)

**GET** `/api/tasks`

Returns all tasks assigned to or created by the authenticated user with optional filtering and pagination.

**Query Parameters:**
- `priority` (optional): Filter by priority - `low`, `medium`, or `high`
- `due_date_from` (optional): Filter tasks due on or after this date (format: `YYYY-MM-DD`)
- `due_date_to` (optional): Filter tasks due on or before this date (format: `YYYY-MM-DD`)
- `is_completed` (optional): Filter by completion status - `true` or `false`
- `per_page` (optional): Items per page (default: 15, max: 100)
- `page` (optional): Page number (default: 1)

**Request Examples:**
```bash
# Get all tasks
curl -X GET http://localhost:8000/api/tasks \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -H "Content-Type: application/json"

# Filter by priority
curl -X GET 'http://localhost:8000/api/tasks?priority=high' \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"

# Filter by due date range
curl -X GET 'http://localhost:8000/api/tasks?due_date_from=2024-01-01&due_date_to=2024-12-31' \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"

# Pagination
curl -X GET 'http://localhost:8000/api/tasks?per_page=10&page=2' \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"

# Combined filters
curl -X GET 'http://localhost:8000/api/tasks?priority=high&is_completed=false&per_page=20&page=1' \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

**Response (200 OK):**
```json
{
  "data": [
    {
      "id": "123e4567-e89b-12d3-a456-426614174000",
      "creator_id": "550e8400-e29b-41d4-a716-446655440000",
      "assignee_id": "660e8400-e29b-41d4-a716-446655440001",
      "title": "Complete Project Report",
      "description": "Finalize quarterly report",
      "due_date": "2024-02-28 17:00:00+00",
      "priority": "high",
      "is_completed": false,
      "attachment_key": "tasks/123e4567-e89b-12d3-a456-426614174000/report.pdf",
      "attachment_mime": "application/pdf",
      "attachment_url": "https://project-ref.supabase.co/storage/v1/object/sign/attachments/tasks/123e4567-e89b-12d3-a456-426614174000/report.pdf?token=...",
      "created_at": "2024-01-15 10:00:00+00",
      "updated_at": "2024-01-15 10:00:00+00"
    }
  ],
  "pagination": {
    "total": 42,
    "per_page": 15,
    "current_page": 1,
    "last_page": 3,
    "from": 1,
    "to": 15
  }
}
```

---

### 3. Get Single Task

**GET** `/api/tasks/{id}`

Returns a specific task. Only creator or assignee can view.

**Request:**
```bash
curl -X GET http://localhost:8000/api/tasks/123e4567-e89b-12d3-a456-426614174000 \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -H "Content-Type: application/json"
```

**Response (200 OK):**
```json
{
  "id": "123e4567-e89b-12d3-a456-426614174000",
  "creator_id": "550e8400-e29b-41d4-a716-446655440000",
  "assignee_id": "660e8400-e29b-41d4-a716-446655440001",
  "title": "Complete Project Report",
  "description": "Finalize quarterly report",
  "due_date": "2024-02-28 17:00:00+00",
  "priority": "high",
  "is_completed": false,
  "attachment_key": "tasks/123e4567-e89b-12d3-a456-426614174000/report.pdf",
  "attachment_mime": "application/pdf",
  "attachment_url": "https://...",
  "created_at": "2024-01-15 10:00:00+00",
  "updated_at": "2024-01-15 10:00:00+00"
}
```

**Error Response (403 Forbidden):**
```json
{
  "message": "Unauthorized"
}
```

**Error Response (404 Not Found):**
```json
{
  "message": "Task not found"
}
```

---

### 4. Create Task with Optional File Upload

**POST** `/api/tasks`

Creates a new task. Optionally upload a file attachment (JPEG, PNG, PDF, max 10MB).

**Request Body:**
```json
{
  "title": "Design Homepage",
  "description": "Create responsive design mockups",
  "due_date": "2024-02-15 17:00:00",
  "assignee_id": "660e8400-e29b-41d4-a716-446655440001",
  "priority": "medium"
}
```

**With File Upload (multipart/form-data):**

```bash
curl -X POST http://localhost:8000/api/tasks \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -F "title=Design Homepage" \
  -F "description=Create responsive design mockups" \
  -F "due_date=2024-02-15 17:00:00" \
  -F "assignee_id=660e8400-e29b-41d4-a716-446655440001" \
  -F "priority=medium" \
  -F "attachment=@/path/to/design.pdf"
```

**Validation Rules:**
- `title` - Required, string, max 255 characters
- `description` - Optional, string
- `due_date` - Required, format: YYYY-MM-DD HH:MM:SS
- `assignee_id` - Required, valid UUID
- `priority` - Required, one of: low, medium, high
- `attachment` - Optional, file, max 10MB, MIME: image/jpeg, image/png, application/pdf

**Response (201 Created):**
```json
{
  "id": "123e4567-e89b-12d3-a456-426614174000",
  "creator_id": "550e8400-e29b-41d4-a716-446655440000",
  "assignee_id": "660e8400-e29b-41d4-a716-446655440001",
  "title": "Design Homepage",
  "description": "Create responsive design mockups",
  "due_date": "2024-02-15 17:00:00+00",
  "priority": "medium",
  "is_completed": false,
  "attachment_key": "tasks/123e4567-e89b-12d3-a456-426614174000/design.pdf",
  "attachment_mime": "application/pdf",
  "attachment_url": "https://project-ref.supabase.co/storage/v1/object/sign/attachments/tasks/123e4567-e89b-12d3-a456-426614174000/design.pdf?token=...",
  "created_at": "2024-01-15 10:30:00+00",
  "updated_at": "2024-01-15 10:30:00+00"
}
```

**Error Response (422 Unprocessable Entity):**
```json
{
  "message": "Validation failed",
  "errors": {
    "title": ["The title field is required"],
    "due_date": ["The due date field is required"],
    "attachment": ["File size exceeds 10MB limit"]
  }
}
```

---

### 5. Update Task

**PUT** `/api/tasks/{id}`

Updates a task. Only the creator can edit most fields. Only the assignee can mark as completed.

**Request Body (partial update):**
```json
{
  "is_completed": true
}
```

Or:
```json
{
  "title": "Design Homepage - Updated",
  "description": "Create responsive design mockups",
  "priority": "high"
}
```

**Request:**
```bash
curl -X PUT http://localhost:8000/api/tasks/123e4567-e89b-12d3-a456-426614174000 \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "is_completed": true
  }'
```

**Response (200 OK):**
```json
{
  "id": "123e4567-e89b-12d3-a456-426614174000",
  "creator_id": "550e8400-e29b-41d4-a716-446655440000",
  "assignee_id": "660e8400-e29b-41d4-a716-446655440001",
  "title": "Design Homepage",
  "description": "Create responsive design mockups",
  "due_date": "2024-02-15 17:00:00+00",
  "priority": "medium",
  "is_completed": true,
  "attachment_key": "tasks/123e4567-e89b-12d3-a456-426614174000/design.pdf",
  "attachment_mime": "application/pdf",
  "attachment_url": "https://...",
  "created_at": "2024-01-15 10:30:00+00",
  "updated_at": "2024-01-15 10:45:00+00"
}
```

**Error Response (403 Forbidden):**
```json
{
  "message": "Unauthorized: only creator can delete task"
}
```

---

### 6. Delete Task

**DELETE** `/api/tasks/{id}`

Deletes a task. Only the creator can delete. This also removes associated file attachments.

**Request:**
```bash
curl -X DELETE http://localhost:8000/api/tasks/123e4567-e89b-12d3-a456-426614174000 \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -H "Content-Type: application/json"
```

**Response (200 OK):**
```json
{
  "message": "Task deleted successfully"
}
```

**Error Response (403 Forbidden):**
```json
{
  "message": "Unauthorized: only creator can delete task"
}
```

**Error Response (404 Not Found):**
```json
{
  "message": "Task not found"
}
```

---

## Request/Response Examples

### Example 1: Create a Task with File Upload using Postman

1. **Set Request Type**: POST
2. **URL**: `http://localhost:8000/api/tasks`
3. **Headers**:
   ```
   Authorization: Bearer eyJhbGciOiJSUzI1NiIsInR5cCI6IkpXVCJ...
   ```
4. **Body** (select form-data):
   - Key: `title` (Text) → Value: `Design Homepage`
   - Key: `description` (Text) → Value: `Create responsive design mockups`
   - Key: `due_date` (Text) → Value: `2024-02-15 17:00:00`
   - Key: `assignee_id` (Text) → Value: `660e8400-e29b-41d4-a716-446655440001`
   - Key: `priority` (Text) → Value: `medium`
   - Key: `attachment` (File) → Select File → `/path/to/design.pdf`

### Example 2: Mark Task as Complete

1. **Set Request Type**: PUT
2. **URL**: `http://localhost:8000/api/tasks/123e4567-e89b-12d3-a456-426614174000`
3. **Headers**:
   ```
   Authorization: Bearer YOUR_JWT_TOKEN
   Content-Type: application/json
   ```
4. **Body** (raw JSON):
   ```json
   {
     "is_completed": true
   }
   ```

### Example 3: Get Signed URL for File Download

Response from GET `/api/tasks/{id}`:
```json
{
  "id": "123e4567-e89b-12d3-a456-426614174000",
  "attachment_url": "https://project-ref.supabase.co/storage/v1/object/sign/attachments/tasks/123e4567-e89b-12d3-a456-426614174000/design.pdf?token=eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9..."
}
```

Use this URL directly in browser or frontend to download the file. The URL is valid for 60 seconds.

---

## Error Handling

### Standard Error Response Format

```json
{
  "message": "Error description",
  "error": "Additional error details (optional)"
}
```

### HTTP Status Codes

| Status | Meaning | Example |
|--------|---------|---------|
| 200 | OK | Successful GET/PUT |
| 201 | Created | Successful POST |
| 400 | Bad Request | Invalid request format |
| 401 | Unauthorized | Invalid or missing JWT token |
| 403 | Forbidden | Insufficient permissions |
| 404 | Not Found | Resource doesn't exist |
| 422 | Unprocessable Entity | Validation errors |
| 500 | Server Error | Internal server error |

---

## File Upload

### File Upload Rules

- **Allowed MIME Types**: `image/jpeg`, `image/png`, `application/pdf`
- **Max Size**: 10MB
- **Storage Path**: `tasks/{task_id}/{original_filename}`
- **Bucket**: `attachments` (private)
- **Authentication**: Requires Supabase Service Role Key (server-side)

### Upload Process

1. Client sends file via multipart/form-data
2. Server validates MIME type and size
3. Server uploads to Supabase Storage using Service Role Key
4. File path and MIME type stored in database
5. Signed URL returned in response

### Supported File Types

```
JPEG: image/jpeg
PNG: image/png
PDF: application/pdf
```

---

## Signed URLs

### What is a Signed URL?

A signed URL is a temporary access token that allows downloading files from private Supabase Storage buckets without authentication credentials.

### URL Expiration

By default, signed URLs expire in **60 seconds**.

### Example Signed URL

```
https://project-ref.supabase.co/storage/v1/object/sign/attachments/tasks/123e4567-e89b-12d3-a456-426614174000/design.pdf?token=eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...
```

### Using Signed URLs

1. Get a task with attachment:
   ```bash
   GET /api/tasks/{id}
   ```

2. Extract `attachment_url` from response

3. Use URL directly:
   ```html
   <a href="https://...signed-url...">Download File</a>
   ```

4. URL expires after 60 seconds; fetch new URL as needed

---

## Business Rules

### Authorization Rules

| Action | Creator | Assignee | Other |
|--------|---------|----------|-------|
| View Task | ✓ | ✓ | ✗ |
| Edit Task | ✓ | ✗ | ✗ |
| Mark Complete | ✓ | ✓ | ✗ |
| Delete Task | ✓ | ✗ | ✗ |

### Data Validation

- Task titles must be non-empty strings
- Due dates must be in future or present
- Priority must be: `low`, `medium`, or `high`
- UUID fields must be valid UUIDs (v4)

---

## 🎁 Bonus Features

### Direct Signed Upload URL (Frontend Upload)

**POST** `/api/signed-upload-url`

Generate a signed upload URL for direct file upload to Supabase Storage without going through the backend.

**Frontend Flow:**
1. Get signed upload URL from backend
2. PUT file directly to Supabase Storage
3. Create task with the file_path returned

**Request:**
```bash
curl -X POST http://localhost:8000/api/signed-upload-url \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "filename": "document.pdf",
    "mime_type": "application/pdf"
  }'
```

**Response (200 OK):**
```json
{
  "task_id": "550e8400-e29b-41d4-a716-446655440000",
  "file_path": "tasks/550e8400-e29b-41d4-a716-446655440000/document.pdf",
  "upload_url": "https://project-ref.supabase.co/storage/v1/object/upload/sign/attachments/tasks/550e8400-e29b-41d4-a716-446655440000/document.pdf?token=...",
  "expires_in": 3600,
  "instructions": "PUT your file to the upload_url, then create task with this file_path"
}
```

**Frontend Usage:**
```javascript
// 1. Get signed upload URL
const response = await fetch('http://localhost:8000/api/signed-upload-url', {
  method: 'POST',
  headers: {
    'Authorization': `Bearer ${token}`,
    'Content-Type': 'application/json'
  },
  body: JSON.stringify({
    filename: 'document.pdf',
    mime_type: 'application/pdf'
  })
});

const { upload_url, file_path, task_id } = await response.json();

// 2. Upload file directly to Supabase
const uploadResponse = await fetch(upload_url, {
  method: 'PUT',
  body: fileObject,
  headers: { 'Content-Type': 'application/pdf' }
});

// 3. Create task with file path (without file attachment)
const taskResponse = await fetch('http://localhost:8000/api/tasks', {
  method: 'POST',
  headers: {
    'Authorization': `Bearer ${token}`,
    'Content-Type': 'application/json'
  },
  body: JSON.stringify({
    id: task_id,
    title: 'My Task with File',
    description: 'Task description',
    due_date: '2024-12-31 17:00:00',
    priority: 'high',
    assignee_id: 'uuid-here',
    attachment_key: file_path
  })
});
```

---

## Environment Variables Required

```
SUPABASE_URL=https://your-project-ref.supabase.co
SUPABASE_SERVICE_ROLE_KEY=your-service-role-key
SUPABASE_JWKS_URL=https://your-project-ref.supabase.co/auth/v1/.well-known/jwks.json
SUPABASE_BUCKET=attachments
```

---

## Postman Collection

A Postman collection is provided separately. Import `postman-collection.json` into Postman.

Variables to set:
- `{{base_url}}`: http://localhost:8000/api
- `{{jwt_token}}`: Your Supabase JWT token
- `{{task_id}}`: Task UUID for testing

---

## Support

For issues or questions, refer to:
- [Supabase Documentation](https://supabase.com/docs)
- [Laravel Documentation](https://laravel.com/docs)
- [JWT Documentation](https://tools.ietf.org/html/rfc7519)
