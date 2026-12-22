<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'nombre_empresa',
    'direccion',
    'google_maps_url',
    'latitud',
    'longitud',
    'telefono',
    'nit',
    'logo_path',
    'imagen_interior_path',
    'color_primario',
    'color_secundario',
    'color_terciario',
])]
class EmpresaConfiguracion extends Model
{
    protected $table = 'empresa_configuraciones';

    public const CACHE_KEY = 'empresa.configuracion.v3';

    protected function casts(): array
    {
        return [
            'latitud' => 'float',
            'longitud' => 'float',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function cached(): array
    {
        $configuration = Cache::rememberForever(self::CACHE_KEY, function (): array {
            return self::query()->firstOrCreate(
                ['id' => 1],
                [
                    'nombre_empresa' => 'Barber Club',
                    'latitud' => null,
                    'longitud' => null,
                    'color_primario' => '#f59e0b',
                    'color_secundario' => '#0f1729',
                    'color_terciario' => '#253141',
                ],
            )->toArray();
        });

        $logoPath = $configuration['logo_path'] ?? null;
        $interiorImagePath = $configuration['imagen_interior_path'] ?? null;

        return [
            ...$configuration,
            'direccion' => $configuration['direccion'] ?? null,
            'google_maps_url' => $configuration['google_maps_url'] ?? null,
            'telefono' => $configuration['telefono'] ?? null,
            'nit' => $configuration['nit'] ?? null,
            'logo_path' => $logoPath,
            'imagen_interior_path' => $interiorImagePath,
            'logo_url' => $logoPath
                ? Storage::disk('public')->url($logoPath)
                : null,
            'imagen_interior_url' => $interiorImagePath
                ? Storage::disk('public')->url($interiorImagePath)
                : null,
        ];
    }
}
