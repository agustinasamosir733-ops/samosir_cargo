<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExceptionRequest;
use App\Http\Requests\UpdateExceptionRequest;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ExceptionController extends Controller
{
    public function __construct(
        private readonly ExceptionService $exceptionService
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();

        $query = ShipmentException::query()
            ->with(['shipment.customer', 'shipment.carrier', 'reporter', 'resolver'])
            ->latest('detected_at');

        if ($user->isCustomer()) {
            $query->whereHas('shipment', fn ($q) => $q->where('customer_id', $user->id));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('type')) {
            $query->where('type', $request->string('type'));
        }

        if ($request->filled('severity')) {
            $query->where('severity', $request->string('severity'));
        }

        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            $query->where(function ($q) use ($term): void {
                $q->where('title', 'like', "%{$term}%")
                    ->orWhereHas('shipment', fn ($sq) => $sq->where('shipment_number', 'like', "%{$term}%"));
            });
        }

        $shipmentsForForm = ($user->isAdministrator() || $user->isOperator())
            ? Shipment::where('status', '!=', Shipment::STATUS_DELIVERED)->orderByDesc('id')->get()
            : collect();

        return view('exceptions.index', [
            'exceptions' => $query->paginate(10)->withQueryString(),
            'shipments' => $shipmentsForForm,
            'types' => ShipmentException::TYPES,
            'statuses' => ShipmentException::STATUSES,
        ]);
    }

    public function store(StoreExceptionRequest $request, Shipment $shipment): RedirectResponse
    {
        Gate::authorize('manageExceptions', $shipment);

        $this->exceptionService->report($shipment, $request->validated(), $request->user());

        return back()->with('success', "Exception reported for {$shipment->shipment_number}.");
    }

    public function storeFromIndex(StoreExceptionRequest $request): RedirectResponse
    {
        $request->validate(['shipment_id' => ['required', 'integer', 'exists:shipments,id']]);
        $shipment = Shipment::findOrFail($request->integer('shipment_id'));

        Gate::authorize('manageExceptions', $shipment);

        $this->exceptionService->report($shipment, $request->validated(), $request->user());

        return redirect()->route('exceptions.index')->with('success', "Exception reported for {$shipment->shipment_number}.");
    }

    public function update(UpdateExceptionRequest $request, ShipmentException $shipmentException): RedirectResponse
    {
        Gate::authorize('manageExceptions', $shipmentException->shipment);

        $this->exceptionService->updateStatus($shipmentException, $request->validated(), $request->user());

        return back()->with('success', 'Exception status updated.');
    }
}
