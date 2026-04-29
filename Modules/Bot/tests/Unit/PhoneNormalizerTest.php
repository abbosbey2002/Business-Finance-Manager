<?php

declare(strict_types=1);

use Modules\Bot\Support\PhoneNormalizer;

test('normalises common Uzbek phone shapes', function (string $input, ?string $expected): void {
    expect(PhoneNormalizer::normalize($input))->toBe($expected);
})->with([
    ['+998 99 428 80 38', '+998994288038'],
    ['998994288038', '+998994288038'],
    ['00998994288038', '+998994288038'],
    ['+998 (99) 428-80-38', '+998994288038'],
    ['  +1234567890 ', '+1234567890'],
    ['', null],
    ['+998abc', null],
    ['12', null],
]);
