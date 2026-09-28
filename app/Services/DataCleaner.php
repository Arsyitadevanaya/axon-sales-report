<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DataCleaner
{
    public const CHARSET = 'utf8mb4';

    public const COLLATION = 'utf8mb4_unicode_ci';

    public const TEXT_TYPES = ['char', 'varchar', 'tinytext', 'text', 'mediumtext', 'longtext'];

    /**
     * Tabel milik aplikasi, bukan bagian dari dataset classicmodels.
     *
     * @var list<string>
     */
    public const APP_TABLES = [
        'migrations',
        'cache',
        'cache_locks',
        'jobs',
        'job_batches',
        'failed_jobs',
        'sessions',
        'users',
        'password_reset_tokens',
        'audit_logs',
    ];

    /**
     * Tabel dataset classicmodels yang diimpor dari source/axon_sales_mysql.sql.
     *
     * @return list<string>
     */
    public function sourceTables(): array
    {
        if (! $this->isMysql()) {
            return [];
        }

        $rows = DB::select(
            'SELECT TABLE_NAME AS name FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = ?',
            ['BASE TABLE'],
        );

        return collect($rows)
            ->pluck('name')
            ->reject(fn (string $table): bool => in_array($table, self::APP_TABLES, true))
            ->values()
            ->all();
    }

    /**
     * Pembersihan hanya relevan untuk dataset classicmodels, yang hanya ada di
     * MySQL. Pada SQLite (dipakai phpunit.xml) tabel-tabel itu tidak pernah ada,
     * jadi kedua query information_schema tidak dapat dijalankan.
     *
     * Karena itu migrasi ini harus menjadi no-op di SQLite — bukan error.
     * Tanpa guard ini, setiap test yang memakai RefreshDatabase gagal.
     */
    private function isMysql(): bool
    {
        return DB::connection()->getDriverName() === 'mysql';
    }

    /**
     * @return list<array{table: string, column: string}>
     */
    public function textColumns(?string $table = null, bool $includeAppTables = false): array
    {
        if (! $this->isMysql()) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count(self::TEXT_TYPES), '?'));

        $sql = 'SELECT TABLE_NAME AS tbl, COLUMN_NAME AS col FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND DATA_TYPE IN ('.$placeholders.')';

        $bindings = self::TEXT_TYPES;

        if ($table !== null) {
            $sql .= ' AND TABLE_NAME = ?';
            $bindings[] = $table;
        }

        $sql .= ' ORDER BY TABLE_NAME, ORDINAL_POSITION';

        $columns = collect(DB::select($sql, $bindings))
            ->map(fn ($row): array => ['table' => $row->tbl, 'column' => $row->col])
            ->values();

        if ($includeAppTables === false) {
            $columns = $columns->reject(
                fn (array $column): bool => in_array($column['table'], self::APP_TABLES, true)
            )->values();
        }

        return $columns->all();
    }

    /**
     * @return list<array{table: string, column: string, affected: int}>
     */
    public function trimTextColumns(?string $table = null): array
    {
        $results = [];

        foreach ($this->textColumns($table) as $column) {
            $affected = DB::update(
                'UPDATE `'.self::quote($column['table']).'` SET `'.self::quote($column['column']).'`
                 = TRIM(`'.self::quote($column['column']).'`)
                 WHERE BINARY `'.self::quote($column['column']).'` <> BINARY TRIM(`'.self::quote($column['column']).'`)',
            );

            if ($affected > 0) {
                $results[] = $column + ['affected' => $affected];
            }
        }

        return $results;
    }

    /**
     * @return list<array{table: string}>
     */
    public function convertToUtf8mb4(?string $table = null): array
    {
        if (! $this->isMysql()) {
            return [];
        }

        $tables = $table !== null ? [$table] : $this->sourceTables();
        $results = [];

        DB::statement('SET FOREIGN_KEY_CHECKS = 0');

        try {
            foreach ($tables as $name) {
                DB::statement(sprintf(
                    'ALTER TABLE `%s` CONVERT TO CHARACTER SET %s COLLATE %s',
                    self::quote($name),
                    self::CHARSET,
                    self::COLLATION,
                ));

                $results[] = ['table' => $name];
            }
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS = 1');
        }

        return $results;
    }

    /**
     * Deteksi nilai dengan spasi berlebih pada tepi (leading/trailing).
     *
     * Perbandingan wajib BINARY: dataset asli ber-collation latin1_swedish_ci yang
     * bertipe PAD SPACE, sehingga `col <> TRIM(col)` selalu bernilai false dan
     * anomali tidak akan pernah terdeteksi.
     *
     * @return list<array{table: string, column: string, affected: int, sample: string|null}>
     */
    public function findEdgeWhitespace(): array
    {
        return $this->scan('BINARY `{col}` <> BINARY TRIM(`{col}`)');
    }

    /**
     * Deteksi spasi ganda di tengah nilai, mis. 'BerguvsvÆgen  8'.
     *
     * TRIM() tidak menghilangkan spasi di tengah, sehingga hasil temuan ini
     * dilaporkan sebagai peringatan dan tidak diperbaiki otomatis.
     *
     * @return list<array{table: string, column: string, affected: int, sample: string|null}>
     */
    public function findInternalWhitespace(): array
    {
        return $this->scan('`{col}` LIKE "%  %"');
    }

    /**
     * @return list<array{table: string, charset: string, collation: string}>
     */
    public function findNonUtf8Tables(): array
    {
        if (! $this->isMysql()) {
            return [];
        }

        $rows = DB::select(
            'SELECT TABLE_NAME AS name, TABLE_COLLATION AS collation
             FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = ?
             ORDER BY TABLE_NAME',
            ['BASE TABLE'],
        );

        return collect($rows)
            ->reject(fn ($row): bool => str_starts_with((string) $row->collation, self::CHARSET))
            ->map(fn ($row): array => [
                'table' => $row->name,
                'charset' => Str::before((string) $row->collation, '_'),
                'collation' => $row->collation,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{column: string}>
     */
    public function rowCounts(): array
    {
        return collect($this->sourceTables())
            ->map(fn (string $table): array => [
                'table' => $table,
                'rows' => (int) DB::table($table)->count(),
            ])
            ->all();
    }

    public function totalRows(): int
    {
        return collect($this->rowCounts())->sum('rows');
    }

    /**
     * @return array{table: string, column: string, affected: int, sample: string|null}
     */
    private function scan(string $condition): array
    {
        $results = [];

        foreach ($this->textColumns() as $column) {
            $table = $column['table'];
            $name = self::quote($column['column']);
            $where = str_replace('{col}', $name, $condition);

            $row = DB::selectOne(
                'SELECT COUNT(*) AS affected, MIN(`'.$name.'`) AS sample
                 FROM `'.self::quote($table).'` WHERE '.$where,
            );

            if ((int) $row->affected > 0) {
                $results[] = [
                    'table' => $table,
                    'column' => $column['column'],
                    'affected' => (int) $row->affected,
                    'sample' => $row->sample,
                ];
            }
        }

        return $results;
    }

    private static function quote(string $identifier): string
    {
        return str_replace('`', '``', $identifier);
    }
}
