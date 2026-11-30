<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;

/**
 * The link in the verification email. Unlike Fortify's own route it works without being logged in, because
 * users can only log in after verifying.
 */
class VerifyEmailController extends Controller
{
    public function __invoke(User $user, string $hash): RedirectResponse
    {
        abort_unless(hash_equals(sha1($user->getEmailForVerification()), $hash), 403);

        if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return to_route('login')->with('status', __('Your email address is verified. You can log in now.'));
    }
}
