<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

class SocialLoginController extends Controller
{
    private const ALLOWED_PROVIDERS = ['google'];

    public function redirect(string $provider)
    {
        abort_unless(in_array($provider, self::ALLOWED_PROVIDERS, true), 404);

        return Socialite::driver($provider)->redirect();
    }

    public function callback(string $provider)
    {
        abort_unless(in_array($provider, self::ALLOWED_PROVIDERS, true), 404);

        try {
            $socialUser = Socialite::driver($provider)->user();
        } catch (\Throwable $e) {
            return redirect()->route('login')->withErrors([
                'email' => 'Unable to sign in with Google. Please try again.',
            ]);
        }

        $email = $socialUser->getEmail();

        $user = User::where('provider_id', $socialUser->getId())
            ->where('provider_name', $provider)
            ->first();

        if ($user) {
            $emailTaken = User::where('email', $email)->where('id', '!=', $user->id)->exists();

            $user->update([
                'name' => $socialUser->getName() ?? $socialUser->getNickname() ?? $user->name,
                'email' => $emailTaken ? $user->email : $email,
            ]);
        } else {
            if (User::where('email', $email)->exists()) {
                return redirect()->route('login')->withErrors([
                    'email' => 'An account with this email already exists. Please log in using your password.',
                ]);
            }

            $user = User::create([
                'provider_id' => $socialUser->getId(),
                'provider_name' => $provider,
                'name' => $socialUser->getName() ?? $socialUser->getNickname() ?? 'User',
                'email' => $email,
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();
        }

        Auth::login($user, true);
        request()->session()->regenerate();

        return redirect()->intended('/dashboard');
    }
}
