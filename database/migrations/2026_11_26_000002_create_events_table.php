<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table): void {
            $table->engine = 'InnoDB';

            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->dateTime('event_date')->index();
            $table->string('location');
            $table->unsignedInteger('total_quota');
            $table->unsignedInteger('available_quota');
            $table->enum('status', ['DRAFT', 'PUBLISHED', 'CLOSED', 'CANCELLED'])
                ->default('PUBLISHED')
                ->index();
            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->timestamps();
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement(
                'ALTER TABLE events ADD CONSTRAINT chk_events_quota CHECK (total_quota >= 1 AND available_quota <= total_quota)'
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
