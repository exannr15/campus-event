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
            $table->string('nim', 32)->nullable()->unique()->after('email');
            $table->enum('role', ['mahasiswa', 'panitia'])->default('mahasiswa')->after('nim')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['nim']);
            $table->dropIndex(['role']);
            $table->dropColumn(['nim', 'role']);
        });
    }
};
