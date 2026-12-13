<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

class ResetUserPassword implements ResetsUserPasswords
{
    use PasswordValidationRules;

    /**
     * Validate and reset the user's forgotten password.
     *
     * @param  array<string, string>  $input
     */
    public function reset(User $user, array $input): void
    {
        Validator::make($input, [
            'password' => $this->passwordRules(),
        ])->validate();

        $user->forceFill([
            'password' => $input['password'],
        ])->save();

        // Someone with a pending invitation who uses "Forgot password" gets a
        // fresh token that replaces the invitation's (both use the password
        // broker). Proving control of the inbox here is the same proof the
        // invitation asks for, so finish the invitation instead of leaving the
        // account inactive. Disabled users have no invited_at and stay disabled.
        if ($user->invited_at !== null) {
            $user->forceFill([
                'email_verified_at' => $user->email_verified_at ?? now(),
                'invited_at' => null,
            ])->save();

            User::query()->whereKey($user->id)->update(['is_active' => true]);
        }
    }
}
