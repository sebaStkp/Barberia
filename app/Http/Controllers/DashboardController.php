<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DashboardMetricsService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardMetricsService $metrics): Response
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['admin', 'barbero'], true), 403);

        $dashboardTab = $user->role === 'admin' && $request->query('tab') === 'activity'
            ? 'activity'
            : 'barberia';
        $selectedBarberId = null;

        if ($user->role === 'admin' && $dashboardTab === 'barberia' && $request->query('barbero_id') !== null) {
            $validated = $request->validate([
                'barbero_id' => ['required', 'integer', 'exists:users,id'],
            ]);
            $selectedBarberId = (int) $validated['barbero_id'];
            abort_unless(
                User::query()
                    ->whereKey($selectedBarberId)
                    ->whereIn('role', ['admin', 'barbero'])
                    ->where('activo', true)
                    ->exists(),
                404,
            );
        }

        $dashboardMetrics = $user->role === 'barbero' || $dashboardTab === 'activity'
            ? $metrics->forBarber($user)
            : $metrics->forBarbershop($selectedBarberId);

        return Inertia::render($user->role === 'admin' ? 'Dashboard' : 'Barbero/Dashboard', [
            'dashboardMetrics' => $dashboardMetrics,
            'dashboardTab' => $dashboardTab,
            'selectedBarberId' => $selectedBarberId,
            'barberoOptions' => $user->role === 'admin'
                ? User::query()
                    ->whereIn('role', ['admin', 'barbero'])
                    ->where('activo', true)
                    ->orderBy('name')
                    ->get(['id', 'name'])
                : [],
        ]);
    }
}
