<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExceptionRequest;
use App\Models\Shipment;
use App\Services\ExceptionService;
use Illuminate\Http\RedirectResponse;

class ShipmentExceptionController extends Controller
{
    public function store(StoreExceptionRequest $request, Shipment $shipment, ExceptionService $exceptions): RedirectResponse
    {
        $exceptions->open($shipment, $request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('status', 'Exception reported. The customer and staff were notified.');
    }
}
