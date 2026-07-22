<?php

namespace App\Services;

use App\Models\Company;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PasswordResetService
{
    private const TOKEN_TTL_MINUTES = 60;

    public function sendResetLink(Company $company, string $email): void
    {
        $user = User::withoutTenantScope()
            ->where('company_id', $company->id)
            ->where('email', $email)
            ->first();

        // Deliberately don't reveal whether the email exists — same response either way.
        if (!$user) {
            return;
        }

        DB::table('password_reset_tokens')
            ->where('company_id', $company->id)
            ->where('email', $email)
            ->delete();

        $plainToken = Str::random(64);

        DB::table('password_reset_tokens')->insert([
            'company_id' => $company->id,
            'email' => $email,
            'token' => Hash::make($plainToken),
            'expires_at' => now()->addMinutes(self::TOKEN_TTL_MINUTES),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user->notify(new ResetPasswordNotification($plainToken, $company->slug));
    }

    /** @throws \InvalidArgumentException if the token is missing, expired, or wrong. */
    public function reset(Company $company, string $email, string $plainToken, string $newPassword): User
    {
        $record = DB::table('password_reset_tokens')
            ->where('company_id', $company->id)
            ->where('email', $email)
            ->first();

        if (!$record || now()->greaterThan($record->expires_at) || !Hash::check($plainToken, $record->token)) {
            throw new \InvalidArgumentException('This password reset token is invalid or has expired.');
        }

        $user = User::withoutTenantScope()
            ->where('company_id', $company->id)
            ->where('email', $email)
            ->firstOrFail();

        $user->update(['password' => Hash::make($newPassword)]);

        // Reset tokens are single-use.
        DB::table('password_reset_tokens')
            ->where('company_id', $company->id)
            ->where('email', $email)
            ->delete();

        // Revoke existing sessions so a stolen token/password can't keep working elsewhere.
        $user->tokens()->delete();

        return $user;
    }
}
