<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterCompanyRequest;
use App\Models\Company;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    
    /**
     * POST /api/auth/register
     * Public signup: creates a new tenant (Company) plus its first user, who is
     * always a company_owner. Anyone wanting a different role must be invited
     * by an owner afterwards — this endpoint can't be used to create staff.
     */
    public function register(RegisterCompanyRequest $request)
    {
        
        $company = Company::create([
            'name' => $request->string('company_name'),
            'slug' => $this->uniqueSlug($request->string('company_name')),
            'owner_email' => $request->string('owner_email'),
            'status' => 'trial',
            'trial_ends_at' => now()->addDays(14),
        ]);

        $owner = User::create([
            'company_id' => $company->id,
            'name' => $request->string('owner_name'),
            'email' => $request->string('owner_email'),
            'password' => Hash::make($request->string('password')),
            'role' => 'company_owner',
        ]);

        event(new Registered($owner));

        $token = $owner->createToken($request->input('device_name', 'api'))->plainTextToken;

        return response()->json([
            'company' => ['id' => $company->id, 'name' => $company->name, 'slug' => $company->slug],
            'user' => ['id' => $owner->id, 'name' => $owner->name, 'email' => $owner->email, 'role' => $owner->role],
            'token' => $token,
        ], 201);
    }

    /** POST /api/auth/login */
    public function login(LoginRequest $request)
    {
//         //  dd($request->all());
//          {
//     return response()->json([
//         'step' => 1,
//         'data' => $request->all(),
//     ]);
// }
        $company = Company::where('slug', $request->string('company_slug'))->firstOrFail();

        $user = User::withoutTenantScope()
            ->where('company_id', $company->id)
            ->where('email', $request->string('email'))
            ->first();

        if (!$user || !Hash::check($request->string('password'), $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['These credentials do not match our records.'],
            ]);
        }

        if (!$user->is_active) {
            throw ValidationException::withMessages([
                'email' => ['This account has been deactivated. Contact your company owner.'],
            ]);
        }

        $token = $user->createToken($request->input('device_name', 'api'))->plainTextToken;

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'company_id' => $user->company_id,
            ],
            'token' => $token,
        ]);
    }

    /** POST /api/auth/logout */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out.']);
    }

    /** GET /api/auth/me */
    public function me(Request $request)
    {
        return response()->json(['user' => $request->user()->only(['id', 'name', 'email', 'role', 'company_id'])]);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i = 1;

        while (Company::where('slug', $slug)->exists()) {
            $slug = "{$base}-" . $i++;
        }

        return $slug;
    }
}
