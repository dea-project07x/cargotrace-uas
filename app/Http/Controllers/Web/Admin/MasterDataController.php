<?php

namespace App\Http\Controllers\Web\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\User;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\View\View;

class MasterDataController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return ['can:manage-reference-data'];
    }

    public function index(): View
    {
        return view('admin.master-data.index', [
            'carriers' => [
                'total' => Carrier::query()->count(),
                'active' => Carrier::query()->where('is_active', true)->count(),
                'inactive' => Carrier::query()->where('is_active', false)->count(),
            ],
            'locations' => [
                'total' => Location::query()->count(),
                'countries' => Location::query()->distinct('country_code')->count('country_code'),
            ],
            'users' => [
                'total' => User::query()->count(),
                'admins' => User::query()->where('role', UserRole::Admin->value)->count(),
                'operators' => User::query()->where('role', UserRole::Operator->value)->count(),
                'customers' => User::query()->where('role', UserRole::Customer->value)->count(),
            ],
        ]);
    }
}
