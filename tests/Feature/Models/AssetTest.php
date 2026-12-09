<?php

use App\Enums\AssetOwnerType;
use App\Http\Resources\AssetResource;
use App\Models\AiScan;
use App\Models\Asset;
use App\Models\Category;
use App\Models\Group;
use App\Models\Media;
use App\Models\Tag;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Model;

dataset('owners', [
    'personal' => [fn (Workspace $workspace): Model => User::factory()->create(), AssetOwnerType::Personal],
    'workspace' => [fn (Workspace $workspace): Model => $workspace, AssetOwnerType::Workspace],
    'group' => [fn (Workspace $workspace): Model => Group::factory()->for($workspace)->create(), AssetOwnerType::Group],
]);

it('stores the owner type alias and resolves the owner model', function (Closure $makeOwner, AssetOwnerType $expectedType) {
    $workspace = Workspace::factory()->create();
    $owner = $makeOwner($workspace);

    $asset = Asset::factory()->for($workspace)->ownedBy($owner)->create();

    $this->assertDatabaseHas('assets', [
        'id' => $asset->id,
        'owner_type' => $expectedType->value,
        'owner_id' => $owner->getKey(),
    ]);

    $reloadedAsset = Asset::query()->with('owner')->find($asset->id);
    expect($reloadedAsset->owner_type)->toBe($expectedType)
        ->and($reloadedAsset->owner)->toBeInstanceOf($expectedType->modelClass())
        ->and($reloadedAsset->owner->is($owner))->toBeTrue();
})->with('owners');

it('lists personal assets from the owning user', function () {
    $user = User::factory()->create();
    $personalAsset = Asset::factory()->ownedBy($user)->create();
    Asset::factory()->create();

    expect($user->ownedAssets()->pluck('id')->all())->toBe([$personalAsset->id]);
});

it('serializes the owner with the resource matching its type', function (Closure $makeOwner, AssetOwnerType $expectedType) {
    $workspace = Workspace::factory()->create();
    $owner = $makeOwner($workspace);
    $asset = Asset::factory()->for($workspace)->ownedBy($owner)->create();

    $payload = AssetResource::make($asset->load('owner'))->resolve();

    expect($payload['owner_type'])->toBe($expectedType)
        ->and($payload['owner']->resource->is($owner))->toBeTrue();
})->with('owners');

it('stores short aliases for media and tag morph types', function () {
    $asset = Asset::factory()->create();
    $scan = AiScan::factory()->create();
    $tag = Tag::factory()->for($asset->workspace)->create();

    Media::factory()->create(['mediable_type' => $asset->getMorphClass(), 'mediable_id' => $asset->id]);
    Media::factory()->create(['mediable_type' => $scan->getMorphClass(), 'mediable_id' => $scan->id]);
    $asset->tags()->attach($tag);

    $this->assertDatabaseHas('media', ['mediable_type' => 'asset', 'mediable_id' => $asset->id]);
    $this->assertDatabaseHas('media', ['mediable_type' => 'ai_scan', 'mediable_id' => $scan->id]);
    $this->assertDatabaseHas('taggables', ['taggable_type' => 'asset', 'taggable_id' => $asset->id, 'tag_id' => $tag->id]);

    expect($tag->assets()->sole()->is($asset))->toBeTrue()
        ->and($asset->media()->sole()->mediable->is($asset))->toBeTrue();
});

it('keeps the asset when its category is deleted', function () {
    $category = Category::factory()->create();
    $asset = Asset::factory()->for($category->workspace)->for($category)->create();

    $category->delete();

    expect($asset->fresh()->category_id)->toBeNull();
});

it('soft deletes assets', function () {
    $asset = Asset::factory()->create();

    $asset->delete();

    $this->assertSoftDeleted($asset);
    expect(Asset::query()->count())->toBe(0)
        ->and(Asset::withTrashed()->count())->toBe(1);
});
