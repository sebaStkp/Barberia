<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreServicioRequest;
use App\Models\Servicio;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ServicioController extends Controller
{
    public function index()
    {
        $servicios = Servicio::withCount('barberos')->get();

        return request()->expectsJson()
            ? response()->json($servicios)
            : Inertia::render('Servicios/Index', ['servicios' => $servicios]);
    }

    public function store(StoreServicioRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $validated['activo'] ??= true;

        if ($request->hasFile('photo')) {
            $validated['photo_path'] = $request->file('photo')->store('services', 'public');
        }
        unset($validated['photo']);
        $servicio = Servicio::create($validated);

        return response()->json([
            'mensaje' => 'Servicio registrado.',
            'servicio' => $servicio->loadCount('barberos'),
        ], 201);
    }

    public function update(Request $request, Servicio $servicio): JsonResponse
    {
        $validated = $request->validate([
            'nombre' => ['sometimes', 'required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string'],
            'duracion_minutos' => ['sometimes', 'required', 'integer', 'min:5', 'max:480'],
            'precio' => ['sometimes', 'required', 'numeric', 'min:0'],
            'activo' => ['sometimes', 'boolean'],
            'photo' => ['nullable', 'image', 'max:2048'],
        ]);
        if ($request->hasFile('photo')) {
            $validated['photo_path'] = $request->file('photo')->store('services', 'public');
        }
        unset($validated['photo']);

        $servicio->update($validated);

        return response()->json([
            'mensaje' => 'Servicio actualizado.',
            'servicio' => $servicio->loadCount('barberos'),
        ]);
    }

    public function destroy(Servicio $servicio): JsonResponse
    {
        $servicio->delete();

        return response()->json(['mensaje' => 'Servicio deshabilitado.']);
    }
}
