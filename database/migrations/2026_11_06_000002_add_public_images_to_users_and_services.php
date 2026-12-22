<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('photo_path')->nullable()->after('role');
        });

        Schema::table('servicios', function (Blueprint $table) {
            $table->string('photo_path')->nullable()->after('activo');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('photo_path'));
        Schema::table('servicios', fn (Blueprint $table) => $table->dropColumn('photo_path'));
    }
};
