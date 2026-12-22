<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ClienteController extends Controller
{
    /**
     * Lista los clientes relacionados con las citas del alcance seleccionado.
     */
    public function index(Request $request): JsonResponse|InertiaResponse
    {
        $user = $request->user();
        $filters = $request->validate([
            'buscar' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', Rule::in([10, 15, 25, 50])],
            'scope' => ['nullable', Rule::in(['all', 'mine'])],
        ]);
        $scope = $user->role === 'admin' ? ($filters['scope'] ?? 'all') : 'mine';
        $barberoId = $scope === 'mine' ? $user->id : null;
        $search = trim($filters['buscar'] ?? '');
        $perPage = (int) ($filters['per_page'] ?? 15);

        $clientes = Cliente::whereHas('citas', function ($query) use ($barberoId) {
            $query->when($barberoId, fn ($q) => $q->where('barbero_id', $barberoId));
        })
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('nombre', 'like', "%{$search}%")
                        ->orWhere('telefono', 'like', "%{$search}%");
                });
            })
            ->withCount(['citas' => function ($query) use ($barberoId) {
                $query->when($barberoId, fn ($q) => $q->where('barbero_id', $barberoId));
            }])
            ->orderBy('nombre')
            ->paginate($perPage)
            ->withQueryString();

        return $request->expectsJson()
            ? response()->json($clientes)
            : Inertia::render('Clientes/Index', [
                'clientes' => $clientes,
                'filters' => [
                    'buscar' => $search,
                    'per_page' => $perPage,
                    'scope' => $scope,
                ],
                'role' => auth()->user()->role,
            ]);
    }

    /**
     * Muestra el detalle de un cliente junto con el historial de citas que tuvo con este barbero.
     */
    public function show(Cliente $cliente): JsonResponse
    {
        $barberoId = auth()->user()->role === 'barbero' ? auth()->id() : null;

        // Validar si este cliente realmente se ha atendido alguna vez con el barbero
        $haSidoAtendido = $cliente->citas()->where('barbero_id', $barberoId)->exists();

        if ($barberoId && ! $haSidoAtendido) {
            return response()->json(['error' => 'No tienes acceso al historial de este cliente.'], 403);
        }

        // Cargar únicamente las citas hechas con este barbero
        $cliente->load(['citas' => function ($query) use ($barberoId) {
            $query->when($barberoId, fn ($q) => $q->where('barbero_id', $barberoId))
                ->with('detalles.servicio')
                ->orderBy('fecha_cita', 'desc');
        }]);

        return response()->json($cliente);
    }

    /**
     * Actualizar notas/observaciones sobre el cliente.
     */
    public function update(Request $request, Cliente $cliente): JsonResponse|RedirectResponse
    {
        $barberoId = auth()->user()->role === 'barbero' ? auth()->id() : null;

        if ($barberoId && ! $cliente->citas()->where('barbero_id', $barberoId)->exists()) {
            return response()->json(['error' => 'No autorizado.'], 403);
        }

        $validated = $request->validate([
            'observaciones' => ['nullable', 'string', 'max:2000'],
        ]);

        $cliente->update($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'mensaje' => 'Observaciones del cliente actualizadas.',
                'cliente' => $cliente,
            ]);
        }

        return back()->with('success', 'Observación del cliente actualizada.');
    }
}
