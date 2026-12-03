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
        Schema::table('tickets', function (Blueprint $table): void {
            $table->index(['user_id', 'event_id'], 'idx_tickets_user_event');
            $table->dropUnique('uq_tickets_user_event');
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table): void {
            $table->dropSoftDeletes();
            $table->unique(['user_id', 'event_id'], 'uq_tickets_user_event');
            $table->dropIndex('idx_tickets_user_event');
        });
    }
};
