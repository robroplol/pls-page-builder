<?php

use App\Models\Page;
use App\Models\User;

$payload = ['title' => 'Changed title', 'blocks' => [['type' => 'text']]];

test('editors can open, load, update and delete their own pages', function () use ($payload) {
    $editor = User::factory()->create();
    $page = Page::factory()->for($editor)->create();

    $this->actingAs($editor)->get(route('pages.edit', $page))->assertOk();
    $this->getJson("/api/pages/{$page->id}")->assertOk();
    $this->putJson("/api/pages/{$page->id}", $payload)->assertOk();
    expect($page->fresh()->title)->toBe('Changed title');

    $this->delete(route('pages.destroy', $page))->assertRedirect(route('home'));
    expect(Page::withTrashed()->find($page->id))->toBeNull();
});

test('editors cannot open, load, update or delete someone else\'s page', function () use ($payload) {
    $page = Page::factory()->create(['title' => 'Original']);
    $editor = User::factory()->create();

    $this->actingAs($editor)->get(route('pages.edit', $page))->assertForbidden();
    $this->getJson("/api/pages/{$page->id}")->assertForbidden();
    $this->putJson("/api/pages/{$page->id}", $payload)->assertForbidden();
    $this->delete(route('pages.destroy', $page))->assertForbidden();

    expect($page->fresh()->title)->toBe('Original');
});

test('editors cannot touch pages that have no owner', function () {
    $page = Page::factory()->create(['user_id' => null]);

    $this->actingAs(User::factory()->create())
        ->get(route('pages.edit', $page))
        ->assertForbidden();
});

test('admins can open, load, update and delete any page', function () use ($payload) {
    $admin = User::factory()->admin()->create();
    $page = Page::factory()->create();
    $orphan = Page::factory()->create(['user_id' => null]);

    $this->actingAs($admin)->get(route('pages.edit', $page))->assertOk();
    $this->get(route('pages.edit', $orphan))->assertOk();
    $this->getJson("/api/pages/{$page->id}")->assertOk();
    $this->putJson("/api/pages/{$page->id}", $payload)->assertOk();
    $this->delete(route('pages.destroy', $page))->assertRedirect(route('home'));

    expect(Page::withTrashed()->find($page->id))->toBeNull();
});

test('guests are sent to the login page', function () {
    $page = Page::factory()->create();

    $this->get(route('pages.edit', $page))->assertRedirect(route('login'));
});

test('editors see only their own pages in the list, with no owner column', function () {
    $editor = User::factory()->create();
    Page::factory()->for($editor)->create(['title' => 'Mine']);
    Page::factory()->create(['title' => 'Someone else\'s']);

    $this->actingAs($editor)->get(route('home'))
        ->assertOk()
        ->assertSee('Mine')
        ->assertDontSee('Someone else&#039;s', false)
        ->assertDontSee('Owner');
});

test('admins see only their own pages on My Pages', function () {
    $admin = User::factory()->admin()->create();
    Page::factory()->for($admin)->create(['title' => 'Admin page']);
    Page::factory()->create(['title' => 'Editor page']);

    $this->actingAs($admin)->get(route('home'))
        ->assertOk()
        ->assertSee(['My Pages', 'Admin page'])
        ->assertDontSee('Editor page')
        ->assertDontSee('Owner');
});

test('admins see every page on All Pages with its owner', function () {
    $admin = User::factory()->admin()->create();
    Page::factory()->for($admin)->create(['title' => 'Admin page']);
    Page::factory()->for(User::factory()->create(['name' => 'Ed Itor']))->create(['title' => 'Editor page']);
    Page::factory()->create(['title' => 'Orphan page', 'user_id' => null]);

    $this->actingAs($admin)->get(route('pages.all'))
        ->assertOk()
        ->assertSee('Owner')
        ->assertSee(['Admin page', 'Editor page', 'Orphan page'])
        ->assertSee(['You', 'Ed Itor', 'No owner']);
});

test('editors cannot open All Pages or see its link', function () {
    $editor = User::factory()->create();

    $this->actingAs($editor)->get(route('pages.all'))->assertForbidden();
    $this->get(route('home'))->assertDontSee(route('pages.all'));
});

test('deleting from All Pages returns to All Pages', function () {
    $admin = User::factory()->admin()->create();
    $page = Page::factory()->create();

    $this->actingAs($admin)
        ->from(route('pages.all'))
        ->delete(route('pages.destroy', $page))
        ->assertRedirect(route('pages.all'));
});

test('the editor links back to the list the page belongs in', function () {
    $admin = User::factory()->admin()->create();
    $own = Page::factory()->for($admin)->create();
    $other = Page::factory()->create();

    $this->actingAs($admin)->get(route('pages.edit', $own))->assertSee('Back to My Pages');
    $this->get(route('pages.edit', $other))->assertSee('Back to All Pages');
});
