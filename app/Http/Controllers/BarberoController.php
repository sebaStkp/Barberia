<?php

namespace App\Http\Controllers;

use App\Models\HorarioAtencion;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use App\Http\Requests\SincronizarHorariosRequest;
use App\Http\Requests\StoreBarberoRequest;

class BarberoController extends Controller
{
    /**
     * Lista todos los barberos con sus servicios y horarios asignados.
     */
    public function index()
    {
        $barberos = User::whereIn('role', ['admin', 'barbero'])
            ->with(['servicios', 'horariosAtencion'])
            ->get();
        $servicios = \App\Models\Servicio::query()->where('activo', true)->get();

        if (request()->expectsJson()) {
            return response()->json($barberos);
        }

        return Inertia::render('Barberos/Index', [
            'barberos' => $barberos,
            'servicios' => $servicios,
        ]);
    }

    /**
     * Registra un nuevo barbero y le asocia los servicios que realiza.
     */
    public function store(StoreBarberoRequest $request): JsonResponse
    {
        $validated = $request->validated();
        if ($request->hasFile('photo')) {
            $validated['photo_path'] = $request->file('photo')->store('barbers', 'public');
        }
        unset($validated['photo']);

        $barbero = DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => 'barbero',
                'activo' => true,
            ]);

            if (! empty($validated['servicios_ids'])) {
                $user->servicios()->sync($validated['servicios_ids']);
            }

            return $user;
        });

        return response()->json([
            'mensaje' => 'Barbero creado correctamente.',
            'barbero' => $barbero->load('servicios'),
        ], 201);
    }

    public function update(Request $request, User $barbero): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($barbero->id)],
            'photo' => ['nullable', 'image', 'max:2048'],
        ]);
        if ($request->hasFile('photo')) {
            $validated['photo_path'] = $request->file('photo')->store('barbers', 'public');
        }
        unset($validated['photo']);
        $barbero->update($validated);

        return response()->json(['mensaje' => 'Datos actualizados.', 'barbero' => $barbero->load('servicios')]);
    }

    public function desactivar(User $barbero): JsonResponse
    {
        $barbero->update(['activo' => false]);

        return response()->json(['mensaje' => 'Barbero desactivado.', 'barbero' => $barbero]);
    }

    public function miHorario()
    {
        return Inertia::render('Barbero/Horarios', [
            'horarios' => auth()->user()->horariosAtencion()->get(),
        ]);
    }

    public function guardarMiHorario(SincronizarHorariosRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $barbero = auth()->user();

        HorarioAtencion::where('barbero_id', $barbero->id)->delete();
        foreach ($validated['horarios'] as $item) {
            $barbero->horariosAtencion()->create($item);
        }

        return response()->json(['mensaje' => 'Tu horario fue actualizado.', 'horarios' => $barbero->horariosAtencion()->get()]);
    }

    public function misServicios()
    {
        return Inertia::render('Barbero/Servicios', [
            'servicios' => \App\Models\Servicio::where('activo', true)->get(),
            'seleccionados' => auth()->user()->servicios()->pluck('servicios.id'),
        ]);
    }

    public function guardarMisServicios(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'servicios_ids' => ['present', 'array'],
            'servicios_ids.*' => ['exists:servicios,id'],
        ]);
        auth()->user()->servicios()->sync($validated['servicios_ids']);

        return response()->json(['mensaje' => 'Tus servicios fueron actualizados.']);
    }

    /**
     * Configura o actualiza la jornada semanal de un barbero.
     */
    public function sincronizarHorarios(SincronizarHorariosRequest $request, User $barbero): JsonResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($barbero, $validated) {
            // Elimina horarios previos para reemplazar con la nueva configuración
            HorarioAtencion::where('barbero_id', $barbero->id)->delete();

            foreach ($validated['horarios'] as $item) {
                HorarioAtencion::create([
                    'barbero_id' => $barbero->id,
                    'dia_semana' => $item['dia_semana'],
                    'hora_apertura' => $item['hora_apertura'],
                    'hora_cierre' => $item['hora_cierre'],
                    'inicio_almuerzo' => $item['inicio_almuerzo'] ?? null,
                    'fin_almuerzo' => $item['fin_almuerzo'] ?? null,
                    'intervalo_minutos' => $item['intervalo_minutos'],
                ]);
            }
        });

        return response()->json([
            'mensaje' => 'Horarios actualizados correctamente.',
            'horarios' => $barbero->horariosAtencion()->get(),
        ]);
    }

    /**
     * Actualiza los servicios que ofrece el barbero.
     */
    public function sincronizarServicios(Request $request, User $barbero): JsonResponse
    {
        $validated = $request->validate([
            'servicios_ids' => ['present', 'array'],
            'servicios_ids.*' => ['exists:servicios,id'],
        ]);

        $barbero->servicios()->sync($validated['servicios_ids']);

        return response()->json([
            'mensaje' => 'Servicios asociados actualizados.',
            'servicios' => $barbero->servicios()->get(),
        ]);
    }
}