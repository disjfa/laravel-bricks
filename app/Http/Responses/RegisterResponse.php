<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;

/**
 * Fortify logs a new user in right after registering. Log them out again: they log in once their email address is
 * verified, see App\Actions\Fortify\AuthenticateVerifiedUser.
 */
class RegisterResponse implements RegisterResponseContract
{
    /**
     * @param  Request  $request
     */
    public function toResponse($request): RedirectResponse|JsonResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->wantsJson()) {
            return new JsonResponse('', 201);
        }

        return to_route('login')->with('status', __('Thanks for registering. Click the link in the email we sent you to verify your email address, then log in.'));
    }
}
