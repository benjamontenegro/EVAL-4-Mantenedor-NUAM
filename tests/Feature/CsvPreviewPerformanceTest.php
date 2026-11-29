<?php

namespace Tests\Feature;

use App\Services\CsvImportService;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CsvPreviewPerformanceTest extends TestCase
{
    #[Test]
    public function it_previews_100_500_and_1000_rows_in_under_ten_seconds(): void
    {
        $columns = ['ejercicio','mercado','instrumento','secuencia_evento','fecha_pago','numero_dividendo','tipo_sociedad','valor_historico','descripcion','isfut','factor_actualizacion'];
        foreach (\App\Services\FactorCalculator::AMOUNT_FORMULA_CODES as $code) $columns[] = 'monto_'.str_pad((string)$code,2,'0',STR_PAD_LEFT);
        $measurements = [];

        foreach ([100, 500, 1000] as $rowCount) {
            $path = tempnam(sys_get_temp_dir(), 'nuam-preview-');
            $file = fopen($path, 'wb');
            fputcsv($file, $columns, ';');
            for ($row = 0; $row < $rowCount; $row++) {
                $values = ['2026','DEM','Instrumento '.$row,(string)(10001+$row),'19-10-2026','1','A','1000','Prueba de volumen','no','1','1000','1000'];
                fputcsv($file, array_merge($values, array_fill(0, 24, '')), ';');
            }
            fclose($file);

            $startedAt = hrtime(true);
            try {
                $result = app(CsvImportService::class)->preview($path, 'amount');
            } finally {
                @unlink($path);
            }
            $seconds = (hrtime(true) - $startedAt) / 1_000_000_000;
            $measurements[$rowCount] = round($seconds, 3);

            $this->assertSame($rowCount, $result['row_count']);
            $this->assertSame($rowCount, $result['valid_count']);
            $this->assertSame(0, $result['error_count']);
            $this->assertLessThan(10.0, $seconds, 'CSV preview exceeded the proposed 10-second goal for '.$rowCount.' rows.');
        }

        fwrite(STDOUT, 'CSV_PREVIEW_SECONDS '.json_encode($measurements, JSON_UNESCAPED_SLASHES).PHP_EOL);
    }
}
