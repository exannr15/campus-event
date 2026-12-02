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
        Schema::table('users', function (Blueprint $table): void {
            $table->string('nim', 50)->nullable()->change();
            $table->string('organization_name', 255)->nullable()->after('role');
            $table->string('university', 255)->nullable()->after('organization_name');
            $table->string('phone', 20)->nullable()->after('university');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['organization_name', 'university', 'phone']);
        });
    }
};
