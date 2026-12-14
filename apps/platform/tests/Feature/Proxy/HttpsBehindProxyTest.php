<?php

declare(strict_types=1);

use App\Http\Proxy\Https;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

/*
 * The preview sits behind Cloudflare and Caddy (S23.4). Without trusting
 * them, every redirect and link was http://, which browsers block on an
 * https page: sign-in, sign-out, lesson video and shared links all broke.
 */

afterEach(function () {
    TrustProxies::flushState();
    URL::forceScheme(null);
});

/** A request as Caddy forwards it: from the private network, saying it was https. */
function viaProxy(): array
{
    return ['REMOTE_ADDR' => '172.18.0.7', 'HTTP_X_FORWARDED_PROTO' => 'https', 'HTTP_X_FORWARDED_HOST' => 'realpod.app', 'HTTP_X_FORWARDED_PORT' => '443'];
}

it('sends a signed-in person on to an https page behind the proxy', function () {
    Https::configure('*', 'https://realpod.app');
    $user = User::factory()->create();

    $response = $this->withServerVariables(viaProxy())->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

    expect($response->headers->get('Location'))->toStartWith('https://realpod.app/');
});

it('builds every link with https when APP_URL is https, even without proxy headers', function () {
    Https::configure(null, 'https://realpod.app');

    expect(url('/agent/james-miller'))->toStartWith('https://')
        ->and(route('login'))->toStartWith('https://');
});

it('believes forwarded headers only from trusted proxies', function () {
    Https::configure('10.0.0.1', 'http://localhost');

    $this->withServerVariables(viaProxy())->get('/up');
    expect(request()->isSecure())->toBeFalse();

    Https::configure('172.18.0.0/16', 'http://localhost');
    $this->withServerVariables(viaProxy())->get('/up');
    expect(request()->isSecure())->toBeTrue();
});

it('changes nothing for local http development', function () {
    Https::configure('', 'http://localhost');

    expect(url('/dashboard'))->toStartWith('http://');
});
