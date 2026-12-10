<?php

/*
 * This file is part of ianm/oauth-twitch.
 *
 * Copyright (c) 2022 IanM.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace IanM\OAuthTwitch\Providers;

use Flarum\Forum\Auth\Registration;
use FoF\OAuth\Provider;
use Illuminate\Support\Arr;
use League\OAuth2\Client\Provider\AbstractProvider;
use Vertisan\OAuth2\Client\Provider\TwitchHelix;
use Vertisan\OAuth2\Client\Provider\TwitchHelixResourceOwner;

class Twitch extends Provider
{
    public function name(): string
    {
        return 'twitch';
    }

    public function link(): string
    {
        return 'https://dev.twitch.tv/docs/authentication/register-app';
    }

    public function fields(): array
    {
        return [
            'client_id'     => 'required',
            'client_secret' => 'required',
        ];
    }

    public function provider(string $redirectUri): AbstractProvider
    {
        return new TwitchHelix([
            'clientId'     => $this->getSetting('client_id'),
            'clientSecret' => $this->getSetting('client_secret'),
            'redirectUri'  => $redirectUri,
        ]);
    }

    public function pkceEnabled(): bool
    {
        return false;
    }

    public function options(): array
    {
        return [
            'scope' => ['user:read:email'],
        ];
    }

    /**
     * @param TwitchHelixResourceOwner $user
     */
    public function suggestions(Registration $registration, mixed $user, string $token): void
    {
        $registration
            ->suggestUsername($this->username($user))
            ->setPayload($user->toArray());

        // Without an email the sign-up form asks for one.
        if ($email = $this->getProviderVerifiedEmail($user, $token)) {
            $registration->provideTrustedEmail($email);
        }

        // Sign-ups keep Twitch's default picture; linked accounts don't (see avatarUrl()).
        $this->provideAvatar($registration, $this->profileImageUrl($user));
    }

    /**
     * @param TwitchHelixResourceOwner $user
     */
    public function avatarUrl(mixed $user, string $token): ?string
    {
        $url = $this->profileImageUrl($user);

        return $url && ! str_contains($url, '/user-default-pictures') ? $url : null;
    }

    /**
     * Twitch includes the email address only once the user has verified it.
     *
     * @see https://dev.twitch.tv/docs/api/reference/users#get-users
     *
     * @param TwitchHelixResourceOwner $user
     */
    public function getProviderVerifiedEmail(mixed $user, string $token): ?string
    {
        // The resource owner's typed getters throw a TypeError when Twitch omits the field.
        return Arr::get($user->toArray(), 'email') ?: null;
    }

    /**
     * The display name, unless it is localised: usernames keep only ASCII, so fall back to the login.
     *
     * @param TwitchHelixResourceOwner $user
     */
    protected function username(mixed $user): string
    {
        $displayName = $user->getDisplayName();

        return strcasecmp($displayName, $user->getLogin()) === 0 ? $displayName : $user->getLogin();
    }

    /**
     * @param TwitchHelixResourceOwner $user
     */
    protected function profileImageUrl(mixed $user): ?string
    {
        return Arr::get($user->toArray(), 'profile_image_url') ?: null;
    }
}
