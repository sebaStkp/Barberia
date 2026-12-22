<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleCita extends Model
{
    use HasFactory;

    protected $table = 'detalle_cita';

    protected $fillable = [
        'cita_id',
        'servicio_id',
        'precio_cobrado',
        'duracion_minutos',
    ];

    protected function casts(): array
    {
        return [
            'precio_cobrado' => 'decimal:2',
            'duracion_minutos' => 'integer',
        ];
    }

    /**
     * Cita a la que pertenece este detalle.
     */
    public function cita(): BelongsTo
    {
        return $this->belongsTo(Cita::class, 'cita_id');
    }

    /**
     * Servicio asignado en este detalle.
     */
    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class, 'servicio_id');
    }
}
