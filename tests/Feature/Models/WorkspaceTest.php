<?php

use App\Enums\MemberRole;
use App\Http\Resources\WorkspaceResource;
use App\Models\Asset;
use App\Models\Group;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\UniqueConstraintViolationException;

it('exposes the member role from the pivot on both sides', function () {
    $workspace = Workspace::factory()->create();
    $user = User::factory()->create();

    $workspace->members()->attach($user, ['role' => MemberRole::Editor]);

    $member = $workspace->members()->sole();
    $joinedWorkspace = $user->workspaces()->sole();

    expect($member->membership->role)->toBe(MemberRole::Editor)
        ->and($member->membership->joined_at)->not->toBeNull()
        ->and($joinedWorkspace->membership->role)->toBe(MemberRole::Editor);
});

it('rejects adding the same user to a workspace twice', function () {
    $workspace = Workspace::factory()->create();
    $user = User::factory()->create();
    $workspace->members()->attach($user, ['role' => MemberRole::Viewer]);

    $workspace->members()->attach($user, ['role' => MemberRole::Admin]);
})->throws(UniqueConstraintViolationException::class);

it('includes the membership of each member in the resource', function () {
    $workspace = Workspace::factory()->create();
    $workspace->members()->attach(User::factory()->create(), ['role' => MemberRole::Owner]);

    $payload = WorkspaceResource::make($workspace->load('members'))->response()->getData(true);

    expect($payload['data']['members'][0]['workspace_membership']['role'])->toBe('owner');
});

it('removes its groups, memberships and assets when deleted', function () {
    $workspace = Workspace::factory()->create();
    $workspace->members()->attach(User::factory()->create(), ['role' => MemberRole::Owner]);
    Group::factory()->for($workspace)->create();
    Asset::factory()->for($workspace)->create();

    $workspace->delete();

    $this->assertDatabaseCount('workspace_members', 0);
    $this->assertDatabaseCount('groups', 0);
    $this->assertDatabaseCount('assets', 0);
});
