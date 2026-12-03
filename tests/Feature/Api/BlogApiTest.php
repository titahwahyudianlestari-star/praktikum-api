<?php

use App\Models\Blog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;

uses(RefreshDatabase::class);

it('requires authentication to access the blog API', function (): void {
    $this->getJson('/api/blogs')->assertUnauthorized();
});

it('lists blogs for a user with read scope', function (): void {
    $owner = User::factory()->create();
    $blog = $owner->blogs()->create([
        'title' => 'Catatan pertama',
        'content' => 'Isi catatan',
    ]);

    Passport::actingAs($owner, ['blogs:read']);

    $this->getJson('/api/blogs')
        ->assertOk()
        ->assertJsonPath('data.0.id', $blog->id)
        ->assertJsonPath('data.0.user.id', $owner->id);
});

it('creates a blog for the authenticated user', function (): void {
    $user = User::factory()->create();

    Passport::actingAs($user, ['blogs:create']);

    $this->postJson('/api/blogs', [
        'title' => 'Blog baru',
        'content' => 'Isi blog baru',
    ])
        ->assertCreated()
        ->assertJsonPath('data.title', 'Blog baru')
        ->assertJsonPath('data.user_id', $user->id);

    $this->assertDatabaseHas('blogs', [
        'title' => 'Blog baru',
        'user_id' => $user->id,
    ]);
});

it('rejects blog creation when the title is missing', function (): void {
    Passport::actingAs(User::factory()->create(), ['blogs:create']);

    $this->postJson('/api/blogs', [
        'content' => 'Isi tanpa judul',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['title']);
});

it('shows a blog to a user with read scope', function (): void {
    $owner = User::factory()->create();
    $blog = $owner->blogs()->create([
        'title' => 'Detail blog',
        'content' => 'Isi detail',
    ]);

    Passport::actingAs(User::factory()->create(), ['blogs:read']);

    $this->getJson('/api/blog/'.$blog->id)
        ->assertOk()
        ->assertJsonPath('data.title', 'Detail blog');
});

it('allows a user to update their own blog', function (): void {
    $owner = User::factory()->create();
    $blog = $owner->blogs()->create([
        'title' => 'Judul lama',
        'content' => 'Isi lama',
    ]);

    Passport::actingAs($owner, ['blogs:update:own']);

    $this->putJson('/api/blog/'.$blog->id, [
        'title' => 'Judul baru',
        'content' => 'Isi baru',
    ])
        ->assertOk()
        ->assertJsonPath('data.title', 'Judul baru');

    $this->assertDatabaseHas('blogs', [
        'id' => $blog->id,
        'user_id' => $owner->id,
        'title' => 'Judul baru',
    ]);
});

it('prevents a user from updating another user blog', function (): void {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $blog = $owner->blogs()->create(['title' => 'Blog milik orang lain']);

    Passport::actingAs($otherUser, ['blogs:update:own']);

    $this->putJson('/api/blog/'.$blog->id, [
        'title' => 'Percobaan mengubah',
        'content' => 'Tidak boleh',
    ])->assertForbidden();
});

it('allows an admin to update another user blog', function (): void {
    $owner = User::factory()->create();
    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();

    $blog = $owner->blogs()->create(['title' => 'Blog milik user']);

    Passport::actingAs($admin, ['blogs:update']);

    $this->putJson('/api/blog/'.$blog->id, [
        'title' => 'Diubah oleh admin',
        'content' => 'Perubahan admin',
    ])
        ->assertOk()
        ->assertJsonPath('data.title', 'Diubah oleh admin');
});

it('allows a user to delete their own blog', function (): void {
    $owner = User::factory()->create();
    $blog = $owner->blogs()->create(['title' => 'Blog yang dihapus']);

    Passport::actingAs($owner, ['blogs:delete:own']);

    $this->deleteJson('/api/blog/'.$blog->id)->assertOk();

    $this->assertDatabaseMissing('blogs', ['id' => $blog->id]);
});

it('prevents a user from deleting another user blog', function (): void {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $blog = $owner->blogs()->create(['title' => 'Blog milik orang lain']);

    Passport::actingAs($otherUser, ['blogs:delete:own']);

    $this->deleteJson('/api/blog/'.$blog->id)->assertForbidden();

    $this->assertDatabaseHas('blogs', ['id' => $blog->id]);
});

it('rejects a request when the token does not have the required scope', function (): void {
    Passport::actingAs(User::factory()->create(), ['blogs:read']);

    $this->postJson('/api/blogs', [
        'title' => 'Tidak diizinkan',
        'content' => 'Token tidak memiliki blogs:create',
    ])->assertForbidden();
});
