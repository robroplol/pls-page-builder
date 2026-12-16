<?php

use App\Enums\Role;
use App\Models\Page;
use App\Models\User;
use App\Notifications\UserInvitation;
use Illuminate\Support\Facades\Notification;

test('existing and new users default to editor', function () {
    expect(User::factory()->create()->fresh()->role)->toBe(Role::Editor);
});

test('editors cannot reach user management', function () {
    $editor = User::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($editor);
    $this->get(route('admin.users.index'))->assertForbidden();
    $this->get(route('admin.users.create'))->assertForbidden();
    $this->post(route('admin.users.store'), ['name' => 'X', 'email' => 'x@example.com', 'role' => 'admin'])->assertForbidden();
    $this->patch(route('admin.users.update', $other), ['role' => 'admin'])->assertForbidden();
    $this->delete(route('admin.users.destroy', $other))->assertForbidden();

    expect($other->fresh())->not->toBeNull()->and($other->fresh()->role)->toBe(Role::Editor);
});

test('guests are sent to log in', function () {
    $this->get(route('admin.users.index'))->assertRedirect(route('login'));
});

test('only admins see the Users link in the sidebar', function () {
    $this->actingAs(User::factory()->create())->get(route('home'))->assertDontSee(route('admin.users.index'));
    $this->actingAs(User::factory()->admin()->create())->get(route('home'))->assertSee(route('admin.users.index'));
});

test('admins can list users', function () {
    $admin = User::factory()->admin()->create();
    $editor = User::factory()->create(['name' => 'Ed Itor']);

    $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->assertSee('Ed Itor')->assertSee($editor->email);
});

test('invite form can be prefilled from an access request link', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.users.create', ['name' => 'Pat Doe', 'email' => 'pat@example.org']))
        ->assertOk()->assertSee('Pat Doe')->assertSee('pat@example.org');
});

test('admins can invite a user with a role', function () {
    Notification::fake();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'New Person',
        'email' => 'new@example.org',
        'role' => 'admin',
    ])->assertRedirect(route('admin.users.index'))->assertSessionHas('success');

    $user = User::where('email', 'new@example.org')->firstOrFail();
    expect($user->role)->toBe(Role::Admin)
        ->and($user->hasPendingInvite())->toBeTrue();

    Notification::assertSentTo($user, UserInvitation::class, function ($n) use ($admin, $user) {
        $mail = $n->toMail($user);

        return $n->invitedBy->is($admin)
            && str_contains($mail->actionUrl, '/invitation/')
            && str_contains(implode(' ', $mail->outroLines), '7 days');
    });
});

test('invites need a unique email and a valid role', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'Dupe', 'email' => $admin->email, 'role' => 'superuser',
    ])->assertSessionHasErrors(['email', 'role']);
});

test('admins can change roles', function () {
    $admin = User::factory()->admin()->create();
    $editor = User::factory()->create();

    $this->actingAs($admin)->patch(route('admin.users.update', $editor), ['role' => 'admin'])->assertSessionHas('success');
    expect($editor->fresh()->role)->toBe(Role::Admin);

    $this->patch(route('admin.users.update', $editor), ['role' => 'editor']);
    expect($editor->fresh()->role)->toBe(Role::Editor);
});

test('the last admin cannot be demoted', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->patch(route('admin.users.update', $admin), ['role' => 'editor'])->assertSessionHas('error');
    expect($admin->fresh()->role)->toBe(Role::Admin);
});

test('an admin can step down when another admin exists', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->admin()->create();

    $this->actingAs($admin)->patch(route('admin.users.update', $admin), ['role' => 'editor'])->assertSessionHas('success');
    expect($admin->fresh()->role)->toBe(Role::Editor);
});

test('admins can delete users and keep their pages', function () {
    $admin = User::factory()->admin()->create();
    $editor = User::factory()->create();
    $page = Page::create(['title' => 'T', 'slug' => 't', 'blocks' => [], 'user_id' => $editor->id]);

    $this->actingAs($admin)->delete(route('admin.users.destroy', $editor))->assertSessionHas('success');

    expect(User::find($editor->id))->toBeNull()
        ->and($page->fresh()->user_id)->toBe($admin->id);
});

test('admins cannot delete themselves from user management', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->admin()->create();

    $this->actingAs($admin)->delete(route('admin.users.destroy', $admin))->assertSessionHas('error');
    expect($admin->fresh())->not->toBeNull();
});

test('the only admin cannot delete their account from settings', function () {
    $admin = User::factory()->admin()->create();

    Livewire\Livewire::actingAs($admin)
        ->test('pages::settings.delete-user-form')
        ->set('password', 'password')
        ->call('deleteUser')
        ->assertHasErrors(['password']);

    expect($admin->fresh())->not->toBeNull();
});

test('admins can resend a pending invite', function () {
    Notification::fake();
    $admin = User::factory()->admin()->create();
    $invited = User::factory()->create(['invited_at' => now()->subDays(8)]);

    $this->actingAs($admin)->post(route('admin.users.invite', $invited))->assertSessionHas('success');

    Notification::assertSentTo($invited, UserInvitation::class);
    expect($invited->fresh()->invited_at->isToday())->toBeTrue();
});

test('resending is refused once the invite is accepted', function () {
    Notification::fake();
    $admin = User::factory()->admin()->create();
    $active = User::factory()->create();

    $this->actingAs($admin)->post(route('admin.users.invite', $active))->assertSessionHas('error');
    Notification::assertNothingSent();
});

test('the user:role command sets roles and protects the last admin', function () {
    $user = User::factory()->create(['email' => 'first@example.org']);

    $this->artisan('user:role', ['email' => 'first@example.org', 'role' => 'admin'])->assertSuccessful();
    expect($user->fresh()->role)->toBe(Role::Admin);

    $this->artisan('user:role', ['email' => 'first@example.org', 'role' => 'editor'])->assertFailed();
    $this->artisan('user:role', ['email' => 'nobody@example.org', 'role' => 'admin'])->assertFailed();
    $this->artisan('user:role', ['email' => 'first@example.org', 'role' => 'owner'])->assertFailed();
});
