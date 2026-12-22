<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Cita extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'citas';

    protected $fillable = [
        'barbero_id',
        'cliente_id',
        'fecha_cita',
        'hora_inicio',
        'hora_fin',
        'precio_total',
        'estado',
        'observaciones',
        'whatsapp_opt_in',
        'recordatorio_enviado_at',
        'recordatorio_error',
    ];

    protected function casts(): array
    {
        return [
            'fecha_cita' => 'date',
            'precio_total' => 'decimal:2',
            'whatsapp_opt_in' => 'boolean',
            'recordatorio_enviado_at' => 'datetime',
        ];
    }

    /**
     * Barbero asignado a la cita.
     */
    public function barbero(): BelongsTo
    {
        return $this->belongsTo(User::class, 'barbero_id');
    }

    /**
     * Cliente que realizó la reserva.
     *
     * @return BelongsTo<Cliente, $this>
     */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    /**
     * Servicios incluidos en esta cita con los datos históricos congelados.
     */
    public function servicios(): BelongsToMany
    {
        return $this->belongsToMany(Servicio::class, 'cita_servicio', 'cita_id', 'servicio_id')
            ->withPivot(['precio_cobrado', 'duracion_minutos'])
            ->withTimestamps();
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleCita::class, 'cita_id');
    }
}
