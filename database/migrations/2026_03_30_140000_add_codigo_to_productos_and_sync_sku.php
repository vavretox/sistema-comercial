<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('productos')) {
            return;
        }

        $hasCodigo = Schema::hasColumn('productos', 'codigo');
        $hasSku = Schema::hasColumn('productos', 'sku');

        if (! $hasCodigo) {
            DB::statement('ALTER TABLE productos ADD COLUMN codigo VARCHAR(100) NULL AFTER codigo_barras');
        }

        if ($hasSku) {
            DB::statement("UPDATE productos SET codigo = COALESCE(NULLIF(codigo, ''), sku) WHERE codigo IS NULL OR codigo = ''");
        }

        if (! $this->indexExists('productos', 'productos_codigo_unique')) {
            DB::statement('ALTER TABLE productos ADD UNIQUE INDEX productos_codigo_unique (codigo)');
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('productos') || ! Schema::hasColumn('productos', 'codigo')) {
            return;
        }

        if ($this->indexExists('productos', 'productos_codigo_unique')) {
            DB::statement('ALTER TABLE productos DROP INDEX productos_codigo_unique');
        }

        DB::statement('ALTER TABLE productos DROP COLUMN codigo');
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
