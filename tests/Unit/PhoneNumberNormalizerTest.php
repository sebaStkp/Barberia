<?php

use App\Services\PhoneNumberNormalizer;

it('normalizes phone numbers into international digits only', function (string $phone, string $expected) {
    expect(PhoneNumberNormalizer::normalize($phone))->toBe($expected);
})->with([
    'Bolivian mobile number' => ['70000000', '59170000000'],
    'formatted international number' => ['+591 (7) 000-0001', '59170000001'],
    'international access prefix' => ['0059170000002', '59170000002'],
]);

it('rejects phone numbers outside the supported international format', function (string $phone) {
    expect(PhoneNumberNormalizer::normalize($phone))->toBeNull();
})->with([
    'too short' => ['123'],
    'letters' => ['7000abcd'],
    'multiple plus signs' => ['+591+70000000'],
    'too long' => ['1234567890123456'],
]);
