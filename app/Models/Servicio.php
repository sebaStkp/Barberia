<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Servicio extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'servicios';

    protected $fillable = [
        'nombre',
        'descripcion',
        'duracion_minutos',
        'precio',
        'activo',
        'photo_path',
    ];

    protected function casts(): array
    {
        return [
            'duracion_minutos' => 'integer',
            'precio' => 'decimal:2',
            'activo' => 'boolean',
        ];
    }

    /**
     * Barberos que realizan este servicio.
     */
    public function barberos(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'barbero_servicio', 'servicio_id', 'barbero_id')
            ->withTimestamps();
    }

    /**
     * Citas en las que se ha contratado este servicio.
     */
    public function citas(): BelongsToMany
    {
        return $this->belongsToMany(Cita::class, 'cita_servicio', 'servicio_id', 'cita_id')
            ->withPivot(['precio_cobrado', 'duracion_minutos'])
            ->withTimestamps();
    }
}
