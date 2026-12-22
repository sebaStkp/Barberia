<?php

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
        DB::table('citas')
            ->where('estado', 'pendiente')
            ->update(['estado' => 'confirmada']);

        DB::table('citas')
            ->whereRaw("CAST(recordatorio_enviado_at AS CHAR) = ?", ['0000-00-00 00:00:00'])
            ->update(['recordatorio_enviado_at' => null]);

        Schema::table('citas', function (Blueprint $table) {
            $table->enum('estado', [
                'confirmada',
                'completada',
                'cancelada',
                'no_asistio',
            ])->default('confirmada')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('citas', function (Blueprint $table) {
            $table->enum('estado', [
                'pendiente',
                'confirmada',
                'completada',
                'cancelada',
                'no_asistio',
            ])->default('confirmada')->change();
        });
    }
};
