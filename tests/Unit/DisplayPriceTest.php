<?php

use App\Models\Activity;
use App\Models\Hotel;
use App\Models\Tour;

it('resolves display_price from the first upcoming available adult price across tour, hotel, and activity', function () {
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    $tomorrow = date('Y-m-d', strtotime('+1 day'));
    $dayTwo = date('Y-m-d', strtotime('+2 days'));
    $dayFive = date('Y-m-d', strtotime('+5 days'));

    $tour = new Tour([
        'price' => 999,
        'availability' => [
            $dayFive => ['is_available' => true, 'adult_price' => 18500],
            $yesterday => ['is_available' => true, 'adult_price' => 11000],
            $tomorrow => ['is_available' => false, 'adult_price' => 9000],
            $dayTwo => ['is_available' => true, 'adult_price' => 14250],
        ],
    ]);

    expect($tour->display_price)->toBe(14250.0);

    $hotel = new Hotel([
        'price' => 2500,
        'availability' => [
            $dayTwo => ['is_available' => true, 'adult_price' => 6400],
            $dayFive => ['is_available' => true, 'adult_price' => 7200],
        ],
    ]);

    expect($hotel->display_price)->toBe(6400.0);

    $activity = new Activity([
        'price' => 1200,
        'availability' => [],
    ]);

    expect($activity->display_price)->toBe(1200.0);
});

it('falls back to earliest available adult price or stored price when no upcoming positive adult price exists', function () {
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    $tomorrow = date('Y-m-d', strtotime('+1 day'));

    $pastOnly = new Tour([
        'price' => 5000,
        'availability' => [
            $yesterday => ['is_available' => true, 'adult_price' => 7800],
            $tomorrow => ['is_available' => true, 'adult_price' => 0],
        ],
    ]);

    expect($pastOnly->display_price)->toBe(7800.0);
});

it('prefers positive discount_adult_price over adult_price when resolving display_price', function () {
    $tomorrow = date('Y-m-d', strtotime('+1 day'));
    $dayThree = date('Y-m-d', strtotime('+3 days'));

    $tour = new Tour([
        'price' => 5000,
        'availability' => [
            $tomorrow => ['is_available' => true, 'adult_price' => 20000, 'discount_adult_price' => 15500],
            $dayThree => ['is_available' => true, 'adult_price' => 18000, 'discount_adult_price' => 0],
        ],
    ]);

    expect($tour->display_price)->toBe(15500.0);

    $fallbackToAdult = new Tour([
        'price' => 5000,
        'availability' => [
            $dayThree => ['is_available' => true, 'adult_price' => 18000, 'discount_adult_price' => null],
        ],
    ]);

    expect($fallbackToAdult->display_price)->toBe(18000.0);
});
