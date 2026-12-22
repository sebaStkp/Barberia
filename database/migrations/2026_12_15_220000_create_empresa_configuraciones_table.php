<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('empresa_configuraciones', function (Blueprint $table) {
            $table->id();
            $table->string('nombre_empresa')->default('Barber Club');
            $table->string('direccion')->nullable();
            $table->string('telefono')->nullable();
            $table->string('nit')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('color_primario', 7)->default('#f59e0b');
            $table->string('color_secundario', 7)->default('#0f1729');
            $table->string('color_terciario', 7)->default('#253141');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('empresa_configuraciones');
    }
};
