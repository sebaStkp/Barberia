<?php

namespace App\Services;

class PhoneNumberNormalizer
{
    public static function normalize(string $phone): ?string
    {
        $phone = preg_replace('/[\s().-]+/u', '', trim($phone));

        if (! is_string($phone) || preg_match('/^\+?[0-9]+$/D', $phone) !== 1) {
            return null;
        }

        if (str_starts_with($phone, '+')) {
            $phone = substr($phone, 1);
        } elseif (str_starts_with($phone, '00')) {
            $phone = substr($phone, 2);
        } elseif (strlen($phone) === 8) {
            $phone = '591'.$phone;
        }

        return preg_match('/^[1-9][0-9]{7,14}$/D', $phone) === 1 ? $phone : null;
    }
}
