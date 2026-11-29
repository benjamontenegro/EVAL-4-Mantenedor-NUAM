<?php

namespace App\Services;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Validation\ValidationException;

class FactorCalculator
{
    public const RULE_VERSION = 'calc-1';
    public const CODES = [8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30, 31, 32, 33, 34, 35, 36, 37];
    public const AMOUNT_FORMULA_CODES = [8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30, 31, 32, 33];
    public const DENOMINATOR_CODES = [8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19];

    /** @return array<int,array{original_amount:?string,factor_value:string}> */
    public function fromAmounts(array $amounts): array
    {
        $normalized = [];
        $denominator = BigDecimal::zero();

        foreach (array_diff(self::CODES, self::AMOUNT_FORMULA_CODES) as $code) {
            $raw = $amounts[$code] ?? $amounts[(string) $code] ?? null;
            if ($raw !== null && trim((string) $raw) !== '') {
                throw ValidationException::withMessages(["monto_$code" => 'El HDU no muestra una fórmula de monto para los códigos 34 a 37; ingrésalos como factores directos.']);
            }
        }

        foreach (self::AMOUNT_FORMULA_CODES as $code) {
            $raw = $amounts[$code] ?? $amounts[(string) $code] ?? null;
            if ($raw === null || trim((string) $raw) === '') {
                $normalized[$code] = null;
                continue;
            }
            $value = $this->decimal($raw, "monto_$code");
            if ($value->isNegative()) {
                throw ValidationException::withMessages(["monto_$code" => 'El monto no puede ser negativo; esta regla debe confirmarse con negocio.']);
            }
            if ($value->isGreaterThan(BigDecimal::of('9999999999999999.99'))) {
                throw ValidationException::withMessages(["monto_$code" => 'El monto supera la capacidad definida para el campo decimal.']);
            }
            $value = $value->toScale(2, RoundingMode::HALF_UP);
            $normalized[$code] = $value;
            if (in_array($code, self::DENOMINATOR_CODES, true)) {
                $denominator = $denominator->plus($value);
            }
        }

        if ($denominator->isZero()) {
            throw ValidationException::withMessages(['amounts' => 'La suma de montos de los códigos 8 a 19 debe ser mayor que cero.']);
        }

        $rows = [];
        foreach ($normalized as $code => $amount) {
            if ($amount === null) {
                continue;
            }
            $factor = $amount->dividedBy($denominator, 8, RoundingMode::HALF_UP);
            if ($factor->isGreaterThan(BigDecimal::one())) {
                throw ValidationException::withMessages(["monto_$code" => 'El factor calculado supera el máximo permitido de 1.']);
            }
            $rows[$code] = ['original_amount' => (string) $amount, 'factor_value' => (string) $factor];
        }

        return $rows;
    }

    /** @return array<int,array{original_amount:?string,factor_value:string}> */
    public function fromFactors(array $factors): array
    {
        $rows = [];
        $denominatorSetTotal = BigDecimal::zero();

        foreach (self::CODES as $code) {
            $raw = $factors[$code] ?? $factors[(string) $code] ?? null;
            if ($raw === null || trim((string) $raw) === '') {
                continue;
            }
            $factor = $this->decimal($raw, "factor_$code")->toScale(8, RoundingMode::HALF_UP);
            if ($factor->isNegative() || $factor->isGreaterThan(BigDecimal::one())) {
                throw ValidationException::withMessages(["factor_$code" => 'El factor debe estar entre 0 y 1.']);
            }
            $rows[$code] = ['original_amount' => null, 'factor_value' => (string) $factor];
            if (in_array($code, self::DENOMINATOR_CODES, true)) {
                $denominatorSetTotal = $denominatorSetTotal->plus($factor);
            }
        }

        if ($rows === []) {
            throw ValidationException::withMessages(['factors' => 'Ingresa al menos un factor entre los códigos 8 y 37.']);
        }
        if ($denominatorSetTotal->isGreaterThan(BigDecimal::one())) {
            throw ValidationException::withMessages(['factors' => 'La suma de los factores de los códigos 8 a 19 no puede superar 1.']);
        }

        return $rows;
    }

    public function normalizeNumber(string|int|float $value): string
    {
        $value = trim((string) $value);
        $value = preg_replace('/\s+/', '', $value) ?? $value;
        if (str_contains($value, ',') && str_contains($value, '.')) {
            $value = str_replace('.', '', $value);
            $value = str_replace(',', '.', $value);
        } elseif (str_contains($value, ',')) {
            $value = preg_match('/^-?\d{1,3}(?:,\d{3})+$/', $value)
                ? str_replace(',', '', $value)
                : str_replace(',', '.', $value);
        } elseif (substr_count($value, '.') > 1 || preg_match('/^-?\d{1,3}(?:\.\d{3})+$/', $value)) {
            $value = str_replace('.', '', $value);
        }
        if (! preg_match('/^-?\d+(?:\.\d+)?$/', $value)) {
            throw ValidationException::withMessages(['number' => 'Ingresa un número válido.']);
        }
        return $value;
    }

    private function decimal(string|int|float $value, string $field): BigDecimal
    {
        try {
            return BigDecimal::of($this->normalizeNumber($value));
        } catch (\Throwable) {
            throw ValidationException::withMessages([$field => 'Ingresa un monto numérico válido.']);
        }
    }
}
