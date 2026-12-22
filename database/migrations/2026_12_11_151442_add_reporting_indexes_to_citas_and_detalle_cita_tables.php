<?php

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
        Schema::table('citas', function (Blueprint $table) {
            $table->index(
                ['fecha_cita', 'barbero_id', 'estado'],
                'citas_report_filter_index',
            );
        });

        Schema::table('detalle_cita', function (Blueprint $table) {
            $table->index(
                ['servicio_id', 'cita_id'],
                'detalle_cita_service_appointment_index',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('detalle_cita', function (Blueprint $table) {
            $table->dropIndex('detalle_cita_service_appointment_index');
        });

        Schema::table('citas', function (Blueprint $table) {
            $table->dropIndex('citas_report_filter_index');
        });
    }
};
