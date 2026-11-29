<?php

namespace Tests\Feature;

use App\Services\QualificationInput;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class QualificationInputBoundaryTest extends TestCase
{
    private function payload(string $sequence, string $date = '19-10-2026'): array
    {
        return [
            'exercise' => '2026',
            'market' => 'DEM',
            'instrument' => 'Instrumento sin inscripción',
            'event_sequence' => $sequence,
            'payment_date' => $date,
            'society_type' => '',
            'dividend_number' => '',
            'historical_value' => '1000',
            'description' => 'Prueba de límite',
            'isfut' => '0',
            'update_factor' => '1',
        ];
    }

    private function assertFieldRejected(array $payload, string $field): void
    {
        try {
            app(QualificationInput::class)->normalize($payload);
            $this->fail("Se esperaba un error de validación en {$field}.");
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($field, $exception->errors());
        }
    }

    #[Test]
    public function it_accepts_event_sequences_above_ten_thousand_up_to_ten_digits(): void
    {
        foreach (['10001', '9999999999'] as $sequence) {
            $normalized = app(QualificationInput::class)->normalize($this->payload($sequence));
            $this->assertSame($sequence, $normalized['event_sequence']);
        }
    }

    #[Test]
    public function it_rejects_event_sequence_boundary_and_length_errors(): void
    {
        foreach (['9999', '10000', '10000000000'] as $sequence) {
            $this->assertFieldRejected($this->payload($sequence), 'event_sequence');
        }
    }

    #[Test]
    public function it_accepts_real_leap_day_and_rejects_impossible_calendar_dates(): void
    {
        $normalized = app(QualificationInput::class)->normalize($this->payload('10001', '29-02-2024'));
        $this->assertSame('2024-02-29', $normalized['payment_date']);
        $this->assertFieldRejected($this->payload('10001', '31-02-2026'), 'payment_date');
    }
}
