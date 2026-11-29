<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Shipment;
use App\Services\DashboardService;
use App\Services\WeatherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardService $dashboard): View
    {
        Gate::authorize('viewAny', Shipment::class);

        return view('dashboard.index', ['stats' => $dashboard->stats($request->user())]);
    }

    public function data(Request $request, DashboardService $dashboard): JsonResponse
    {
        Gate::authorize('viewAny', Shipment::class);

        return response()->json($dashboard->stats($request->user()));
    }

    /**
     * Weather for the ports this user may see. Loaded separately by the page so a slow
     * or failing external API never delays or breaks the dashboard itself.
     */
    public function weather(Request $request, DashboardService $dashboard, WeatherService $weather): JsonResponse
    {
        Gate::authorize('viewAny', Shipment::class);

        $ids = collect($dashboard->ports($request->user()))->pluck('id');
        $locations = Location::query()->whereIn('id', $ids)->orderBy('id')->get();

        return response()->json($weather->forLocations($locations));
    }
}
