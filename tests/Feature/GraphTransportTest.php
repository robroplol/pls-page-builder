<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

const TOKEN_URL = 'login.microsoftonline.com/*';
const SEND_URL = 'graph.microsoft.com/v1.0/users/no-reply%40mivu.org/sendMail';

beforeEach(function () {
    config([
        'mail.default' => 'graph',
        'services.graph_mail' => [
            'tenant_id' => 'tenant',
            'client_id' => 'client',
            'client_secret' => 'secret',
            'sender' => 'no-reply@mivu.org',
        ],
    ]);
    Cache::flush();
});

function sendTestMail(): void
{
    Mail::raw('Hello from the test', fn ($m) => $m->to('someone@example.com', 'Someone')->subject('Graph test'));
}

test('a 202 from Graph sends the message as the fixed mailbox', function () {
    Http::fake([
        TOKEN_URL => Http::response(['access_token' => 'abc', 'expires_in' => 3599]),
        SEND_URL => Http::response('', 202),
    ]);

    sendTestMail();

    Http::assertSent(fn (Request $r) => str_contains($r->url(), 'users/no-reply%40mivu.org/sendMail')
        && $r->hasHeader('Authorization', 'Bearer abc')
        && $r['message']['subject'] === 'Graph test'
        && $r['message']['body']['contentType'] === 'Text'
        && $r['message']['toRecipients'][0]['emailAddress'] === ['address' => 'someone@example.com', 'name' => 'Someone']
        && $r['saveToSentItems'] === false);
});

test('a 403 throws an error that names the allowed sender', function () {
    Http::fake([
        TOKEN_URL => Http::response(['access_token' => 'abc']),
        SEND_URL => Http::response(['error' => ['code' => 'ErrorAccessDenied']], 403),
    ]);

    expect(fn () => sendTestMail())->toThrow(RuntimeException::class, 'must be no-reply@mivu.org');
});

test('a 429 is retried and then succeeds', function () {
    Http::fake([
        TOKEN_URL => Http::response(['access_token' => 'abc']),
        SEND_URL => Http::sequence()
            ->push('', 429, ['Retry-After' => '0'])
            ->push('', 202),
    ]);

    sendTestMail();

    Http::assertSentCount(3); // token + two sends
});

test('a 401 drops the cached token and retries once with a new one', function () {
    Http::fake([
        TOKEN_URL => Http::sequence()
            ->push(['access_token' => 'stale'])
            ->push(['access_token' => 'fresh']),
        SEND_URL => Http::sequence()
            ->push('', 401)
            ->push('', 202),
    ]);

    sendTestMail();

    Http::assertSent(fn (Request $r) => str_contains($r->url(), 'sendMail') && $r->hasHeader('Authorization', 'Bearer fresh'));
});

test('the token is requested once and reused across sends', function () {
    Http::fake([
        TOKEN_URL => Http::response(['access_token' => 'abc']),
        SEND_URL => Http::response('', 202),
    ]);

    sendTestMail();
    sendTestMail();

    expect(collect(Http::recorded())->filter(fn ($pair) => str_contains($pair[0]->url(), 'oauth2'))->count())->toBe(1);
});

test('a failed token request throws without sending', function () {
    Http::fake([
        TOKEN_URL => Http::response(['error' => 'invalid_client'], 401),
    ]);

    expect(fn () => sendTestMail())->toThrow(RuntimeException::class, 'Graph token request failed');
    Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'sendMail'));
});
