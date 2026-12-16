<?php

use App\Models\User;
use App\Notifications\UserInvitation;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

function invite(): array
{
    Notification::fake();
    $user = User::factory()->unverified()->create();
    $user->sendInvitation();
    $token = null;
    Notification::assertSentTo($user, UserInvitation::class, function ($n) use (&$token) {
        $token = $n->token;

        return true;
    });

    return [$user, $token];
}

function accept(string $email, string $token, string $password = 'new-password')
{
    return test()->post(route('invitation.store'), [
        'token' => $token,
        'email' => $email,
        'password' => $password,
        'password_confirmation' => $password,
    ]);
}

test('the invite page shows the password form for a valid link', function () {
    [$user, $token] = invite();

    $this->get(route('invitation.show', ['token' => $token, 'email' => $user->email]))
        ->assertOk()->assertSee('Set your password');
});

test('the invite page says when a link is not valid', function () {
    [$user] = invite();

    $this->get(route('invitation.show', ['token' => 'wrong', 'email' => $user->email]))
        ->assertOk()->assertSee('This invite link has expired');
});

test('accepting sets the password, activates and logs the user in', function () {
    [$user, $token] = invite();

    accept($user->email, $token)->assertRedirect(route('home'));

    $user->refresh();
    expect(Hash::check('new-password', $user->password))->toBeTrue()
        ->and($user->hasPendingInvite())->toBeFalse()
        ->and($user->email_verified_at)->not->toBeNull();
    $this->assertAuthenticatedAs($user);
});

test('an invite link works only once', function () {
    [$user, $token] = invite();

    accept($user->email, $token, 'first-password');
    auth()->logout();
    accept($user->email, $token, 'second-password')->assertSessionHasErrors('email');

    expect(Hash::check('first-password', $user->fresh()->password))->toBeTrue();
});

test('invite links expire after 7 days', function () {
    [$user, $token] = invite();

    $this->travel(7)->days();
    $this->travel(1)->minutes();

    accept($user->email, $token)->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('invite links still work on day 6', function () {
    [$user, $token] = invite();

    $this->travel(6)->days();

    accept($user->email, $token)->assertRedirect(route('home'));
});

test('a password reset token cannot be used as an invite', function () {
    [$user] = invite();
    $resetToken = Password::broker()->createToken($user);

    accept($user->email, $resetToken)->assertSessionHasErrors('email');
});

test('an active user cannot use the invite route', function () {
    $user = User::factory()->create();
    $token = Password::broker('invites')->createToken($user);

    accept($user->email, $token)->assertSessionHasErrors('email');
});

test('resetting a password through forgot-password also completes a pending invite', function () {
    [$user] = invite();
    $token = Password::broker()->createToken($user);

    $this->post(route('password.update'), [
        'token' => $token, 'email' => $user->email, 'password' => 'reset-pass', 'password_confirmation' => 'reset-pass',
    ])->assertSessionHasNoErrors();

    expect($user->fresh()->hasPendingInvite())->toBeFalse();
});
