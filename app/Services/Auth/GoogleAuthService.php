<?php

namespace App\Services\Auth;

use App\Exceptions\GoogleAuthException;
use App\Models\User;
use Laravel\Socialite\Contracts\User as SocialiteUser;

class GoogleAuthService
{
    /**
     * Resolve or create a verified Scola user from a Google Socialite payload.
     *
     * @throws GoogleAuthException
     */
    public function findOrCreateUser(SocialiteUser $googleUser): User
    {
        $raw = $googleUser->user ?? [];
        $emailVerified = ($raw['email_verified'] ?? false) === true;
        $googleId = (string) $googleUser->getId();
        $email = strtolower(trim((string) $googleUser->getEmail()));

        if (! $emailVerified || $googleId === '' || $email === '') {
            throw new GoogleAuthException('Your Google account email must be verified to sign in.');
        }

        $user = User::query()->where('google_id', $googleId)->first();

        if ($user !== null) {
            if (! $user->hasVerifiedEmail()) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }

            return $user;
        }

        $user = User::query()->where('email', $email)->first();

        if ($user !== null) {
            $user->forceFill([
                'google_id' => $googleId,
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();

            return $user;
        }

        $name = trim((string) $googleUser->getName());
        if ($name === '') {
            $name = strstr($email, '@', true) ?: 'Student';
        }

        return User::query()->forceCreate([
            'name' => $name,
            'email' => $email,
            'google_id' => $googleId,
            'password' => null,
            'email_verified_at' => now(),
        ]);
    }
}
