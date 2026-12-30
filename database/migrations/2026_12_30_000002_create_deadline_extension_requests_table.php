<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deadline_extension_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('proposed_due_at');
            $table->text('reason');
            $table->string('status', 20)->default('pending');
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['task_id', 'status']);
        });

        if (DB::getDriverName() === 'sqlite') {
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER deadline_extension_requests_status_check_insert
                BEFORE INSERT ON deadline_extension_requests
                FOR EACH ROW
                BEGIN
                    SELECT CASE
                        WHEN NEW.status NOT IN ('pending', 'approved', 'rejected')
                        THEN RAISE(ABORT, 'CHECK constraint failed: deadline_extension_requests.status')
                    END;
                END;
                CREATE TRIGGER deadline_extension_requests_status_check_update
                BEFORE UPDATE ON deadline_extension_requests
                FOR EACH ROW
                BEGIN
                    SELECT CASE
                        WHEN NEW.status NOT IN ('pending', 'approved', 'rejected')
                        THEN RAISE(ABORT, 'CHECK constraint failed: deadline_extension_requests.status')
                    END;
                END;
            SQL);
        } else {
            DB::statement("ALTER TABLE deadline_extension_requests ADD CONSTRAINT deadline_extension_requests_status_check CHECK (status IN ('pending', 'approved', 'rejected'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('deadline_extension_requests');
    }
};
