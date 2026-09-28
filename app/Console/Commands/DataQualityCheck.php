<?php

namespace App\Console\Commands;

use App\Services\DataCleaner;
use Illuminate\Console\Command;

class DataQualityCheck extends Command
{
    protected $signature = 'data:quality
        {--json : Keluaran dalam format JSON}
        {--fix : Jalankan pembersihan (TRIM + konversi charset) sebelum memeriksa}';

    protected $description = 'Verifikasi kebersihan dataset classicmodels (encoding, spasi berlebih)';

    public function handle(DataCleaner $cleaner): int
    {
        if ($this->option('fix')) {
            $this->components->task('Membersihkan spasi berlebih', function () use ($cleaner): bool {
                $cleaner->trimTextColumns();

                return true;
            });

            $this->components->task('Mengonversi charset ke utf8mb4', function () use ($cleaner): bool {
                $cleaner->convertToUtf8mb4();

                return true;
            });

            $this->newLine();
        }

        $rowCounts = $cleaner->rowCounts();
        $nonUtf8 = $cleaner->findNonUtf8Tables();
        $edge = $cleaner->findEdgeWhitespace();
        $internal = $cleaner->findInternalWhitespace();

        $report = [
            'tables' => $rowCounts,
            'total_rows' => collect($rowCounts)->sum('rows'),
            'non_utf8_tables' => $nonUtf8,
            'edge_whitespace' => $edge,
            'internal_whitespace' => $internal,
            'passed' => $nonUtf8 === [] && $edge === [],
        ];

        if ($this->option('json')) {
            $this->line((string) json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            return $report['passed'] ? self::SUCCESS : self::FAILURE;
        }

        $this->newLine();
        $this->components->info('Dataset classicmodels');
        $this->newLine();

        $this->table(
            ['Tabel', 'Baris'],
            collect($rowCounts)
                ->map(fn (array $row): array => [$row['table'], number_format($row['rows'])])
                ->all(),
        );

        $this->line('  Total: '.number_format($report['total_rows']).' baris');
        $this->newLine();

        $this->renderSection('Encoding', $nonUtf8, function (array $item): string {
            return sprintf('%-14s %s', $item['table'], $item['collation']);
        });

        $this->renderSection(
            'Spasi berlebih di tepi (leading/trailing)',
            $edge,
            fn (array $item): string => sprintf(
                '%-14s %-22s %4d baris  contoh: [%s]',
                $item['table'],
                $item['column'],
                $item['affected'],
                $item['sample'],
            ),
        );

        $this->renderSection(
            'Spasi ganda di tengah nilai (peringatan, tidak diperbaiki otomatis)',
            $internal,
            fn (array $item): string => sprintf(
                '%-14s %-22s %4d baris  contoh: [%s]',
                $item['table'],
                $item['column'],
                $item['affected'],
                $item['sample'],
            ),
        );

        $this->newLine();

        if ($report['passed']) {
            $this->components->info('Lolos: encoding utf8mb4 & tidak ada spasi berlebih di tepi.');

            return self::SUCCESS;
        }

        $this->components->error('Gagal. Jalankan `php artisan data:quality --fix` untuk membersihkan ulang.');

        return self::FAILURE;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  callable(array<string, mixed>): string  $formatter
     */
    private function renderSection(string $title, array $items, callable $formatter): void
    {
        if ($items === []) {
            $this->components->twoColumnDetail($title, '<fg=green>bersih</>');

            return;
        }

        $this->components->warn($title.' ('.count($items).' kolom)');

        foreach ($items as $item) {
            $this->line('    '.$formatter($item));
        }

        $this->newLine();
    }
}
