<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Enable pgcrypto extension for UUID generation (PostgreSQL only)
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE EXTENSION IF NOT EXISTS "pgcrypto"');
        }

        Schema::create('tasks', function (Blueprint $table) {
            // UUID primary key
            if (DB::getDriverName() === 'pgsql') {
                $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            } else {
                // For SQLite and MySQL, use UUID() function or generated value
                $table->uuid('id')->primary();
            }

            // Foreign keys (these reference auth.users in Supabase)
            $table->uuid('creator_id');
            $table->uuid('assignee_id');

            // Task details
            $table->text('title');
            $table->text('description')->nullable();
            if (DB::getDriverName() === 'pgsql') {
                $table->timestampTz('due_date');
            } else {
                $table->dateTime('due_date');
            }

            // Task status
            if (DB::getDriverName() === 'sqlite') {
                $table->string('priority', 20)->default('medium');
            } else {
                $table->enum('priority', ['low', 'medium', 'high'])->default('medium');
            }
            $table->boolean('is_completed')->default(false);

            // File attachment info
            $table->string('attachment_key')->nullable();
            $table->string('attachment_mime')->nullable();

            // Timestamps
            if (DB::getDriverName() === 'pgsql') {
                $table->timestampTz('created_at')->useCurrent();
                $table->timestampTz('updated_at')->useCurrent();
            } else {
                $table->timestamp('created_at')->useCurrent();
                $table->timestamp('updated_at')->useCurrent();
            }

            // Indexes for common queries
            $table->index('assignee_id', 'idx_tasks_assignee');
            $table->index('due_date', 'idx_tasks_due_date');
            $table->index('creator_id', 'idx_tasks_creator');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
