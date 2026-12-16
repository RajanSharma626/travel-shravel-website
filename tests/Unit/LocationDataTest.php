<?php

use App\Models\MasterDataItem;

it('parses multi-select location arrays, json strings, and comma-separated strings uniquely', function () {
    expect(MasterDataItem::parseLocations(['Dal Lake', ' Gulmarg ', 'dal lake', '', 'Pahalgam']))
        ->toBe(['Dal Lake', 'Gulmarg', 'Pahalgam']);

    expect(MasterDataItem::parseLocations('Dal Lake, Gulmarg, dal lake, Pahalgam'))
        ->toBe(['Dal Lake', 'Gulmarg', 'Pahalgam']);

    expect(MasterDataItem::parseLocations('["Srinagar","Gulmarg","srinagar"]'))
        ->toBe(['Srinagar', 'Gulmarg']);

    expect(MasterDataItem::parseLocations('   '))
        ->toBe([]);

    expect(MasterDataItem::parseLocations(null))
        ->toBe([]);
});
