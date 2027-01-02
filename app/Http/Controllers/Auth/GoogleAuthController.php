<?php

namespace App\Http\Controllers\Auth;

use App\Exceptions\GoogleAuthException;
use App\Http\Controllers\Controller;
use App\Services\Auth\GoogleAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

class GoogleAuthController extends Controller
{
    public function __construct(
        private readonly GoogleAuthService $googleAuthService,
    ) {}

    /**
     * Redirect the user to Google's OAuth consent screen.
     */
    public function redirect(): SymfonyRedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    /**
     * Handle the OAuth callback from Google.
     */
    public function callback(Request $request): RedirectResponse
    {
        if ($request->filled('error')) {
            return to_route('login')->withErrors([
                'google' => 'Google sign-in was canceled or denied.',
            ]);
        }

        try {
            $googleUser = Socialite::driver('google')->user();
            $user = $this->googleAuthService->findOrCreateUser($googleUser);
        } catch (GoogleAuthException $e) {
            return to_route('login')->withErrors([
                'google' => $e->getMessage(),
            ]);
        } catch (InvalidStateException) {
            return to_route('login')->withErrors([
                'google' => 'Unable to complete Google sign-in. Please try again.',
            ]);
        } catch (Throwable $e) {
            report($e);

            return to_route('login')->withErrors([
                'google' => 'Unable to complete Google sign-in. Please try again.',
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
