<?php

it('counts only the first view after creating a clip as new', function () {
    $session = ['new-clip' => 'x7Kq2'];

    expect(isFirstViewOfNewClip($session, 'x7Kq2'))->toBeTrue()
        ->and($session)->not()->toHaveKey('new-clip')
        ->and(isFirstViewOfNewClip($session, 'x7Kq2'))->toBeFalse();
});

it('does not count a different clip as new, and forgets the flag anyway', function () {
    $session = ['new-clip' => 'x7Kq2'];

    expect(isFirstViewOfNewClip($session, 'AB123'))->toBeFalse()
        ->and($session)->not()->toHaveKey('new-clip');
});
