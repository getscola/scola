<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('elections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('groups')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('winner_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('nominating');
            $table->timestamp('closes_at');
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['group_id', 'status']);
        });

        if (DB::getDriverName() === 'sqlite') {
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER elections_status_check_insert
                BEFORE INSERT ON elections
                FOR EACH ROW
                BEGIN
                    SELECT CASE
                        WHEN NEW.status NOT IN ('nominating', 'open', 'closed', 'accepted', 'declined')
                        THEN RAISE(ABORT, 'CHECK constraint failed: elections.status')
                    END;
                END;
                CREATE TRIGGER elections_status_check_update
                BEFORE UPDATE ON elections
                FOR EACH ROW
                BEGIN
                    SELECT CASE
                        WHEN NEW.status NOT IN ('nominating', 'open', 'closed', 'accepted', 'declined')
                        THEN RAISE(ABORT, 'CHECK constraint failed: elections.status')
                    END;
                END;
            SQL);
        } else {
            DB::statement("ALTER TABLE elections ADD CONSTRAINT elections_status_check CHECK (status IN ('nominating', 'open', 'closed', 'accepted', 'declined'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('elections');
    }
};
