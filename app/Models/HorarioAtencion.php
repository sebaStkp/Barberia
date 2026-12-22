<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class HorarioAtencion extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'horarios_atencion';

    protected $fillable = [
        'barbero_id',
        'dia_semana',
        'hora_apertura',
        'hora_cierre',
        'inicio_almuerzo',
        'fin_almuerzo',
        'intervalo_minutos',
    ];

    protected function casts(): array
    {
        return [
            'dia_semana' => 'integer',
            'intervalo_minutos' => 'integer',
        ];
    }

    /**
     * Barbero al que pertenece el horario.
     */
    public function barbero(): BelongsTo
    {
        return $this->belongsTo(User::class, 'barbero_id');
    }
}
