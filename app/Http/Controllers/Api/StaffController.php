<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStaffRequest;
use App\Http\Requests\UpdateStaffRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class StaffController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', User::class);

        $staff = User::query()->with('warehouses:id,name')->orderBy('name')->get();

        return UserResource::collection($staff);
    }

    /** POST /api/staff — owner invites a new staff member into their own company. */
    public function store(StoreStaffRequest $request)
    {
        $user = User::create([
            // company_id is auto-filled by BelongsToCompany from the acting
            // owner's own company_id — never trusted from the request body.
            'name' => $request->string('name'),
            'email' => $request->string('email'),
            'password' => Hash::make($request->string('password')),
            'role' => $request->string('role'),
        ]);

        if ($request->filled('warehouse_ids')) {
            $user->warehouses()->sync($request->input('warehouse_ids'));
        }

        event(new Registered($user));

        return UserResource::make($user->load('warehouses'))->response()->setStatusCode(201);
    }

    public function update(UpdateStaffRequest $request, User $user)
    {
        $user->update($request->only(['name', 'role', 'is_active']));

        if ($request->has('warehouse_ids')) {
            $user->warehouses()->sync($request->input('warehouse_ids'));
        }

        return UserResource::make($user->fresh('warehouses'));
    }

    public function destroy(User $user)
    {
        $this->authorize('delete', $user);

        // Soft delete + revoke tokens — the account stops being able to log in
        // immediately, without losing the audit trail (stock_movements.created_by,
        // purchase_orders.created_by, etc. all reference this user's id).
        $user->tokens()->delete();
        $user->delete();

        return response()->noContent();
    }
}
