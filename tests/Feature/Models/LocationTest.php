<?php

use App\Models\Location;

it('links parent and child locations', function () {
    $building = Location::factory()->create(['name' => 'Gedung A']);
    $floor = Location::factory()->for($building->workspace)->create(['name' => 'Lantai 2', 'parent_id' => $building->id]);

    expect($floor->parent->is($building))->toBeTrue()
        ->and($building->children()->sole()->is($floor))->toBeTrue();
});

it('moves children to the top level when their parent is deleted', function () {
    $building = Location::factory()->create();
    $floor = Location::factory()->for($building->workspace)->create(['parent_id' => $building->id]);

    $building->delete();

    expect($floor->fresh()->parent_id)->toBeNull();
});
