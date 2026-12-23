<?php

declare(strict_types=1);

namespace Capibr\Pis;

use Capibr\Core\Contracts\AbstractValidatableDocument;
use Capibr\Core\Contracts\ReasonCode;
use Capibr\Core\Contracts\ValidationResult;
use Capibr\Core\Support\Random;

/**
 * Validates Brazilian PIS/PASEP/NIT (Programa de Integração Social) numbers.
 *
 * PIS, PASEP, NIT and NIS share the same 11-digit number and the same Mod-11
 * check digit, so this class validates all of them.
 *
 * Use it as an object (`(new Pis($value))->validate()`, with allow and deny lists)
 * or through the static shortcuts, which mirror the TypeScript helpers:
 *
 * | PHP                         | TypeScript        |
 * | --------------------------- | ----------------- |
 * | `Pis::validateValue($v)`    | `validate(v)`     |
 * | `Pis::isValidValue($v)`     | `isValid(v)`      |
 * | `Pis::formatValue($v)`      | `format(v)`       |
 * | `Pis::stripValue($v)`       | `strip(v)`        |
 * | `Pis::generate($formatted)` | `generate(f)`     |
 *
 * @api
 */
final class Pis extends AbstractValidatableDocument
{
    /**
     * Weights of the 10 base digits, left to right.
     *
     * @var list<int>
     */
    private const WEIGHTS = [3, 2, 9, 8, 7, 6, 5, 4, 3, 2];

    /** Validates $value and returns the rich result (valid, reason, normalized, meta). */
    public static function validateValue(string $value): ValidationResult
    {
        return (new self($value))->validate();
    }

    /** True when $value is a valid PIS/PASEP/NIT, masked or not. */
    public static function isValidValue(string $value): bool
    {
        return (new self($value))->isValid();
    }

    /** Applies the mask 000.00000.00-0 (best-effort: a value that does not fit is returned stripped). */
    public static function formatValue(string $value): string
    {
        return (new self($value))->format();
    }

    /** Removes every character that is not a digit. */
    public static function stripValue(string $value): string
    {
        return (new self($value))->strip();
    }

    /**
     * Generates a valid PIS/PASEP.
     *
     * @param bool $formatted When true, returns the masked form (000.00000.00-0).
     * @return string A number that always passes {@see validate()}.
     */
    public static function generate(bool $formatted = false): string
    {
        // 10 random base digits, avoiding the all-same-digit sequence (reserved as invalid).
        do {
            $base = Random::randomDigits(10);
        } while (self::isRepeated($base));

        $value = $base . self::checkDigit($base);

        return $formatted ? (new self($value))->format() : $value;
    }

    protected function documentName(): string
    {
        return 'pis';
    }

    protected function doValidate(): ?ReasonCode
    {
        $digits = $this->sanitize($this->raw());

        // PIS must have exactly 11 digits.
        if (strlen($digits) !== 11) {
            return ReasonCode::WrongLength;
        }

        // Caixa Econômica Federal never issues an 11-same-digit sequence (000...000, 111...111).
        if (self::isRepeated($digits)) {
            return ReasonCode::KnownInvalid;
        }

        // The 11th digit is the check digit of the first 10.
        return $digits[10] === (string) self::checkDigit($digits) ? null : ReasonCode::BadCheckDigit;
    }

    /** Canonical PIS mask: 000.00000.00-0. */
    protected function mask(string $stripped): string
    {
        return preg_replace('/^(\d{3})(\d{5})(\d{2})(\d)$/', '$1.$2.$3-$4', $stripped) ?? $stripped;
    }

    /** True when every character of $digits is the same (000..., 111..., and so on). */
    private static function isRepeated(string $digits): bool
    {
        return count(array_unique(str_split($digits))) === 1;
    }

    /**
     * Mod-11 check digit over the 10 base digits (weights 3, 2, 9, 8, 7, 6, 5, 4, 3, 2).
     * 11 - remainder, except that 10 and 11 (remainder 1 or 0) give 0.
     */
    private static function checkDigit(string $base): int
    {
        $sum = 0;
        foreach (self::WEIGHTS as $i => $weight) {
            $sum += intval($base[$i]) * $weight;
        }
        $dv = 11 - ($sum % 11);

        return $dv === 10 || $dv === 11 ? 0 : $dv;
    }
}
