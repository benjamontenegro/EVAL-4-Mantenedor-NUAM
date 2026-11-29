<?php

namespace App\Services;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CsvImportService
{
    public function __construct(private readonly QualificationInput $input, private readonly FactorCalculator $calculator) {}

    public function preview(string $path, string $loadType): array
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw ValidationException::withMessages(['file' => 'No se pudo leer el archivo CSV.']);
        }
        try {
            $firstLine = fgets($handle);
            if ($firstLine === false) {
                throw ValidationException::withMessages(['file' => 'El archivo CSV está vacío.']);
            }
            $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
            rewind($handle);
            $header = fgetcsv($handle, 0, $delimiter);
            if (! is_array($header)) {
                throw ValidationException::withMessages(['file' => 'El CSV no contiene una cabecera válida.']);
            }
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
            $header = array_map(fn ($name) => Str::of((string) $name)->trim()->lower()->ascii()->replace(' ', '_')->toString(), $header);
            $required = ['ejercicio', 'mercado', 'instrumento', 'secuencia_evento', 'fecha_pago'];
            foreach ($required as $column) {
                if (! in_array($column, $header, true)) {
                    throw ValidationException::withMessages(['file' => "Falta la columna obligatoria: $column."]);
                }
            }
            $expectedPrefix = $loadType === 'amount' ? 'monto_' : 'factor_';
            $otherPrefix = $loadType === 'amount' ? 'factor_' : 'monto_';
            $otherColumns = array_values(array_filter($header, fn ($column) => str_starts_with($column, $otherPrefix) && preg_match('/^'.preg_quote($otherPrefix, '/').'\d+$/', $column)));
            if ($otherColumns !== []) {
                $otherType = $loadType === 'amount' ? 'factores' : 'montos';
                throw ValidationException::withMessages(['file' => "El archivo contiene columnas de $otherType. Selecciona ese tipo de carga y vuelve a previsualizar."]);
            }
            $requiredCodes = $loadType === 'amount' ? FactorCalculator::AMOUNT_FORMULA_CODES : FactorCalculator::CODES;
            foreach ($requiredCodes as $code) {
                $column = $expectedPrefix.str_pad((string) $code, 2, '0', STR_PAD_LEFT);
                if (! in_array($column, $header, true)) {
                    throw ValidationException::withMessages(['file' => "Falta la columna obligatoria: $column."]);
                }
            }

            $rows = [];
            $line = 1;
            $seen = [];
            while (($cells = fgetcsv($handle, 0, $delimiter)) !== false) {
                $line++;
                if ($cells === [null] || count(array_filter($cells, fn ($v) => trim((string) $v) !== '')) === 0) {
                    continue;
                }
                $row = [];
                foreach ($header as $i => $name) {
                    $row[$name] = trim((string) ($cells[$i] ?? ''));
                }
                try {
                    $prepared = $this->prepareRow($row, $loadType);
                    $key = implode('|', [$prepared['metadata']['exercise'], $prepared['metadata']['market'], $prepared['metadata']['instrument_key'], $prepared['metadata']['event_sequence']]);
                    if (isset($seen[$key])) {
                        throw ValidationException::withMessages(['row' => "La misma clave de negocio aparece también en la fila {$seen[$key]}; el archivo no se puede confirmar."]);
                    }
                    $seen[$key] = $line;
                    $rows[] = ['line' => $line, 'metadata' => $prepared['metadata'], 'details' => $prepared['details'], 'errors' => []];
                } catch (ValidationException $e) {
                    $rows[] = ['line' => $line, 'metadata' => $row, 'details' => [], 'errors' => collect($e->errors())->flatten()->all()];
                }
                if (count($rows) > 1000) {
                    throw ValidationException::withMessages(['file' => 'El CSV supera el máximo de 1.000 filas por lote.']);
                }
            }
            if ($rows === []) {
                throw ValidationException::withMessages(['file' => 'El CSV no contiene filas de datos.']);
            }
            return ['rows' => $rows, 'row_count' => count($rows), 'valid_count' => count(array_filter($rows, fn ($row) => $row['errors'] === [])), 'error_count' => count(array_filter($rows, fn ($row) => $row['errors'] !== []))];
        } finally {
            fclose($handle);
        }
    }

    private function prepareRow(array $row, string $loadType): array
    {
        $f = fn (string $key) => $row[$key] ?? '';
        if ($f('isfut') !== '') {
            $normalized = mb_strtolower($f('isfut'));
            if (! in_array($normalized, ['1', '0', 'true', 'false', 'si', 'sí', 'no', 'on', 'off'], true)) {
                throw ValidationException::withMessages(['isfut' => 'ISFUT debe indicar sí/no o 1/0.']);
            }
            $row['isfut'] = in_array($normalized, ['1', 'true', 'si', 'sí', 'on'], true) ? '1' : '0';
        }
        foreach (['valor_historico', 'factor_actualizacion'] as $numeric) {
            if ($f($numeric) !== '') {
                $row[$numeric] = $this->calculator->normalizeNumber($f($numeric));
            }
        }
        $metadata = $this->input->normalize([
            'exercise' => $f('ejercicio'), 'market' => $f('mercado'), 'instrument' => $f('instrumento'),
            'event_sequence' => $f('secuencia_evento'), 'society_type' => $f('tipo_sociedad'), 'payment_date' => $f('fecha_pago'),
            'dividend_number' => $f('numero_dividendo'), 'historical_value' => $row['valor_historico'] ?? '',
            'description' => $f('descripcion'), 'isfut' => $row['isfut'] ?? '0', 'update_factor' => $row['factor_actualizacion'] ?? '',
        ]);

        $values = [];
        if ($loadType === 'amount') {
            foreach (array_diff(FactorCalculator::CODES, FactorCalculator::AMOUNT_FORMULA_CODES) as $code) {
                if ($f('monto_'.str_pad((string) $code, 2, '0', STR_PAD_LEFT)) !== '') {
                    throw ValidationException::withMessages(["monto_$code" => 'El HDU no muestra una fórmula de monto para los códigos 34 a 37; ingrésalos como factores directos.']);
                }
            }
        }

        $codes = $loadType === 'amount' ? FactorCalculator::AMOUNT_FORMULA_CODES : FactorCalculator::CODES;
        foreach ($codes as $code) {
            $column = ($loadType === 'amount' ? 'monto_' : 'factor_').str_pad((string) $code, 2, '0', STR_PAD_LEFT);
            if ($f($column) !== '') {
                $values[$code] = $this->calculator->normalizeNumber($f($column));
            }
        }
        $details = $loadType === 'amount' ? $this->calculator->fromAmounts($values) : $this->calculator->fromFactors($values);

        return ['metadata' => $metadata, 'details' => $details];
    }
}
