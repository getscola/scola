<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('polls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('groups')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('question');
            $table->string('rule', 20)->default('majority');
            $table->string('status', 20)->default('open');
            $table->timestamp('closes_at');
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['group_id', 'status', 'closes_at']);
        });

        if (DB::getDriverName() === 'sqlite') {
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER polls_checks_insert
                BEFORE INSERT ON polls
                FOR EACH ROW
                BEGIN
                    SELECT CASE
                        WHEN NEW.rule NOT IN ('majority', 'unanimous')
                        THEN RAISE(ABORT, 'CHECK constraint failed: polls.rule')
                    END;
                    SELECT CASE
                        WHEN NEW.status NOT IN ('open', 'closed', 'cancelled')
                        THEN RAISE(ABORT, 'CHECK constraint failed: polls.status')
                    END;
                END;
                CREATE TRIGGER polls_checks_update
                BEFORE UPDATE ON polls
                FOR EACH ROW
                BEGIN
                    SELECT CASE
                        WHEN NEW.rule NOT IN ('majority', 'unanimous')
                        THEN RAISE(ABORT, 'CHECK constraint failed: polls.rule')
                    END;
                    SELECT CASE
                        WHEN NEW.status NOT IN ('open', 'closed', 'cancelled')
                        THEN RAISE(ABORT, 'CHECK constraint failed: polls.status')
                    END;
                END;
            SQL);
        } else {
            DB::statement("ALTER TABLE polls ADD CONSTRAINT polls_rule_check CHECK (rule IN ('majority', 'unanimous'))");
            DB::statement("ALTER TABLE polls ADD CONSTRAINT polls_status_check CHECK (status IN ('open', 'closed', 'cancelled'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('polls');
    }
};
