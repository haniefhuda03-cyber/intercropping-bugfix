<?php

namespace App\Services;

use App\Models\Sensor;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\MySqlConnection;
use PDO;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use stdClass;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SensorExport
{
    private const HEADINGS = ['ID', 'Suhu (C)', 'Kelembapan (%)', 'Tanah (%)', 'pH', 'Cahaya (lx)', 'eCO2 (ppm)', 'TVOC (ppb)', 'Relay', 'Diterima (WIB)'];

    private function row(stdClass $sensor, bool $excel): array
    {
        $time = (new DateTimeImmutable($sensor->received_at, new DateTimeZone('UTC')))
            ->setTimezone(new DateTimeZone('Asia/Jakarta'));

        return [$sensor->id, ...array_map(fn ($key) => (float) $sensor->$key, Sensor::FIELDS),
            $sensor->relay ? 'ON' : 'OFF', $excel ? Date::dateTimeToExcel($time) : $time->format('Y-m-d H:i:s')];
    }

    /** @param Builder<Sensor> $query */
    public function xlsx(Builder $query): StreamedResponse
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $sheet->fromArray(self::HEADINGS);
        $n = 1;
        foreach ($query->toBase()->cursor() as $record) {
            $sheet->fromArray($this->row($record, true), null, 'A'.(++$n), true);
        }
        if ($n > 1) {
            $sheet->getStyle("B2:H$n")->getNumberFormat()->setFormatCode('0.00');
            $sheet->getStyle("J2:J$n")->getNumberFormat()->setFormatCode('yyyy-mm-dd hh:mm:ss');
        }
        $sheet->getColumnDimension('J')->setWidth(23);

        return response()->streamDownload(fn () => (new Xlsx($book))->save('php://output'), 'histori.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /** @param Builder<Sensor> $query */
    public function csv(Builder $query): StreamedResponse
    {
        return response()->streamDownload(function () use ($query) {
            // A single SELECT keeps a consistent snapshot, without buffering the full result in MySQL's PDO driver.
            $connection = $query->getConnection();
            $pdo = $connection instanceof MySqlConnection ? $connection->getReadPdo() : null;
            $buffered = $pdo?->getAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY);
            $out = fopen('php://output', 'w');
            try {
                $pdo?->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
                fputcsv($out, self::HEADINGS, ',', '"', '');
                foreach ($query->toBase()->cursor() as $record) {
                    if (connection_aborted()) {
                        break;
                    }
                    fputcsv($out, $this->row($record, false), ',', '"', '');
                }
            } finally {
                $pdo?->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, $buffered);
                fclose($out);
            }
        }, 'histori.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
