<?php

/*
 * This file is part of ianm/oauth-twitch.
 *
 * Copyright (c) 2022 IanM.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace IanM\OAuthTwitch\Tests\unit\Providers;

use Flarum\Forum\Auth\Registration;
use Flarum\Settings\SettingsRepositoryInterface;
use Flarum\Testing\unit\TestCase;
use IanM\OAuthTwitch\Providers\Twitch;
use PHPUnit\Framework\Attributes\Test;
use Vertisan\OAuth2\Client\Provider\TwitchHelixResourceOwner;

class TwitchTest extends TestCase
{
    private const CUSTOM_AVATAR = 'https://static-cdn.jtvnw.net/jtv_user_pictures/abc-profile_image-300x300.png';
    private const DEFAULT_AVATAR = 'https://static-cdn.jtvnw.net/user-default-pictures-uv/de130ab0-def7-11e9-b668-784f43822e80-profile_image-300x300.png';

    private function provider(bool $disableAvatars = false): Twitch
    {
        $settings = $this->createStub(SettingsRepositoryInterface::class);
        $settings->method('get')->willReturnCallback(
            fn (string $key) => $key === 'fof-oauth.disable_avatars' ? ($disableAvatars ? '1' : '0') : null
        );

        return new Twitch($settings);
    }

    private function owner(array $fields): TwitchHelixResourceOwner
    {
        return new TwitchHelixResourceOwner(['data' => [array_merge([
            'id'           => '141981764',
            'login'        => 'twitchdev',
            'display_name' => 'TwitchDev',
        ], $fields)]]);
    }

    #[Test]
    public function verified_email_is_trusted_and_custom_avatar_provided(): void
    {
        $registration = new Registration();
        $user = $this->owner(['email' => 'dev@example.com', 'profile_image_url' => self::CUSTOM_AVATAR]);

        $this->provider()->suggestions($registration, $user, 'token');

        $this->assertSame('dev@example.com', $registration->getProvided()['email']);
        $this->assertSame('TwitchDev', $registration->getSuggested()['username']);
        $this->assertSame(self::CUSTOM_AVATAR, $registration->getProvided()['avatar_url']);
        $this->assertSame('dev@example.com', $this->provider()->getProviderVerifiedEmail($user, 'token'));
    }

    #[Test]
    public function localised_display_name_falls_back_to_login(): void
    {
        $registration = new Registration();
        $user = $this->owner(['display_name' => 'ツイッチ開発', 'email' => 'dev@example.com']);

        $this->provider()->suggestions($registration, $user, 'token');

        $this->assertSame('twitchdev', $registration->getSuggested()['username']);
    }

    #[Test]
    public function missing_email_leaves_it_for_the_sign_up_form(): void
    {
        $registration = new Registration();
        $user = $this->owner(['profile_image_url' => self::CUSTOM_AVATAR]);

        $this->provider()->suggestions($registration, $user, 'token');

        $this->assertArrayNotHasKey('email', $registration->getProvided());
        $this->assertArrayNotHasKey('email', $registration->getSuggested());
        $this->assertNull($this->provider()->getProviderVerifiedEmail($user, 'token'));
    }

    #[Test]
    public function default_avatar_is_given_to_sign_ups_but_not_to_linked_accounts(): void
    {
        $registration = new Registration();
        $user = $this->owner(['email' => 'dev@example.com', 'profile_image_url' => self::DEFAULT_AVATAR]);

        $this->provider()->suggestions($registration, $user, 'token');

        $this->assertSame(self::DEFAULT_AVATAR, $registration->getProvided()['avatar_url']);
        $this->assertNull($this->provider()->avatarUrl($user, 'token'));
    }

    #[Test]
    public function custom_avatar_is_given_to_linked_accounts(): void
    {
        $user = $this->owner(['profile_image_url' => self::CUSTOM_AVATAR]);

        $this->assertSame(self::CUSTOM_AVATAR, $this->provider()->avatarUrl($user, 'token'));
    }

    #[Test]
    public function no_avatar_when_avatars_are_disabled(): void
    {
        $registration = new Registration();
        $user = $this->owner(['email' => 'dev@example.com', 'profile_image_url' => self::CUSTOM_AVATAR]);

        $this->provider(true)->suggestions($registration, $user, 'token');

        $this->assertArrayNotHasKey('avatar_url', $registration->getProvided());
    }
}
