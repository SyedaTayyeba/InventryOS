<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\Company;
use App\Services\PasswordResetService;

class PasswordResetController extends Controller
{
    public function __construct(private PasswordResetService $passwordReset) {}

    public function sendResetLink(ForgotPasswordRequest $request)
    {
        $company = Company::where('slug', $request->string('company_slug'))->firstOrFail();

        $this->passwordReset->sendResetLink($company, $request->string('email'));

        // Same response whether or not the email exists, to avoid leaking account existence.
        return response()->json(['message' => 'If that account exists, a reset link has been sent.']);
    }

    public function reset(ResetPasswordRequest $request)
    {
        $company = Company::where('slug', $request->string('company_slug'))->firstOrFail();

        try {
            $this->passwordReset->reset(
                $company,
                $request->string('email'),
                $request->string('token'),
                $request->string('password'),
            );
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['message' => 'Password has been reset. Please log in again.']);
    }
}
