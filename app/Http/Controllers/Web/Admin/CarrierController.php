<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Carrier;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CarrierController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('manage-reference-data');

        $search = trim((string) $request->query('search', ''));

        $carriers = Carrier::query()
            ->withCount('shipments')
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $q->where(fn ($sub) => $sub->where('name', 'like', $like)->orWhere('code', 'like', $like));
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.carriers.index', [
            'carriers' => $carriers,
            'search' => $search,
        ]);
    }

    public function store(Request $request, AuditService $audit): RedirectResponse
    {
        Gate::authorize('manage-reference-data');

        $data = $this->validated($request);
        $carrier = Carrier::create($data);

        $audit->log($request->user(), 'carrier.created', $carrier, null, [
            'name' => $carrier->name,
            'code' => $carrier->code,
            'is_active' => $carrier->is_active,
        ]);

        return redirect()
            ->route('admin.carriers.index')
            ->with('status', "Carrier {$carrier->name} was created.");
    }

    public function edit(Carrier $carrier): View
    {
        Gate::authorize('manage-reference-data');

        return view('admin.carriers.edit', ['carrier' => $carrier]);
    }

    public function update(Request $request, Carrier $carrier, AuditService $audit): RedirectResponse
    {
        Gate::authorize('manage-reference-data');

        $data = $this->validated($request, $carrier);
        $old = $carrier->only(['name', 'code', 'contact_email', 'is_active']);

        $carrier->update($data);

        $audit->log($request->user(), 'carrier.updated', $carrier, $old, $carrier->only(['name', 'code', 'contact_email', 'is_active']));

        return redirect()
            ->route('admin.carriers.index')
            ->with('status', "Carrier {$carrier->name} was updated.");
    }

    public function destroy(Request $request, Carrier $carrier, AuditService $audit): RedirectResponse
    {
        Gate::authorize('manage-reference-data');

        if ($carrier->shipments()->exists()) {
            return back()->withErrors([
                'carrier' => "Cannot delete {$carrier->name} because it is linked to existing shipments. Deactivate it instead.",
            ]);
        }

        $name = $carrier->name;
        $audit->log($request->user(), 'carrier.deleted', $carrier, ['name' => $name, 'code' => $carrier->code]);
        $carrier->delete();

        return redirect()
            ->route('admin.carriers.index')
            ->with('status', "Carrier {$name} was deleted.");
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Carrier $carrier = null): array
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('carriers', 'name')->ignore($carrier)],
            'code' => ['required', 'string', 'max:10', Rule::unique('carriers', 'code')->ignore($carrier)],
            'contact_email' => ['nullable', 'email', 'max:255'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
