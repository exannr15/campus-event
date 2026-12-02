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
        Schema::table('tickets', function (Blueprint $table): void {
            $table->string('payment_proof', 255)->nullable()->after('status');
            $table->string('rejection_reason', 255)->nullable()->after('payment_proof');
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement(
                "ALTER TABLE tickets MODIFY COLUMN status ENUM('PENDING_VERIFICATION', 'CLAIMED', 'CHECKED_IN', 'CANCELLED', 'REJECTED') NOT NULL DEFAULT 'CLAIMED'"
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement(
                "ALTER TABLE tickets MODIFY COLUMN status ENUM('CLAIMED', 'CHECKED_IN') NOT NULL DEFAULT 'CLAIMED'"
            );
        }

        Schema::table('tickets', function (Blueprint $table): void {
            $table->dropColumn(['payment_proof', 'rejection_reason']);
        });
    }
};
