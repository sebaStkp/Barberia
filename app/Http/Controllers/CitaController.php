<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use App\Services\PhoneNumberNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class CitaController extends Controller
{
    /**
     * Lista citas según el alcance seleccionado para el usuario autenticado.
     */
    public function index(Request $request)
    {
        $filters = $request->validate([
            'fecha' => ['nullable', 'date'],
            'estado' => ['nullable', Rule::in(['confirmada', 'completada', 'cancelada', 'no_asistio'])],
            'scope' => ['nullable', Rule::in(['all', 'mine'])],
        ]);

        $user = $request->user();
        $scope = $user->role === 'admin' ? ($filters['scope'] ?? 'all') : 'mine';
        $barberoId = $scope === 'mine' ? $user->id : null;
        $today = now()->toDateString();

        $query = Cita::with(['cliente', 'detalles.servicio', 'barbero:id,name'])
            ->when($barberoId !== null, fn ($query) => $query->where('barbero_id', $barberoId))
            ->orderByRaw('CASE WHEN fecha_cita >= ? THEN 0 ELSE 1 END ASC', [$today])
            ->orderByRaw('CASE WHEN fecha_cita >= ? THEN fecha_cita END ASC', [$today])
            ->orderByRaw('CASE WHEN fecha_cita < ? THEN fecha_cita END DESC', [$today])
            ->orderBy('hora_inicio', 'asc');

        if ($request->filled('fecha')) {
            $query->whereDate('fecha_cita', $request->fecha);
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }

        $citas = $query->paginate(20);
        $citas->getCollection()->each(function (Cita $cita): void {
            if ($cita->cliente !== null) {
                $cita->cliente->setAttribute(
                    'whatsapp_phone',
                    PhoneNumberNormalizer::normalize($cita->cliente->telefono),
                );
            }
        });

        return $request->expectsJson()
            ? response()->json($citas)
            : Inertia::render('Citas/Index', [
                'citas' => $citas,
                'role' => auth()->user()->role,
                'scope' => $scope,
                'fecha' => $request->input('fecha'),
            ]);
    }

    /**
     * Cambiar el estado de una cita asegurando que pertenezca a este barbero.
     */
    public function cambiarEstado(Request $request, Cita $cita): JsonResponse
    {
        // Evita que un barbero modifique citas de otro
        if (auth()->user()->role !== 'admin' && $cita->barbero_id !== auth()->id()) {
            return response()->json(['error' => 'No autorizado para modificar esta cita.'], 403);
        }

        $validated = $request->validate([
            'estado' => ['required', Rule::in(['confirmada', 'completada', 'cancelada', 'no_asistio'])],
        ]);

        $cita->update(['estado' => $validated['estado']]);

        return response()->json([
            'mensaje' => 'Estado actualizado.',
            'cita' => $cita,
        ]);
    }
}
