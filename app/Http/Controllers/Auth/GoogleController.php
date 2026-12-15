<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\ResolveNewUserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;

class GoogleController extends Controller
{
    public function redirect(): RedirectResponse
    {
        $google = Socialite::driver('google');

        abort_unless($google instanceof GoogleProvider, 500, 'Google sign-in is not configured.');

        // hd asks Google to offer only Cranleigh accounts.
        return $google->with(['hd' => config('intranet.google_domain')])->redirect();
    }

    public function callback(ResolveNewUserRole $resolveRole): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Throwable) {
            return redirect()->route('login')->with('error', 'Google sign-in failed. Please try again.');
        }

        $email = strtolower($googleUser->getEmail());

        // The hd parameter is only a hint to Google: enforce the domain here too.
        if (! str_ends_with($email, '@'.config('intranet.google_domain'))) {
            return redirect()->route('login')->with('error', 'Please sign in with your Cranleigh Google account.');
        }

        // Match on google_id first, then on email so super admins can set people up before they first sign in.
        $user = User::query()->where('google_id', $googleUser->getId())->first()
            ?? User::query()->where('email', $email)->first()
            ?? new User;

        $user->fill([
            'google_id' => $googleUser->getId(),
            'name' => $googleUser->getName() ?: $email,
            'email' => $email,
            'avatar' => $googleUser->getAvatar(),
            'last_login_at' => now(),
        ])->save();

        if (! $user->hasAnyRole(['staff', 'pupil'])) {
            $user->assignRole($resolveRole($email)->value);
        }

        Auth::login($user, remember: true);
        request()->session()->regenerate();

        return redirect()->intended(route('home'));
    }
}
