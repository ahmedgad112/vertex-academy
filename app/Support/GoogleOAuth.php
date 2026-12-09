<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * "Sign in with Google" over plain OAuth 2.0 / OpenID Connect.
 */
class GoogleOAuth
{
    public const AUTHORIZE_URL = 'https://accounts.google.com/o/oauth2/v2/auth';

    public const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    public const USERINFO_URL = 'https://openidconnect.googleapis.com/v1/userinfo';

    public static function enabled(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    public static function authorizeUrl(string $state): string
    {
        return self::AUTHORIZE_URL.'?'.http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => config('services.google.redirect'),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
            'access_type' => 'online',
        ]);
    }

    /**
     * Trade the one-time code for the Google account's profile.
     *
     * @return array{sub: string, email: string, email_verified: bool, name: ?string}
     *
     * @throws RuntimeException when Google refuses the code or cannot be reached
     */
    public static function userFromCode(string $code): array
    {
        try {
            $token = Http::asForm()->timeout(15)->post(self::TOKEN_URL, [
                'code' => $code,
                'client_id' => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'redirect_uri' => config('services.google.redirect'),
                'grant_type' => 'authorization_code',
            ]);

            if ($token->failed() || ! is_string($token->json('access_token'))) {
                throw new RuntimeException('Google refused the sign-in code.');
            }

            $profile = Http::withToken($token->json('access_token'))->timeout(15)->get(self::USERINFO_URL);
        } catch (ConnectionException $exception) {
            throw new RuntimeException('Google could not be reached.', previous: $exception);
        }

        if ($profile->failed() || ! is_string($profile->json('sub')) || ! is_string($profile->json('email'))) {
            throw new RuntimeException('Google did not return the account profile.');
        }

        return [
            'sub' => $profile->json('sub'),
            'email' => strtolower($profile->json('email')),
            'email_verified' => (bool) $profile->json('email_verified'),
            'name' => $profile->json('name'),
        ];
    }
}
