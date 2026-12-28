<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->string('public_id', 36)->unique();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewer_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('priority', 20)->default('medium');
            $table->string('status', 20)->default('todo');
            $table->timestamp('due_at')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'status']);
            $table->index('reviewer_user_id');
        });

        if (DB::getDriverName() === 'sqlite') {
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER tasks_checks_insert
                BEFORE INSERT ON tasks
                FOR EACH ROW
                BEGIN
                    SELECT CASE
                        WHEN NEW.priority NOT IN ('low', 'medium', 'high', 'urgent')
                        THEN RAISE(ABORT, 'CHECK constraint failed: tasks.priority')
                    END;
                    SELECT CASE
                        WHEN NEW.status NOT IN ('todo', 'in_progress', 'for_review', 'completed')
                        THEN RAISE(ABORT, 'CHECK constraint failed: tasks.status')
                    END;
                END;
                CREATE TRIGGER tasks_checks_update
                BEFORE UPDATE ON tasks
                FOR EACH ROW
                BEGIN
                    SELECT CASE
                        WHEN NEW.priority NOT IN ('low', 'medium', 'high', 'urgent')
                        THEN RAISE(ABORT, 'CHECK constraint failed: tasks.priority')
                    END;
                    SELECT CASE
                        WHEN NEW.status NOT IN ('todo', 'in_progress', 'for_review', 'completed')
                        THEN RAISE(ABORT, 'CHECK constraint failed: tasks.status')
                    END;
                END;
            SQL);
        } else {
            DB::statement("ALTER TABLE tasks ADD CONSTRAINT tasks_priority_check CHECK (priority IN ('low', 'medium', 'high', 'urgent'))");
            DB::statement("ALTER TABLE tasks ADD CONSTRAINT tasks_status_check CHECK (status IN ('todo', 'in_progress', 'for_review', 'completed'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
