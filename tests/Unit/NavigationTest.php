<?php

it('maps request paths to the active menu page', function (string $path, ?string $expected) {
    expect(currentMenuPage($path, ''))->toBe($expected);
})->with([
    'home' => ['/', 'clip'],
    'clip result' => ['/set', 'clip'],
    'upload' => ['/file/', 'file'],
    'receive' => ['/receive', 'receive'],
    'receive result' => ['/get', 'receive'],
    'about' => ['/about/', 'about'],
    'admin' => ['/admin', 'admin'],
    'privacy has no menu entry' => ['/privacy', null],
    'query strings are ignored' => ['/receive?x=1', 'receive'],
]);

it('strips the app root before matching', function () {
    expect(currentMenuPage('/iclip/receive/', '/iclip'))->toBe('receive')
        ->and(currentMenuPage('/iclip', '/iclip'))->toBe('clip')
        ->and(currentMenuPage('/other/receive', '/iclip'))->toBeNull();
});
