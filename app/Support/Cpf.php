<?php

namespace App\Support;

/** Brazilian CPF helpers. Stored as 11 digits; never logged in full (docs/08). */
final class Cpf
{
    public static function digits(?string $value): string
    {
        return preg_replace('/\D/', '', (string) $value) ?? '';
    }

    public static function isValid(?string $value): bool
    {
        $cpf = self::digits($value);

        if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
            return false;
        }

        foreach ([9, 10] as $length) {
            $sum = 0;
            for ($i = 0; $i < $length; $i++) {
                $sum += (int) $cpf[$i] * ($length + 1 - $i);
            }
            $check = ($sum * 10) % 11 % 10;
            if ($check !== (int) $cpf[$length]) {
                return false;
            }
        }

        return true;
    }

    /** 12345678909 → 123.456.789-09 */
    public static function format(?string $value): string
    {
        $cpf = self::digits($value);

        return strlen($cpf) === 11 ? vsprintf('%s.%s.%s-%s', [substr($cpf, 0, 3), substr($cpf, 3, 3), substr($cpf, 6, 3), substr($cpf, 9)]) : $cpf;
    }

    /** For logs and support screens: ***.456.789-** */
    public static function mask(?string $value): string
    {
        $cpf = self::digits($value);

        return strlen($cpf) === 11 ? '***.'.substr($cpf, 3, 3).'.'.substr($cpf, 6, 3).'-**' : '';
    }
}
