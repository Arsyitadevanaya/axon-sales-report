<?php

use App\Services\DataCleaner;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        app(DataCleaner::class)->convertToUtf8mb4();
    }

    public function down(): void
    {
        app(DataCleaner::class)->convertToUtf8mb4();
    }
};
