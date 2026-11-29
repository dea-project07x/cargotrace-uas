<?php

namespace App\Http\Controllers\Web;

use App\Enums\ExceptionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateExceptionRequest;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\RedirectResponse;

class ExceptionController extends Controller
{
    public function update(UpdateExceptionRequest $request, ShipmentException $exception, ExceptionService $exceptions): RedirectResponse
    {
        $updated = $exceptions->changeStatus(
            $exception,
            ExceptionStatus::from($request->validated('status')),
            $request->validated('resolution_notes'),
            $request->user()
        );

        return redirect()
            ->route('shipments.show', $updated->shipment_id)
            ->with('status', 'Exception is now '.strtolower($updated->status->value).'.');
    }
}
