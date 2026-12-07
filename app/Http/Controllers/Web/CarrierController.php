<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCarrierRequest;
use App\Models\Carrier;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CarrierController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {
    }

    public function index(Request $request): View
    {
        $query = Carrier::query()->withCount('shipments');

        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            $query->where(function ($q) use ($term): void {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('code', 'like', "%{$term}%");
            });
        }

        if ($request->filled('mode')) {
            $query->where('mode', $request->string('mode'));
        }

        return view('carriers.index', [
            'carriers' => $query->orderBy('name')->paginate(10)->withQueryString(),
            'modes' => [Carrier::MODE_SEA, Carrier::MODE_AIR, Carrier::MODE_LAND, Carrier::MODE_MULTIMODAL],
        ]);
    }

    public function store(StoreCarrierRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['code'] = strtoupper(trim($data['code']));
        $data['is_active'] = $request->boolean('is_active', true);

        $carrier = Carrier::create($data);

        $this->auditLogService->log($request->user(), 'CARRIER_CREATED', 'Carrier', $carrier->id, null, $carrier->only(['name', 'code', 'mode']), $request);

        return redirect()->route('carriers.index')->with('success', "Carrier {$carrier->name} added successfully.");
    }

    public function update(StoreCarrierRequest $request, Carrier $carrier): RedirectResponse
    {
        $old = $carrier->only(['name', 'code', 'mode', 'is_active']);
        $data = $request->validated();
        $data['code'] = strtoupper(trim($data['code']));
        $data['is_active'] = $request->boolean('is_active');

        $carrier->update($data);

        $this->auditLogService->log($request->user(), 'CARRIER_UPDATED', 'Carrier', $carrier->id, $old, $carrier->only(['name', 'code', 'mode', 'is_active']), $request);

        return redirect()->route('carriers.index')->with('success', "Carrier {$carrier->name} updated.");
    }

    public function destroy(Request $request, Carrier $carrier): RedirectResponse
    {
        if ($carrier->shipments()->exists()) {
            return back()->withErrors(['carrier' => "Cannot delete {$carrier->name} because it is assigned to existing shipments."]);
        }

        $snapshot = $carrier->only(['name', 'code']);
        $id = $carrier->id;
        $carrier->delete();

        $this->auditLogService->log($request->user(), 'CARRIER_DELETED', 'Carrier', $id, $snapshot, null, $request);

        return redirect()->route('carriers.index')->with('success', "Carrier {$snapshot['name']} deleted.");
    }
}
