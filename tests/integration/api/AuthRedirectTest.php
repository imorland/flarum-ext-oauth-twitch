<?php

/*
 * This file is part of ianm/oauth-twitch.
 *
 * Copyright (c) 2022 IanM.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace IanM\OAuthTwitch\Tests\integration\api;

use Flarum\Testing\integration\TestCase;
use PHPUnit\Framework\Attributes\Test;

class AuthRedirectTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('fof-oauth', 'ianm-oauth-twitch');

        $this->setting('fof-oauth.twitch', '1');
        $this->setting('fof-oauth.twitch.client_id', 'test-client-id');
        $this->setting('fof-oauth.twitch.client_secret', 'test-client-secret');
    }

    #[Test]
    public function auth_route_redirects_to_twitch_with_the_email_scope(): void
    {
        $response = $this->send($this->request('GET', '/auth/twitch'));

        $this->assertSame(302, $response->getStatusCode());

        $location = $response->getHeaderLine('Location');
        $this->assertStringStartsWith('https://id.twitch.tv/oauth2/authorize?', $location);

        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $this->assertSame('user:read:email', $query['scope']);
        $this->assertSame('test-client-id', $query['client_id']);
        $this->assertStringEndsWith('/auth/twitch', $query['redirect_uri']);
    }

    #[Test]
    public function auth_route_is_not_found_while_the_provider_is_disabled(): void
    {
        $this->setting('fof-oauth.twitch', '0');

        $response = $this->send($this->request('GET', '/auth/twitch'));

        $this->assertSame(404, $response->getStatusCode());
    }
}
