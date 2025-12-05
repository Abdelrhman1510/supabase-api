-- Supabase Task Management API - Database Schema
-- This SQL can be run in Supabase SQL Editor
-- Or use Laravel migration: php artisan migrate

-- Enable pgcrypto extension for UUID generation
CREATE EXTENSION IF NOT EXISTS "pgcrypto";

-- Create tasks table
CREATE TABLE IF NOT EXISTS public.tasks (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    creator_id uuid NOT NULL,
    assignee_id uuid NOT NULL,
    title text NOT NULL,
    description text,
    due_date timestamptz NOT NULL,
    priority text NOT NULL CHECK (priority IN ('low','medium','high')) DEFAULT 'medium',
    is_completed boolean DEFAULT false,
    attachment_key text,
    attachment_mime text,
    created_at timestamptz DEFAULT now(),
    updated_at timestamptz DEFAULT now()
);

-- Create indexes for performance
CREATE INDEX IF NOT EXISTS idx_tasks_assignee ON public.tasks (assignee_id);
CREATE INDEX IF NOT EXISTS idx_tasks_due_date ON public.tasks (due_date);
CREATE INDEX IF NOT EXISTS idx_tasks_creator ON public.tasks (creator_id);

-- Add comment to table
COMMENT ON TABLE public.tasks IS 'Task management table for users with creator and assignee tracking';
COMMENT ON COLUMN public.tasks.id IS 'UUID primary key, auto-generated';
COMMENT ON COLUMN public.tasks.creator_id IS 'UUID of the user who created this task (references auth.users.id)';
COMMENT ON COLUMN public.tasks.assignee_id IS 'UUID of the user this task is assigned to (references auth.users.id)';
COMMENT ON COLUMN public.tasks.title IS 'Task title/name';
COMMENT ON COLUMN public.tasks.description IS 'Detailed description of the task';
COMMENT ON COLUMN public.tasks.due_date IS 'Due date and time in UTC timezone';
COMMENT ON COLUMN public.tasks.priority IS 'Task priority: low, medium, or high';
COMMENT ON COLUMN public.tasks.is_completed IS 'Whether the task has been marked as complete';
COMMENT ON COLUMN public.tasks.attachment_key IS 'Path to file in Supabase Storage (tasks/{task_id}/{filename})';
COMMENT ON COLUMN public.tasks.attachment_mime IS 'MIME type of attached file (e.g., application/pdf)';
COMMENT ON COLUMN public.tasks.created_at IS 'Timestamp when task was created';
COMMENT ON COLUMN public.tasks.updated_at IS 'Timestamp when task was last updated';

-- Optional: Create a view for user-specific tasks
-- This view shows all tasks for a given user
CREATE OR REPLACE VIEW public.user_tasks AS
SELECT
    t.*,
    CASE
        WHEN t.creator_id = auth.uid() THEN 'creator'
        WHEN t.assignee_id = auth.uid() THEN 'assignee'
    END as user_role
FROM public.tasks t
WHERE t.creator_id = auth.uid() OR t.assignee_id = auth.uid();

COMMENT ON VIEW public.user_tasks IS 'View showing all tasks for the authenticated user with their role (creator or assignee)';

-- Optional: Create function to update updated_at automatically
CREATE OR REPLACE FUNCTION public.update_tasks_updated_at()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = now();
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

-- Create trigger to automatically update the updated_at column
DROP TRIGGER IF EXISTS update_tasks_updated_at_trigger ON public.tasks;
CREATE TRIGGER update_tasks_updated_at_trigger
BEFORE UPDATE ON public.tasks
FOR EACH ROW
EXECUTE FUNCTION public.update_tasks_updated_at();

-- Sample data (optional)
-- Uncomment to insert sample tasks for testing
-- INSERT INTO public.tasks (creator_id, assignee_id, title, description, due_date, priority)
-- VALUES (
--     '550e8400-e29b-41d4-a716-446655440000',
--     '660e8400-e29b-41d4-a716-446655440001',
--     'Sample Task',
--     'This is a sample task created for testing',
--     NOW() + INTERVAL '7 days',
--     'medium'
-- );

-- Grant permissions to authenticated users
-- (Adjust based on your Row Level Security policies)
-- ALTER TABLE public.tasks ENABLE ROW LEVEL SECURITY;
--
-- CREATE POLICY "Users can view tasks they created or are assigned to"
-- ON public.tasks FOR SELECT
-- USING (creator_id = auth.uid() OR assignee_id = auth.uid());
--
-- CREATE POLICY "Users can create tasks"
-- ON public.tasks FOR INSERT
-- WITH CHECK (creator_id = auth.uid());
--
-- CREATE POLICY "Users can update their own tasks"
-- ON public.tasks FOR UPDATE
-- USING (creator_id = auth.uid())
-- WITH CHECK (creator_id = auth.uid());
--
-- CREATE POLICY "Creators can delete tasks"
-- ON public.tasks FOR DELETE
-- USING (creator_id = auth.uid());
