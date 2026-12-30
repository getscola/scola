<?php

use App\Models\TaskSubmission;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $maxBytes = TaskSubmission::MAX_FILE_SIZE_BYTES;

        Schema::create('task_submissions', function (Blueprint $table) {
            $table->id();
            $table->string('public_id', 36)->unique();
            $table->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version');
            $table->string('original_name');
            $table->string('mime_type');
            $table->unsignedBigInteger('size_bytes');
            $table->string('storage_path')->unique();
            $table->timestamps();

            $table->index(['task_id', 'version']);
        });

        if (DB::getDriverName() === 'sqlite') {
            DB::unprepared(<<<SQL
                CREATE TRIGGER task_submissions_checks_insert
                BEFORE INSERT ON task_submissions
                FOR EACH ROW
                BEGIN
                    SELECT CASE
                        WHEN NEW.version < 1
                        THEN RAISE(ABORT, 'CHECK constraint failed: task_submissions.version')
                    END;
                    SELECT CASE
                        WHEN NEW.size_bytes < 1 OR NEW.size_bytes > {$maxBytes}
                        THEN RAISE(ABORT, 'CHECK constraint failed: task_submissions.size_bytes')
                    END;
                END;
                CREATE TRIGGER task_submissions_checks_update
                BEFORE UPDATE ON task_submissions
                FOR EACH ROW
                BEGIN
                    SELECT CASE
                        WHEN NEW.version < 1
                        THEN RAISE(ABORT, 'CHECK constraint failed: task_submissions.version')
                    END;
                    SELECT CASE
                        WHEN NEW.size_bytes < 1 OR NEW.size_bytes > {$maxBytes}
                        THEN RAISE(ABORT, 'CHECK constraint failed: task_submissions.size_bytes')
                    END;
                END;
            SQL);
        } else {
            DB::statement('ALTER TABLE task_submissions ADD CONSTRAINT task_submissions_version_check CHECK (version >= 1)');
            DB::statement("ALTER TABLE task_submissions ADD CONSTRAINT task_submissions_size_bytes_check CHECK (size_bytes >= 1 AND size_bytes <= {$maxBytes})");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('task_submissions');
    }
};
