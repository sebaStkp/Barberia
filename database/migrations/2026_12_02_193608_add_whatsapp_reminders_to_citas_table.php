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
            if (! Schema::hasColumn('citas', 'whatsapp_opt_in')) {
                $table->boolean('whatsapp_opt_in')->default(false);
            }

            if (! Schema::hasColumn('citas', 'recordatorio_enviado_at')) {
                $table->timestamp('recordatorio_enviado_at')->nullable();
            }

            if (! Schema::hasColumn('citas', 'recordatorio_error')) {
                $table->text('recordatorio_error')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $columns = array_values(array_filter(
            ['whatsapp_opt_in', 'recordatorio_enviado_at', 'recordatorio_error'],
            fn (string $column): bool => Schema::hasColumn('citas', $column),
        ));

        if ($columns !== []) {
            Schema::table('citas', fn (Blueprint $table) => $table->dropColumn($columns));
        }
    }
};
