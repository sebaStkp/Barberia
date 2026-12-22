<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('horarios_atencion', function (Blueprint $table) {
            $table->unsignedSmallInteger('intervalo_minutos')->default(60)->after('fin_almuerzo');
        });
    }

    public function down(): void
    {
        Schema::table('horarios_atencion', function (Blueprint $table) {
            $table->dropColumn('intervalo_minutos');
        });
    }
};
