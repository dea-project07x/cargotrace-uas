<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Carrier;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CarrierController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return ['can:manage-reference-data'];
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);

        $carriers = Carrier::query()
            ->withCount('shipments')
            ->when($filters['search'] ?? null, function ($q, $search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('code', 'like', $like)->orWhere('contact_email', 'like', $like));
            })
            ->when(($filters['status'] ?? null) === 'active', fn ($q) => $q->where('is_active', true))
            ->when(($filters['status'] ?? null) === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.carriers.index', [
            'carriers' => $carriers,
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        return view('admin.carriers.form', ['carrier' => null]);
    }

    public function store(Request $request, AuditService $audit): RedirectResponse
    {
        $data = $this->validated($request, null);
        $carrier = Carrier::create($data);

        $audit->log($request->user(), 'carrier.created', $carrier, null, $data);

        return redirect()->route('admin.carriers.index')->with('status', "Carrier {$carrier->name} was created.");
    }

    public function edit(Carrier $carrier): View
    {
        return view('admin.carriers.form', ['carrier' => $carrier]);
    }

    public function update(Request $request, Carrier $carrier, AuditService $audit): RedirectResponse
    {
        $data = $this->validated($request, $carrier);
        $old = $carrier->only(array_keys($data));

        $carrier->update($data);

        $audit->log($request->user(), 'carrier.updated', $carrier, $old, $data);

        return redirect()->route('admin.carriers.index')->with('status', "Carrier {$carrier->name} was updated.");
    }

    public function destroy(Request $request, Carrier $carrier, AuditService $audit): RedirectResponse
    {
        if ($carrier->shipments()->exists()) {
            throw ValidationException::withMessages([
                'carrier' => ['This carrier is linked to existing shipments and cannot be deleted.'],
            ]);
        }

        $old = $carrier->only(['name', 'code', 'contact_email', 'is_active']);
        $name = $carrier->name;

        $audit->log($request->user(), 'carrier.deleted', $carrier, $old);
        $carrier->delete();

        return redirect()->route('admin.carriers.index')->with('status', "Carrier {$name} was deleted.");
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Carrier $carrier): array
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('carriers', 'name')->ignore($carrier)],
            'code' => ['required', 'string', 'max:10', 'alpha_dash', Rule::unique('carriers', 'code')->ignore($carrier)],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
