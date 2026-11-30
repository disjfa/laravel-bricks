<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Fortify;

class AuthenticateVerifiedUser
{
    /**
     * The user for a correct email address and password, once that email address is verified. An unverified user
     * gets a new verification link and an error instead, so registering alone is not enough to log in.
     */
    public function __invoke(Request $request): ?User
    {
        $user = User::query()->firstWhere('email', $request->string(Fortify::username())->toString());

        if ($user === null || ! Hash::check($request->string('password')->toString(), $user->password)) {
            return null;
        }

        if (! $user->hasVerifiedEmail()) {
            $user->sendEmailVerificationNotification();

            throw ValidationException::withMessages([
                Fortify::username() => __('Verify your email address before you log in. We sent you a new verification link.'),
            ]);
        }

        return $user;
    }
}
