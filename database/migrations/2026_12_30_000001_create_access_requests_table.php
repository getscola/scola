<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('access_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('groups')->cascadeOnDelete();
            $table->foreignId('requester_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('task_id')->nullable()->constrained('tasks')->cascadeOnDelete();
            $table->foreignId('group_role_id')->nullable()->constrained('group_roles')->cascadeOnDelete();
            $table->string('status', 20)->default('pending');
            $table->text('reason')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['group_id', 'requester_id', 'status']);
        });

        if (DB::getDriverName() === 'sqlite') {
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER access_requests_checks_insert
                BEFORE INSERT ON access_requests
                FOR EACH ROW
                BEGIN
                    SELECT CASE
                        WHEN NEW.status NOT IN ('pending', 'approved', 'denied', 'revoked')
                        THEN RAISE(ABORT, 'CHECK constraint failed: access_requests.status')
                    END;
                    SELECT CASE
                        WHEN NOT (
                            (NEW.task_id IS NOT NULL AND NEW.group_role_id IS NULL)
                            OR (NEW.task_id IS NULL AND NEW.group_role_id IS NOT NULL)
                        )
                        THEN RAISE(ABORT, 'CHECK constraint failed: access_requests.target')
                    END;
                END;
                CREATE TRIGGER access_requests_checks_update
                BEFORE UPDATE ON access_requests
                FOR EACH ROW
                BEGIN
                    SELECT CASE
                        WHEN NEW.status NOT IN ('pending', 'approved', 'denied', 'revoked')
                        THEN RAISE(ABORT, 'CHECK constraint failed: access_requests.status')
                    END;
                    SELECT CASE
                        WHEN NOT (
                            (NEW.task_id IS NOT NULL AND NEW.group_role_id IS NULL)
                            OR (NEW.task_id IS NULL AND NEW.group_role_id IS NOT NULL)
                        )
                        THEN RAISE(ABORT, 'CHECK constraint failed: access_requests.target')
                    END;
                END;
            SQL);
        } else {
            DB::statement("ALTER TABLE access_requests ADD CONSTRAINT access_requests_status_check CHECK (status IN ('pending', 'approved', 'denied', 'revoked'))");
            DB::statement('ALTER TABLE access_requests ADD CONSTRAINT access_requests_target_check CHECK ((task_id IS NOT NULL AND group_role_id IS NULL) OR (task_id IS NULL AND group_role_id IS NOT NULL))');
        }

        DB::statement("CREATE UNIQUE INDEX access_requests_unique_active_task ON access_requests (requester_id, task_id) WHERE task_id IS NOT NULL AND status IN ('pending', 'approved')");
        DB::statement("CREATE UNIQUE INDEX access_requests_unique_active_role ON access_requests (requester_id, group_role_id) WHERE group_role_id IS NOT NULL AND status IN ('pending', 'approved')");
    }

    public function down(): void
    {
        Schema::dropIfExists('access_requests');
    }
};
