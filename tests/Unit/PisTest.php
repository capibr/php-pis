<?php

declare(strict_types=1);

use Capibr\Core\Contracts\ReasonCode;
use Capibr\Core\Exceptions\ValidationException;
use Capibr\Pis\Pis;

describe(Pis::class, function () {

    it('validates PIS (masked and unmasked) as valid', function () {
        expect((new Pis('32995061589'))->isValid())->toBeTrue();
        expect((new Pis('329.9506.158-9'))->isValid())->toBeTrue();
        expect((new Pis('19121693121'))->isValid())->toBeTrue();
        expect((new Pis('191.2169.312-1'))->isValid())->toBeTrue();
        expect((new Pis('329.95061.58-9'))->isValid())->toBeTrue();
    });

    it('hits the dv==10 and dv==11 edge cases (dv coerced to 0)', function () {
        expect((new Pis('40000000000'))->isValid())->toBeTrue(); // remainder 1, 11 - 1 = 10
        expect((new Pis('76000000000'))->isValid())->toBeTrue(); // remainder 0, 11 - 0 = 11
    });

    it('keeps 11 - remainder when it is a single digit', function () {
        expect((new Pis('00000000019'))->isValid())->toBeTrue(); // remainder 2, dv 9
        expect((new Pis('00000000108'))->isValid())->toBeTrue(); // remainder 3, dv 8
        expect((new Pis('12032531242'))->isValid())->toBeTrue(); // remainder 9, dv 2
    });

    it('rejects PIS with wrong DV or length or repeated digits', function () {
        expect((new Pis('32995061580'))->isValid())->toBeFalse();
        expect((new Pis('19121693120'))->isValid())->toBeFalse();
        expect((new Pis('3299506158'))->isValid())->toBeFalse();
        expect((new Pis('329950615890'))->isValid())->toBeFalse();
        expect((new Pis('00000000000'))->isValid())->toBeFalse();
        expect((new Pis('11111111111'))->isValid())->toBeFalse();
    });

    it('reports the reason of each rejection', function () {
        expect((new Pis('32995061580'))->validate()->reason)->toBe(ReasonCode::BadCheckDigit);
        expect((new Pis('40000000001'))->validate()->reason)->toBe(ReasonCode::BadCheckDigit);
        expect((new Pis('76000000001'))->validate()->reason)->toBe(ReasonCode::BadCheckDigit);
        expect((new Pis('3299506158'))->validate()->reason)->toBe(ReasonCode::WrongLength);
        expect((new Pis('329950615890'))->validate()->reason)->toBe(ReasonCode::WrongLength);
        expect((new Pis(''))->validate()->reason)->toBe(ReasonCode::WrongLength);
        expect((new Pis('   '))->validate()->reason)->toBe(ReasonCode::WrongLength);
    });

    it('rejects every all-same-digit sequence with known_invalid', function () {
        for ($d = 0; $d <= 9; $d++) {
            expect((new Pis(str_repeat((string) $d, 11)))->validate()->reason)->toBe(ReasonCode::KnownInvalid);
        }
    });

    it('accepts a number where only some digits repeat', function () {
        // 1111111111 + dv: remainder of 1 * (3+2+9+8+7+6+5+4+3+2) = 49 is 5, dv 6.
        expect((new Pis('11111111116'))->isValid())->toBeTrue();
    });

    it('ignores non-digits before validating', function () {
        expect((new Pis('329.9506.158-9'))->isValid())->toBeTrue();
        expect((new Pis("  329 9506..158-9 \n\t"))->isValid())->toBeTrue();
        expect((new Pis('32995061589'))->isValid())->toBeTrue();
    });

    it('supports allowList and denyList with validateOrFail', function () {
        expect((new Pis('12345678901'))->allowList(['12345678901'])->validateOrFail())->toBeNull();

        $bl = (new Pis('19121693121'))->denyList(['19121693121']);
        expect($bl->isValid())->toBeFalse();
        expect(fn () => $bl->validateOrFail())->toThrow(ValidationException::class, 'pis: denied');
    });

    it('allowList()/denyList() match regardless of formatting (both sides sanitized)', function () {
        expect((new Pis('329.95061.58-0'))->allowList(['32995061580'])->isValid())->toBeTrue();
        expect((new Pis('32995061589'))->denyList(['329.95061.58-9'])->validate()->reason)->toBe(ReasonCode::Denied);
    });

    it('validates diverse PIS numbers to kill weight mutations', function () {
        foreach (['10000000008', '10008765437', '10017530862', '10026296290'] as $pis) {
            expect((new Pis($pis))->isValid())->toBeTrue();
        }
    });

    it('returns a rich result with no metadata', function () {
        $result = (new Pis('329.95061.58-9'))->validate();

        expect($result->valid)->toBeTrue()
            ->and($result->reason)->toBeNull()
            ->and($result->normalized)->toBe('32995061589')
            ->and($result->meta)->toBeNull();
    });

    it('allow-listed values are valid and carry no metadata', function () {
        $result = (new Pis('123'))->allowList(['123'])->validate();
        expect($result->valid)->toBeTrue()
            ->and($result->meta)->toBeNull();
    });

    it('validateOrFail() returns void when valid', function () {
        expect((new Pis('32995061589'))->validateOrFail())->toBeNull();
    });

    it('validateOrFail() throws ValidationException carrying structured context', function () {
        try {
            (new Pis('329.95061.58-0'))->validateOrFail();
            $this->fail('expected ValidationException');
        } catch (ValidationException $e) {
            expect($e->document)->toBe('pis');
            expect($e->reason)->toBe(ReasonCode::BadCheckDigit);
            expect($e->normalized)->toBe('32995061580');
            expect($e->getMessage())->toBe('pis: bad_check_digit');
        }
    });

    it('raw() returns the input as given', function () {
        expect((new Pis('329.95061.58-9'))->raw())->toBe('329.95061.58-9');
    });

    it('strip() returns the canonical unformatted value', function () {
        expect((new Pis('329.95061.58-9'))->strip())->toBe('32995061589');
        expect((new Pis('32995061589'))->strip())->toBe('32995061589');
    });

    it('format() applies the canonical mask', function () {
        expect((new Pis('32995061589'))->format())->toBe('329.95061.58-9');
        expect((new Pis('329.9506.158-9'))->format())->toBe('329.95061.58-9');
    });

    it('format() is best-effort: returns the stripped value when it does not fit the mask', function () {
        expect((new Pis('329'))->format())->toBe('329');
        expect((new Pis('3299506158'))->format())->toBe('3299506158');
        expect((new Pis('329950615890'))->format())->toBe('329950615890');
    });

    it('answers a 1 MB input in linear time, without backtracking', function () {
        // Guards against a regular expression that backtracks: the run would take minutes
        // or end in a PCRE backtrack-limit error.
        $mb = 1024 * 1024;
        foreach ([str_repeat('1', $mb), str_repeat('a', $mb), str_repeat('1.', $mb / 2), str_repeat("\xff", $mb)] as $value) {
            $pis = (new Pis($value))->denyList(['0'])->allowList(['1']);
            $result = $pis->validate();
            $digits = preg_replace('/\D/', '', $value);
            expect($result->reason)->toBe(ReasonCode::WrongLength)
                ->and($result->normalized)->toBe($digits)
                ->and($pis->format())->toBe($digits);
        }
    });
});

describe('Pis static shortcuts', function () {
    it('validateValue()', function () {
        $result = Pis::validateValue('329.95061.58-9');
        expect($result->valid)->toBeTrue()
            ->and($result->normalized)->toBe('32995061589')
            ->and($result->meta)->toBeNull()
            ->and(Pis::validateValue('111.11111.11-1')->reason)->toBe(ReasonCode::KnownInvalid);
    });

    it('isValidValue()', function () {
        expect(Pis::isValidValue('329.95061.58-9'))->toBeTrue()
            ->and(Pis::isValidValue('329.95061.58-0'))->toBeFalse();
    });

    it('formatValue()', function () {
        expect(Pis::formatValue('32995061589'))->toBe('329.95061.58-9')
            ->and(Pis::formatValue('329'))->toBe('329');
    });

    it('stripValue()', function () {
        expect(Pis::stripValue('329.95061.58-9'))->toBe('32995061589');
    });
});
