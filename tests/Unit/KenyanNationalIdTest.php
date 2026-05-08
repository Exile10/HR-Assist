<?php

use App\Support\KenyanNationalId;

it('accepts 7- and 8-digit ids', function () {
    expect(KenyanNationalId::isValidFormat('1234567'))->toBeTrue()
        ->and(KenyanNationalId::isValidFormat('12345678'))->toBeTrue();
});

it('rejects too short, too long, and non-numeric', function () {
    expect(KenyanNationalId::isValidFormat('123456'))->toBeFalse()
        ->and(KenyanNationalId::isValidFormat('123456789'))->toBeFalse()
        ->and(KenyanNationalId::isValidFormat('1234abcd'))->toBeFalse();
});

it('normalizes whitespace and dashes', function () {
    expect(KenyanNationalId::normalize(' 12-345-678 '))->toBe('12345678');
});

it('compares ids after normalization', function () {
    expect(KenyanNationalId::equals('12345678', ' 12 34 56 78'))->toBeTrue()
        ->and(KenyanNationalId::equals('12345678', '12345679'))->toBeFalse();
});
