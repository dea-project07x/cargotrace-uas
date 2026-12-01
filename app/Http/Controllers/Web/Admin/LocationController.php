<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Shipment;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LocationController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return ['can:manage-reference-data'];
    }

    public function index(Request $request): View
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100']]);

        $locations = Location::query()
            ->when($filters['search'] ?? null, function ($q, $search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('code', 'like', $like)->orWhere('city', 'like', $like));
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.locations.index', ['locations' => $locations, 'filters' => $filters]);
    }

    public function create(): View
    {
        return view('admin.locations.form', ['location' => null]);
    }

    public function store(Request $request, AuditService $audit): RedirectResponse
    {
        $data = $this->validated($request, null);
        $location = Location::create($data);

        $audit->log($request->user(), 'location.created', $location, null, $data);

        return redirect()->route('admin.locations.index')->with('status', "Port {$location->name} was created.");
    }

    public function edit(Location $location): View
    {
        return view('admin.locations.form', ['location' => $location]);
    }

    public function update(Request $request, Location $location, AuditService $audit): RedirectResponse
    {
        $data = $this->validated($request, $location);
        $old = $location->only(array_keys($data));

        $location->update($data);

        $audit->log($request->user(), 'location.updated', $location, $old, $data);

        return redirect()->route('admin.locations.index')->with('status', "Port {$location->name} was updated.");
    }

    public function destroy(Request $request, Location $location, AuditService $audit): RedirectResponse
    {
        $inUse = Shipment::query()
            ->where('origin_id', $location->id)
            ->orWhere('destination_id', $location->id)
            ->exists();

        if ($inUse) {
            throw ValidationException::withMessages([
                'location' => ['This port is used by existing shipments and cannot be deleted.'],
            ]);
        }

        $old = $location->only(['name', 'code', 'city', 'country_code']);
        $name = $location->name;

        $audit->log($request->user(), 'location.deleted', $location, $old);
        $location->delete();

        return redirect()->route('admin.locations.index')->with('status', "Port {$name} was deleted.");
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Location $location): array
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code'))),
            'country_code' => strtoupper(trim((string) $request->input('country_code'))),
        ]);

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:10', 'alpha_dash', Rule::unique('locations', 'code')->ignore($location)],
            'city' => ['required', 'string', 'max:255'],
            'country_code' => ['required', 'string', 'size:2', 'alpha'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);
    }
}
