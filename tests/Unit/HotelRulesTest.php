<?php

use App\Models\Hotel;

test('default hotel rules only include check-in and check-out time', function () {
    $rules = Hotel::defaultHotelRules('02:00 PM', '11:00 AM');

    expect($rules)->toHaveCount(2);
    expect($rules[0]['title'])->toBe('Check-in');
    expect($rules[0]['description'])->toBe('From 02:00 PM.');
    expect($rules[1]['title'])->toBe('Check-out');
    expect($rules[1]['description'])->toBe('Until 11:00 AM.');

    $titles = array_column($rules, 'title');
    expect($titles)->not->toContain('Cancellation');
    expect($titles)->not->toContain('Pets');
    expect($titles)->not->toContain('Accepted Payment');
});

test('hotel model without saved rules only defaults to check-in and check-out time', function () {
    $hotel = new Hotel([
        'check_in_time' => '03:00 PM',
        'check_out_time' => '12:00 PM',
        'hotel_rules' => null,
    ]);

    expect($hotel->core_rules)->toHaveCount(2);
    expect($hotel->custom_rules)->toBeEmpty();
    expect($hotel->formatted_rules)->toHaveCount(2);

    expect($hotel->formatted_rules[0]['title'])->toBe('Check-in');
    expect($hotel->formatted_rules[0]['description'])->toBe('From 03:00 PM.');
    expect($hotel->formatted_rules[1]['title'])->toBe('Check-out');
    expect($hotel->formatted_rules[1]['description'])->toBe('Until 12:00 PM.');
});

test('hotel model includes custom rules when explicitly added', function () {
    $hotel = new Hotel([
        'check_in_time' => '01:00 PM',
        'check_out_time' => '10:00 AM',
        'hotel_rules' => [
            ['title' => 'Check-in', 'description' => 'From 01:00 PM.'],
            ['title' => 'Check-out', 'description' => 'Until 10:00 AM.'],
            ['title' => 'Pets', 'description' => 'Pets allowed with deposit.'],
        ],
    ]);

    expect($hotel->core_rules)->toHaveCount(2);
    expect($hotel->custom_rules)->toHaveCount(1);
    expect($hotel->custom_rules[0]['title'])->toBe('Pets');
    expect($hotel->formatted_rules)->toHaveCount(3);
});
