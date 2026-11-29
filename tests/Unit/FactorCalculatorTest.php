<?php

namespace Tests\Unit;

use App\Services\FactorCalculator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class FactorCalculatorTest extends TestCase
{
    #[Test]
    public function it_reproduces_the_report_example_with_eight_decimal_places(): void
    {
        $rows = app(FactorCalculator::class)->fromAmounts([8 => '192.770.580', 9 => '175.974.738']);
        $this->assertSame('0.52277431', $rows[8]['factor_value']);
        $this->assertSame('0.47722569', $rows[9]['factor_value']);
    }

    #[Test]
    public function it_rejects_a_zero_denominator_and_negative_amounts(): void
    {
        $calculator = app(FactorCalculator::class);
        try { $calculator->fromAmounts([20 => '2']); $this->fail('Expected zero denominator validation.'); }
        catch (ValidationException $e) { $this->assertArrayHasKey('amounts', $e->errors()); }
        try { $calculator->fromAmounts([8 => '-1', 9 => '2']); $this->fail('Expected negative amount validation.'); }
        catch (ValidationException $e) { $this->assertArrayHasKey('monto_8', $e->errors()); }
    }

    #[Test]
    public function it_enforces_factor_bounds_and_the_configured_sum_group(): void
    {
        $calculator = app(FactorCalculator::class);
        try { $calculator->fromFactors([8 => '1.00000001']); $this->fail('Expected factor bound validation.'); }
        catch (ValidationException $e) { $this->assertArrayHasKey('factor_8', $e->errors()); }
        try { $calculator->fromFactors([8 => '0.75', 9 => '0.26']); $this->fail('Expected sum validation.'); }
        catch (ValidationException $e) { $this->assertArrayHasKey('factors', $e->errors()); }
    }

    #[Test]
    public function it_normalizes_chilean_thousands_and_decimal_separators(): void
    {
        $calculator = app(FactorCalculator::class);
        $this->assertSame('192770580', $calculator->normalizeNumber('192.770.580'));
        $this->assertSame('0.52277431', $calculator->normalizeNumber('0,52277431'));
        $this->assertSame('1234.56', $calculator->normalizeNumber('1.234,56'));
    }

    #[Test]
    public function it_accepts_direct_factor_codes_34_through_37_but_does_not_invent_amount_formulas_for_them(): void
    {
        $calculator = app(FactorCalculator::class);
        $details = $calculator->fromFactors([8 => '0.4', 9 => '0.4', 34 => '0.1', 37 => '0.1']);
        $this->assertSame('0.10000000', $details[34]['factor_value']);
        $this->assertSame('0.10000000', $details[37]['factor_value']);

        try {
            $calculator->fromAmounts([8 => '100', 34 => '50']);
            $this->fail('A monto formula for code 34 must not be inferred from the workbook.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('monto_34', $e->errors());
        }
    }

    #[Test]
    public function it_names_the_full_supported_factor_code_range_when_no_factor_is_supplied(): void
    {
        try {
            app(FactorCalculator::class)->fromFactors([]);
            $this->fail('Expected an empty factor set to be rejected.');
        } catch (ValidationException $e) {
            $this->assertSame('Ingresa al menos un factor entre los códigos 8 y 37.', $e->errors()['factors'][0]);
        }
    }
}
