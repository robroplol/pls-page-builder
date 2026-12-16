<?php

use App\Http\Responses\GenericPasswordResetLinkResponse;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

test('reset password link screen can be rendered', function () {
    $response = $this->get(route('password.request'));

    $response->assertOk();
});

test('reset password link can be requested', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post(route('password.request'), ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class);
});

test('reset password screen can be rendered', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post(route('password.request'), ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
        $response = $this->get(route('password.reset', $notification->token));

        $response->assertOk();

        return true;
    });
});

test('password can be reset with valid token', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post(route('password.request'), ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        $response = $this->post(route('password.update'), [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login', absolute: false));

        return true;
    });
});
test('reset link request gives the same message whether or not the email has an account', function () {
    Notification::fake();
    $user = User::factory()->create();

    $known = $this->from(route('password.request'))->post(route('password.email'), ['email' => $user->email]);
    $unknown = $this->from(route('password.request'))->post(route('password.email'), ['email' => 'nobody@example.com']);

    $known->assertSessionHasNoErrors()->assertSessionHas('status', GenericPasswordResetLinkResponse::MESSAGE);
    $unknown->assertSessionHasNoErrors()->assertSessionHas('status', GenericPasswordResetLinkResponse::MESSAGE);
});

test('only a hash of the reset token is stored', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        $stored = DB::table('password_reset_tokens')->where('email', $user->email)->value('token');

        expect($stored)->not->toBe($notification->token)
            ->and(Hash::check($notification->token, $stored))->toBeTrue();

        return true;
    });
});

test('reset token expires after 30 minutes', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        $this->travel(31)->minutes();

        $this->post(route('password.update'), [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertSessionHasErrors('email');

        expect(Hash::check('new-password', $user->fresh()->password))->toBeFalse();

        return true;
    });
});

test('reset token works only once', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        $reset = fn (string $password) => $this->post(route('password.update'), [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => $password,
            'password_confirmation' => $password,
        ]);

        $reset('first-password')->assertSessionHasNoErrors();
        $reset('second-password')->assertSessionHasErrors('email');

        expect(Hash::check('first-password', $user->fresh()->password))->toBeTrue();

        return true;
    });
});

test('reset email names the app and the 30 minute expiry', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        $mail = $notification->toMail($user);

        expect($mail->subject)->toBe('Reset your PLS Page Builder password')
            ->and(implode(' ', $mail->outroLines))->toContain('30 minutes');

        return true;
    });
});

test('password reset requests are rate limited', function () {
    Notification::fake();

    foreach (range(1, 5) as $i) {
        $this->post(route('password.email'), ['email' => "user{$i}@example.com"])->assertRedirect();
    }

    $this->post(route('password.email'), ['email' => 'user6@example.com'])->assertStatus(429);
});
