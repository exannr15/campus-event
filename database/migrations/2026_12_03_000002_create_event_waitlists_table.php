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
        Schema::create('event_waitlists', function (Blueprint $table): void {
            $table->engine = 'InnoDB';

            $table->id();
            $table->foreignId('event_id')
                ->constrained('events')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->enum('status', ['WAITING', 'PROMOTED', 'CANCELLED'])
                ->default('WAITING');
            $table->timestamp('promoted_at')->nullable();
            $table->timestamps();

            $table->unique(['event_id', 'user_id'], 'uq_event_waitlists_event_user');
            $table->index(['event_id', 'status', 'id'], 'idx_event_waitlists_fifo');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('event_waitlists');
    }
};
