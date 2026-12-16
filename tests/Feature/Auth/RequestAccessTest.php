<?php

use App\Http\Controllers\AccessRequestController;
use App\Models\User;
use App\Notifications\AccessRequested;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;

beforeEach(fn () => config(['services.access_requests.to' => 'admin-inbox@example.org']));

test('self sign-up is gone', function () {
    // 405, not 404: "/register" only matches the page delete route (DELETE /{page}).
    $this->get('/register')->assertMethodNotAllowed();
    $this->post('/register', ['name' => 'X', 'email' => 'x@example.com', 'password' => 'p', 'password_confirmation' => 'p'])
        ->assertMethodNotAllowed();
    expect(User::where('email', 'x@example.com')->exists())->toBeFalse();
});

test('login page links to request access', function () {
    $this->get(route('login'))->assertSee(route('access-request.create'));
});

test('request access form can be rendered', function () {
    $this->get(route('access-request.create'))->assertOk()->assertSee('Request access');
});

test('a request is emailed to the configured address', function () {
    Notification::fake();

    $this->from(route('access-request.create'))->post(route('access-request.store'), [
        'name' => 'Pat Doe',
        'email' => 'pat@example.org',
        'reason' => 'I build course pages for the PLS team.',
    ])->assertSessionHas('status', AccessRequestController::SENT_MESSAGE);

    Notification::assertSentOnDemand(AccessRequested::class, function ($notification, $channels, AnonymousNotifiable $notifiable) {
        $mail = $notification->toMail($notifiable);

        return $notifiable->routes['mail'] === 'admin-inbox@example.org'
            && $notification->email === 'pat@example.org'
            && $mail->replyTo[0][0] === 'pat@example.org'
            && str_contains($mail->actionUrl, route('admin.users.create'));
    });
});

test('a request for an existing account says so in the email but not to the requester', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->post(route('access-request.store'), ['name' => 'X', 'email' => $user->email, 'reason' => 'Forgot'])
        ->assertSessionHas('status', AccessRequestController::SENT_MESSAGE);

    Notification::assertSentOnDemand(AccessRequested::class, fn ($n) => $n->alreadyHasAccount === true);
});

test('honeypot submissions are dropped silently', function () {
    Notification::fake();

    $this->post(route('access-request.store'), [
        'name' => 'Bot', 'email' => 'bot@example.com', 'reason' => 'spam', 'website' => 'http://spam.example',
    ])->assertSessionHas('status', AccessRequestController::SENT_MESSAGE);

    Notification::assertNothingSent();
});

test('name, email and reason are required', function () {
    $this->post(route('access-request.store'), [])->assertSessionHasErrors(['name', 'email', 'reason']);
});

test('requests are rate limited', function () {
    Notification::fake();
    foreach (range(1, 5) as $i) {
        $this->post(route('access-request.store'), ['name' => 'N', 'email' => "n{$i}@example.com", 'reason' => 'r'])->assertRedirect();
    }
    $this->post(route('access-request.store'), ['name' => 'N', 'email' => 'n6@example.com', 'reason' => 'r'])->assertStatus(429);
});
