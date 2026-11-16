<?php

use App\Rules\AlgerianPhoneNumber;
use Illuminate\Support\Facades\Validator;

/*
 * App\Rules\AlgerianPhoneNumber: Algerian mobile numbers, national or international format
 * (the rule shared by the registration form, the profile page and the admin user form).
 */

it('accepts Algerian mobile numbers in their usual formats', function (string $number, string $normalized): void {
    expect(AlgerianPhoneNumber::isValid($number))->toBeTrue()
        ->and(AlgerianPhoneNumber::normalize($number))->toBe($normalized);
})->with([
    'mobile 06' => ['0661234567', '0661234567'],
    'mobile 05 with spaces' => ['0551 23 45 67', '0551234567'],
    'mobile 07 with dots' => ['07.71.23.45.67', '0771234567'],
    'international +213' => ['+213 661 23 45 67', '0661234567'],
    'international 00213' => ['00213661234567', '0661234567'],
    'international with a leading zero' => ['+2130661234567', '0661234567'],
    'Arabic-Indic digits' => ['٠٦٦١٢٣٤٥٦٧', '0661234567'],
]);

it('rejects numbers that are not Algerian mobile numbers', function (string $number): void {
    expect(AlgerianPhoneNumber::isValid($number))->toBeFalse();
})->with([
    'too short' => ['066123456'],
    'too long' => ['06612345678'],
    'unknown mobile prefix' => ['0861234567'],
    'Ghardaïa landline' => ['029 88 12 34'],
    'French number' => ['+33612345678'],
    'letters' => ['06612345ab'],
]);

it('stores empty values as null and other values in the national format', function (mixed $value, ?string $stored): void {
    expect(AlgerianPhoneNumber::normalizeOrNull($value))->toBe($stored);
})->with([
    'null' => [null, null],
    'blank' => ['   ', null],
    'international' => ['+213 551 23 45 67', '0551234567'],
]);

it('fails validation with the translated message', function (): void {
    app()->setLocale('en');

    $validator = Validator::make(['phone' => '12345'], ['phone' => [new AlgerianPhoneNumber]]);

    expect($validator->errors()->first('phone'))->toBe(__('account.register.validation.phone_format'));
});
