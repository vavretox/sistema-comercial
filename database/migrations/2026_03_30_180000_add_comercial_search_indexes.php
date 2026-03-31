<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->addIndexIfMissing('clientes', ['company_name', 'estado'], 'clientes_company_estado_idx');
        $this->addIndexIfMissing('clientes', ['ci', 'estado'], 'clientes_ci_estado_idx');
        $this->addIndexIfMissing('clientes', ['nit', 'estado'], 'clientes_nit_estado_idx');
        $this->addIndexIfMissing('proveedores', ['nit', 'estado'], 'proveedores_nit_estado_idx');
        $this->addIndexIfMissing('proveedores', ['ciudad', 'estado'], 'proveedores_ciudad_estado_idx');
    }

    public function down(): void
    {
        $this->dropIndexIfExists('proveedores', 'proveedores_ciudad_estado_idx');
        $this->dropIndexIfExists('proveedores', 'proveedores_nit_estado_idx');
        $this->dropIndexIfExists('clientes', 'clientes_nit_estado_idx');
        $this->dropIndexIfExists('clientes', 'clientes_ci_estado_idx');
        $this->dropIndexIfExists('clientes', 'clientes_company_estado_idx');
    }

    private function addIndexIfMissing(string $table, array $columns, string $indexName): void
    {
        if (! Schema::hasTable($table) || $this->indexExists($table, $indexName)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($columns, $indexName): void {
            $blueprint->index($columns, $indexName);
        });
    }

    private function dropIndexIfExists(string $table, string $indexName): void
    {
        if (! Schema::hasTable($table) || ! $this->indexExists($table, $indexName)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($indexName): void {
            $blueprint->dropIndex($indexName);
        });
    }

    private function indexExists(string $table, string $indexName): bool
    {
        $connection = Schema::getConnection();
        $driver = $connection->getDriverName();
        $database = $connection->getDatabaseName();

        return match ($driver) {
            'mysql' => ! empty(DB::select(
                'SELECT 1 FROM information_schema.statistics WHERE table_schema = ? AND table_name = ? AND index_name = ? LIMIT 1',
                [$database, $table, $indexName]
            )),
            'sqlite' => collect(DB::select("PRAGMA index_list('{$table}')"))
                ->contains(fn ($index) => ($index->name ?? null) === $indexName),
            default => false,
        };
    }
};
