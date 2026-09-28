<?php

use App\Services\DataCleaner;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        app(DataCleaner::class)->trimTextColumns();
    }

    public function down(): void {}
};
