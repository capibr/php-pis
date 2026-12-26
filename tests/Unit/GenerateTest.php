<?php

declare(strict_types=1);

use Capibr\Core\Support\Random;
use Capibr\Pis\Pis;

/**
 * Faz Random::randomInt() devolver os dígitos de $digits em ordem e depois voltar a
 * random_int(). Devolve um contador de quantos números foram sorteados.
 *
 * @return ArrayObject<int, int>
 */
function pisDraw(string $digits): ArrayObject
{
    $calls = new ArrayObject([0]);
    Random::useSource(function (int $min, int $max) use ($digits, $calls): int {
        $i = $calls[0];
        $calls[0] = $i + 1;

        return isset($digits[$i]) ? intval($digits[$i]) : random_int($min, $max);
    });

    return $calls;
}

afterEach(function () {
    Random::useSource(null);
});

describe('Pis::generate()', function () {
    it('generates valid numbers (500 samples)', function () {
        for ($i = 0; $i < 500; $i++) {
            $value = Pis::generate();
            expect($value)->toMatch('/^\d{11}$/')
                ->and(Pis::isValidValue($value))->toBeTrue();
        }
    });

    it('honors the formatted flag', function () {
        for ($i = 0; $i < 50; $i++) {
            $value = Pis::generate(true);
            expect($value)->toMatch('/^\d{3}\.\d{5}\.\d{2}-\d$/')
                ->and(Pis::isValidValue($value))->toBeTrue();
        }
    });

    it('builds the check digit from the random base', function () {
        pisDraw('3299506158');

        expect(Pis::generate())->toBe('32995061589');
    });

    it('turns a check digit of 10 or 11 into 0', function () {
        pisDraw('4000000000');
        expect(Pis::generate())->toBe('40000000000');

        pisDraw('7600000000');
        expect(Pis::generate())->toBe('76000000000');
    });

    it('formats the generated number when asked', function () {
        pisDraw('3299506158');

        expect(Pis::generate(true))->toBe('329.95061.58-9');
    });

    it('draws again when the base is one digit repeated ten times', function () {
        $calls = pisDraw('1111111111' . '3299506158');

        expect(Pis::generate())->toBe('32995061589')
            ->and($calls[0])->toBe(20);
    });

    it('keeps a base where only some digits repeat', function () {
        $calls = pisDraw('1111111112');

        $value = Pis::generate();
        expect(substr($value, 0, 10))->toBe('1111111112')
            ->and(Pis::isValidValue($value))->toBeTrue()
            ->and($calls[0])->toBe(10);
    });
});
