<?php

namespace App\Support;

use Closure;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CsvExport
{
    /**
     * @param  Closure(resource): void  $writeRows
     */
    public static function streamDownload(string $filename, Closure $writeRows): StreamedResponse
    {
        $response = response()->streamDownload(
            static function () use ($writeRows): void {
                $handle = fopen('php://output', 'wb');

                if (! is_resource($handle)) {
                    throw new RuntimeException('Gagal membuka stream ekspor CSV.');
                }

                try {
                    if (fwrite($handle, "\xEF\xBB\xBF") !== 3) {
                        throw new RuntimeException('Gagal menulis BOM UTF-8 pada ekspor CSV.');
                    }

                    $writeRows($handle);
                } finally {
                    fclose($handle);
                }
            },
            $filename,
            [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Cache-Control' => 'no-store, no-cache',
            ],
        );
        $response->headers->set('Content-Disposition', 'attachment; filename="'.$filename.'"');

        return $response;
    }

    /**
     * @param  resource  $handle
     * @param  array<int, mixed>  $cells
     */
    public static function writeRow($handle, array $cells): void
    {
        $formattedCells = array_map(
            static fn (mixed $cell): string => self::formatCell($cell),
            $cells,
        );

        if (fputcsv($handle, $formattedCells, ';', '"', '') === false) {
            throw new RuntimeException('Gagal menulis baris ekspor CSV.');
        }
    }

    public static function asText(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (! is_scalar($value)) {
            throw new InvalidArgumentException('Nilai CSV untuk format teks harus berupa nilai scalar.');
        }

        return "\t".(string) $value;
    }

    private static function formatCell(mixed $value): string
    {
        if ($value === null) {
            return '-';
        }

        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }

        if (! is_scalar($value)) {
            throw new InvalidArgumentException('Nilai sel CSV harus berupa nilai scalar atau null.');
        }

        $value = (string) $value;
        $value = preg_replace('/[\r\n]+/u', ' ', $value) ?? str_replace(["\r", "\n"], ' ', $value);

        if (preg_match('/\A[\x00-\x20]*[=+\-@]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }
}
