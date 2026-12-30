<?php

use App\Models\TaskFeedback;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $actionTypes = implode("', '", TaskFeedback::ACTION_TYPES);

        Schema::create('task_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action_type');
            $table->text('body');
            $table->timestamps();

            $table->index(['task_id', 'created_at']);
        });

        if (DB::getDriverName() === 'sqlite') {
            DB::unprepared(<<<SQL
                CREATE TRIGGER task_feedback_checks_insert
                BEFORE INSERT ON task_feedback
                FOR EACH ROW
                BEGIN
                    SELECT CASE
                        WHEN NEW.action_type NOT IN ('{$actionTypes}')
                        THEN RAISE(ABORT, 'CHECK constraint failed: task_feedback.action_type')
                    END;
                    SELECT CASE
                        WHEN TRIM(NEW.body) = ''
                        THEN RAISE(ABORT, 'CHECK constraint failed: task_feedback.body')
                    END;
                END;
                CREATE TRIGGER task_feedback_checks_update
                BEFORE UPDATE ON task_feedback
                FOR EACH ROW
                BEGIN
                    SELECT CASE
                        WHEN NEW.action_type NOT IN ('{$actionTypes}')
                        THEN RAISE(ABORT, 'CHECK constraint failed: task_feedback.action_type')
                    END;
                    SELECT CASE
                        WHEN TRIM(NEW.body) = ''
                        THEN RAISE(ABORT, 'CHECK constraint failed: task_feedback.body')
                    END;
                END;
            SQL);
        } else {
            DB::statement("ALTER TABLE task_feedback ADD CONSTRAINT task_feedback_action_type_check CHECK (action_type IN ('{$actionTypes}'))");
            DB::statement("ALTER TABLE task_feedback ADD CONSTRAINT task_feedback_body_not_empty_check CHECK (btrim(body) <> '')");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('task_feedback');
    }
};
