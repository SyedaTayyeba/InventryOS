<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AssignWarehouseStaffRequest;
use App\Http\Requests\StoreWarehouseRequest;
use App\Http\Requests\UpdateWarehouseRequest;
use App\Http\Resources\WarehouseResource;
use App\Models\Warehouse;
use Illuminate\Http\Request;

class WarehouseController extends Controller
{
    public function index(Request $request)
    {
        $warehouses = Warehouse::query()
            ->when($request->has('is_active'), fn ($q) => $q->where('is_active', $request->boolean('is_active')))
            ->orderBy('name')
            ->get();

        return WarehouseResource::collection($warehouses);
    }

    public function store(StoreWarehouseRequest $request)
    {
        $warehouse = Warehouse::create($request->validated());

        return WarehouseResource::make($warehouse)->response()->setStatusCode(201);
    }

    public function show(Warehouse $warehouse)
    {
        $this->authorize('view', $warehouse);

        return WarehouseResource::make($warehouse->load('staff'));
    }

    public function update(UpdateWarehouseRequest $request, Warehouse $warehouse)
    {
        $warehouse->update($request->validated());

        return WarehouseResource::make($warehouse->fresh());
    }

    public function destroy(Warehouse $warehouse)
    {
        $this->authorize('delete', $warehouse);

        if ($warehouse->stockLevels()->where('quantity', '>', 0)->exists()) {
            return response()->json([
                'message' => 'Cannot delete a warehouse that still holds stock. Transfer or adjust it to zero first.',
            ], 422);
        }

        $warehouse->delete();

        return response()->noContent();
    }

    /** PUT /api/warehouses/{warehouse}/staff — replaces the full staff roster for this warehouse. */
    public function assignStaff(AssignWarehouseStaffRequest $request, Warehouse $warehouse)
    {
        $warehouse->staff()->sync($request->input('user_ids'));

        return WarehouseResource::make($warehouse->load('staff'));
    }
}
