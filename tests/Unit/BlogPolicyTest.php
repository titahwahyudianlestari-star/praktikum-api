<?php

use App\Models\Blog;
use App\Models\User;
use App\Policies\BlogPolicy;
use Laravel\Passport\AccessToken;

it('allows a user to update their own blog with the own-update scope', function (): void {
    $user = new User();
    $user->forceFill(['id' => 10, 'role' => 'user']);
    $user->withAccessToken(new AccessToken([
        'oauth_scopes' => ['blogs:update:own'],
    ]));

    $blog = new Blog();
    $blog->forceFill(['user_id' => 10]);

    expect((new BlogPolicy())->update($user, $blog))->toBeTrue();
});

it('does not allow a user to update a blog owned by someone else', function (): void {
    $user = new User();
    $user->forceFill(['id' => 10, 'role' => 'user']);
    $user->withAccessToken(new AccessToken([
        'oauth_scopes' => ['blogs:update:own'],
    ]));

    $blog = new Blog();
    $blog->forceFill(['user_id' => 20]);

    expect((new BlogPolicy())->update($user, $blog))->toBeFalse();
});

it('allows an admin with the update scope to update any blog', function (): void {
    $admin = new User();
    $admin->forceFill(['id' => 1, 'role' => 'admin']);
    $admin->withAccessToken(new AccessToken([
        'oauth_scopes' => ['blogs:update'],
    ]));

    $blog = new Blog();
    $blog->forceFill(['user_id' => 20]);

    expect((new BlogPolicy())->update($admin, $blog))->toBeTrue();
});

it('allows a user to delete their own blog with the own-delete scope', function (): void {
    $user = new User();
    $user->forceFill(['id' => 10, 'role' => 'user']);
    $user->withAccessToken(new AccessToken([
        'oauth_scopes' => ['blogs:delete:own'],
    ]));

    $blog = new Blog();
    $blog->forceFill(['user_id' => 10]);

    expect((new BlogPolicy())->delete($user, $blog))->toBeTrue();
});

it('does not allow a user to delete a blog owned by someone else', function (): void {
    $user = new User();
    $user->forceFill(['id' => 10, 'role' => 'user']);
    $user->withAccessToken(new AccessToken([
        'oauth_scopes' => ['blogs:delete:own'],
    ]));

    $blog = new Blog();
    $blog->forceFill(['user_id' => 20]);

    expect((new BlogPolicy())->delete($user, $blog))->toBeFalse();
});

it('does not grant an ordinary user global update access from a broad token scope', function (): void {
    $user = new User();
    $user->forceFill(['id' => 10, 'role' => 'user']);
    $user->withAccessToken(new AccessToken([
        'oauth_scopes' => ['blogs:update'],
    ]));

    $blog = new Blog();
    $blog->forceFill(['user_id' => 20]);

    expect((new BlogPolicy())->update($user, $blog))->toBeFalse();
});

it('allows an admin to delete a blog owned by another user', function (): void {
    $admin = new User();
    $admin->forceFill(['id' => 1, 'role' => 'admin']);
    $admin->withAccessToken(new AccessToken([
        'oauth_scopes' => ['blogs:delete'],
    ]));

    $blog = new Blog();
    $blog->forceFill(['user_id' => 20]);

    expect((new BlogPolicy())->delete($admin, $blog))->toBeTrue();
});
