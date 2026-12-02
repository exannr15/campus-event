<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table): void {
            $table->engine = 'InnoDB';

            $table->id();
            $table->string('ticket_code', 64)->unique();
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->foreignId('event_id')
                ->constrained('events')
                ->restrictOnDelete();
            $table->enum('status', ['CLAIMED', 'CHECKED_IN'])->default('CLAIMED');
            $table->timestamp('checked_in_at')->nullable();
            $table->foreignId('checked_in_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'event_id'], 'uq_tickets_user_event');
            $table->index(['event_id', 'status'], 'idx_tickets_event_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
