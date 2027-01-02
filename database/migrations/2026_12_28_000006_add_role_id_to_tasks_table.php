<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignId('role_id')
                ->nullable()
                ->after('project_id')
                ->constrained('group_roles')
                ->nullOnDelete();

            $table->index('role_id');
        });

        $this->ensureSqliteTaskChecks();
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropIndex(['role_id']);
            $table->dropConstrainedForeignId('role_id');
        });

        $this->ensureSqliteTaskChecks();
    }

    /**
     * SQLite table rebuilds during ALTER TABLE drop existing triggers, so recreate
     * the task priority and status check triggers after modifying the schema.
     */
    private function ensureSqliteTaskChecks(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        DB::unprepared(<<<'SQL'
            DROP TRIGGER IF EXISTS tasks_checks_insert;
            DROP TRIGGER IF EXISTS tasks_checks_update;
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
    }
};
