<?php

declare(strict_types=1);

it('throttles the feed endpoint', function () {
    foreach (range(1, 60) as $i) {
        $this->getJson('/api/v1/feed')->assertOk();
    }

    $this->getJson('/api/v1/feed')->assertStatus(429);
})->skip(! env('RUN_THROTTLE_TEST', false), 'Throttle test é lento; habilite com RUN_THROTTLE_TEST=1');
