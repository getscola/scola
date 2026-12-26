<?php

namespace App\Services\Auth;

use App\Exceptions\GoogleAuthException;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Two\User as SocialiteTwoUser;

class GoogleAuthService
{
    /**
     * Resolve or create a verified Scola user from a Google Socialite payload.
     *
     * @throws GoogleAuthException
     */
    public function findOrCreateUser(SocialiteUser $googleUser): User
    {
        ['googleId' => $googleId, 'email' => $email] = $this->assertVerifiedPayload($googleUser);

        return DB::transaction(function () use ($googleUser, $googleId, $email): User {
            $user = $this->resolveByGoogleId($googleId, $email);

            if ($user !== null) {
                return $user;
            }

            $existingByEmail = User::query()
                ->where('email', $email)
                ->lockForUpdate()
                ->first();

            if ($existingByEmail !== null) {
                return $this->linkExistingUser($existingByEmail, $googleId);
            }

            return $this->createGoogleUser($googleUser, $googleId, $email);
        });
    }

    /**
     * Validate that the Google payload contains a verified email and required identifiers.
     *
     * @return array{googleId: string, email: string}
     *
     * @throws GoogleAuthException
     */
    private function assertVerifiedPayload(SocialiteUser $googleUser): array
    {
        $raw = $googleUser instanceof SocialiteTwoUser ? ($googleUser->user ?? []) : [];
        $emailVerified = ($raw['email_verified'] ?? false) === true;
        $googleId = trim((string) $googleUser->getId());
        $email = strtolower(trim((string) $googleUser->getEmail()));

        if (! $emailVerified || $googleId === '' || $email === '') {
            throw new GoogleAuthException('Your Google account email must be verified to sign in.');
        }

        return [
            'googleId' => $googleId,
            'email' => $email,
        ];
    }

    /**
     * Look up an existing user by Google ID and mark their email verified if it matches.
     */
    private function resolveByGoogleId(string $googleId, string $email): ?User
    {
        $user = User::query()
            ->where('google_id', $googleId)
            ->lockForUpdate()
            ->first();

        if ($user === null) {
            return null;
        }

        if (! $user->hasVerifiedEmail() && strtolower($user->email) === $email) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        return $user;
    }

    /**
     * Link a verified Google identity to an existing email-matched user.
     *
     * @throws GoogleAuthException
     */
    private function linkExistingUser(User $user, string $googleId): User
    {
        if ($user->google_id !== null && $user->google_id !== $googleId) {
            throw new GoogleAuthException('This email is already linked to a different Google account.');
        }

        if (! $user->hasVerifiedEmail()) {
            // Unverified email-only accounts could have been pre-registered before OAuth;
            // clear credentials and active sessions before linking the verified Google identity.
            $user->forceFill([
                'google_id' => $googleId,
                'email_verified_at' => now(),
                'password' => null,
                'remember_token' => Str::random(60),
            ])->save();

            DB::table('sessions')->where('user_id', $user->id)->delete();
        } else {
            $user->forceFill([
                'google_id' => $googleId,
            ])->save();
        }

        return $user;
    }

    /**
     * Create a new verified, passwordless user from the Google payload.
     */
    private function createGoogleUser(SocialiteUser $googleUser, string $googleId, string $email): User
    {
        $name = trim((string) $googleUser->getName());
        if ($name === '') {
            $name = strstr($email, '@', true) ?: 'Student';
        }
        $name = mb_substr($name, 0, 255);

        return User::query()->forceCreate([
            'name' => $name,
            'email' => $email,
            'google_id' => $googleId,
            'password' => null,
            'email_verified_at' => now(),
        ]);
    }
}
