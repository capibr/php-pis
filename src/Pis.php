<?php

declare(strict_types=1);

namespace Capibr\Pis;

use Capibr\Core\Contracts\AbstractValidatableDocument;
use Capibr\Core\Contracts\ReasonCode;
use Capibr\Core\Contracts\ValidationResult;
use Capibr\Core\Support\Random;

/**
 * Valida números de PIS/PASEP/NIT (Programa de Integração Social).
 *
 * PIS, PASEP, NIT e NIS compartilham o mesmo número de 11 dígitos e o mesmo dígito
 * verificador de módulo 11, então esta classe valida todos eles.
 *
 * Use como objeto (`(new Pis($value))->validate()`, com listas de permissão e de bloqueio)
 * ou pelos atalhos estáticos, que espelham os auxiliares do TypeScript:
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
     * Pesos dos 10 dígitos de base, da esquerda para a direita.
     *
     * @var list<int>
     */
    private const WEIGHTS = [3, 2, 9, 8, 7, 6, 5, 4, 3, 2];

    /** Valida $value e devolve o resultado completo (valid, reason, normalized, meta). */
    public static function validateValue(string $value): ValidationResult
    {
        return (new self($value))->validate();
    }

    /** True quando $value é um PIS/PASEP/NIT válido, com ou sem máscara. */
    public static function isValidValue(string $value): bool
    {
        return (new self($value))->isValid();
    }

    /** Aplica a máscara 000.00000.00-0 (melhor esforço: um valor que não cabe nela volta limpo). */
    public static function formatValue(string $value): string
    {
        return (new self($value))->format();
    }

    /** Remove todo caractere que não é dígito. */
    public static function stripValue(string $value): string
    {
        return (new self($value))->strip();
    }

    /**
     * Gera um PIS/PASEP válido.
     *
     * @param bool $formatted Quando true, devolve a forma com máscara (000.00000.00-0).
     * @return string Um número que sempre passa em {@see validate()}.
     */
    public static function generate(bool $formatted = false): string
    {
        // 10 dígitos de base sorteados, evitando a sequência de dígitos todos iguais
        // (reservada como inválida).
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

        if (strlen($digits) !== 11) {
            return ReasonCode::WrongLength;
        }

        // A Caixa Econômica Federal nunca emite sequência de 11 dígitos iguais (000...000, 111...111).
        if (self::isRepeated($digits)) {
            return ReasonCode::KnownInvalid;
        }

        // O 11º dígito é o dígito verificador dos 10 primeiros.
        return $digits[10] === (string) self::checkDigit($digits) ? null : ReasonCode::BadCheckDigit;
    }

    /** Máscara canônica do PIS: 000.00000.00-0. */
    protected function mask(string $stripped): string
    {
        return preg_replace('/^(\d{3})(\d{5})(\d{2})(\d)$/', '$1.$2.$3-$4', $stripped) ?? $stripped;
    }

    /** True quando todos os caracteres de $digits são iguais (000..., 111... e assim por diante). */
    private static function isRepeated(string $digits): bool
    {
        return count(array_unique(str_split($digits))) === 1;
    }

    /**
     * Dígito verificador de módulo 11 sobre os 10 dígitos de base (pesos 3, 2, 9, 8, 7, 6, 5, 4, 3, 2).
     * 11 - resto, exceto que 10 e 11 (resto 1 ou 0) dão 0.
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
