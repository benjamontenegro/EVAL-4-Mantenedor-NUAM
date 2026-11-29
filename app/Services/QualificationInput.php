<?php

namespace App\Services;

use DateTimeImmutable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class QualificationInput
{
    public function __construct(private readonly FactorCalculator $calculator) {}

    public function normalize(array $input): array
    {
        $input['market'] = strtoupper(trim((string) ($input['market'] ?? '')));
        $input['instrument'] = trim((string) ($input['instrument'] ?? ''));
        $input['event_sequence'] = trim((string) ($input['event_sequence'] ?? ''));
        $input['payment_date'] = trim((string) ($input['payment_date'] ?? ''));
        $input['society_type'] = strtoupper(trim((string) ($input['society_type'] ?? '')));
        if ($input['society_type'] === '') {
            $input['society_type'] = null;
        }
        $input['description'] = trim((string) ($input['description'] ?? ''));
        foreach (['historical_value', 'update_factor'] as $numberField) {
            if (isset($input[$numberField]) && trim((string) $input[$numberField]) !== '') {
                $input[$numberField] = $this->calculator->normalizeNumber((string) $input[$numberField]);
            }
        }

        $validator = Validator::make($input, [
            'exercise' => ['required', 'regex:/^\d{4}$/'],
            'market' => ['required', 'regex:/^[A-Z0-9]{3}$/'],
            'instrument' => ['required', 'string', 'max:50'],
            'event_sequence' => ['required', 'regex:/^\d{1,10}$/', 'gt:10000'],
            'payment_date' => ['required', 'date_format:d-m-Y'],
            'society_type' => ['nullable', 'in:A,C'],
            'dividend_number' => ['nullable', 'integer', 'min:0', 'max:4294967295'],
            'historical_value' => ['nullable', 'numeric', 'min:0', 'max:9999999999999999.99'],
            'description' => ['nullable', 'string', 'max:255'],
            'isfut' => ['nullable', 'in:0,1,false,true,on,off'],
            'update_factor' => ['nullable', 'numeric', 'min:0', 'max:1'],
        ], [
            'exercise.regex' => 'El ejercicio debe tener cuatro dígitos.',
            'market.regex' => 'El mercado debe tener tres letras o números.',
            'event_sequence.regex' => 'La secuencia debe contener hasta diez dígitos.',
            'event_sequence.gt' => 'La secuencia debe ser estrictamente superior a 10.000.',
            'payment_date.date_format' => 'La fecha debe ser válida y tener formato DD-MM-AAAA.',
        ]);
        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $date = DateTimeImmutable::createFromFormat('!d-m-Y', $input['payment_date']);
        if (! $date || $date->format('d-m-Y') !== $input['payment_date']) {
            throw ValidationException::withMessages(['payment_date' => 'La fecha no existe en el calendario.']);
        }

        return [
            'exercise' => (int) $input['exercise'],
            'market' => $input['market'],
            'instrument' => $input['instrument'],
            'instrument_key' => mb_strtolower(trim($input['instrument'])),
            'event_sequence' => $input['event_sequence'],
            'society_type' => $input['society_type'],
            'payment_date' => $date->format('Y-m-d'),
            'dividend_number' => ($input['dividend_number'] ?? '') === '' ? 0 : (int) $input['dividend_number'],
            'historical_value' => ($input['historical_value'] ?? '') === '' ? null : $input['historical_value'],
            'description' => $input['description'] === '' ? null : $input['description'],
            'isfut' => in_array((string) ($input['isfut'] ?? '0'), ['1', 'true', 'on'], true),
            'update_factor' => ($input['update_factor'] ?? '') === '' ? null : $input['update_factor'],
        ];
    }
}
