<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('productos') || ! Schema::hasColumn('productos', 'sku')) {
            return;
        }

        if ($this->indexExists('productos', 'productos_sku_unique')) {
            DB::statement('ALTER TABLE productos DROP INDEX productos_sku_unique');
        }

        DB::statement('ALTER TABLE productos DROP COLUMN sku');
    }

    public function down(): void
    {
        if (! Schema::hasTable('productos') || Schema::hasColumn('productos', 'sku')) {
            return;
        }

        DB::statement('ALTER TABLE productos ADD COLUMN sku VARCHAR(100) NULL AFTER codigo');
        DB::statement("UPDATE productos SET sku = codigo WHERE sku IS NULL OR sku = ''");

        if (! $this->indexExists('productos', 'productos_sku_unique')) {
            DB::statement('ALTER TABLE productos ADD UNIQUE INDEX productos_sku_unique (sku)');
        }
    }

    private function indexExists(string $table, string $index): bool
    {
        $database = DB::getDatabaseName();
        if (! $database) {
            return false;
        }

        return DB::table('information_schema.statistics')
            ->where('table_schema', $database)
            ->where('table_name', $table)
            ->where('index_name', $index)
            ->exists();
    }
};
