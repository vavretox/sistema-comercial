<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->addIndexIfMissing('kardex', ['producto_id', 'fecha'], 'kardex_producto_fecha_idx');
        $this->addIndexIfMissing('kardex', ['almacen_id', 'fecha'], 'kardex_almacen_fecha_idx');
        $this->addIndexIfMissing('kardex', ['documento_tipo', 'documento_id'], 'kardex_documento_idx');
        $this->addIndexIfMissing('kardex', ['tipo', 'fecha'], 'kardex_tipo_fecha_idx');

        $this->addIndexIfMissing('lotes', ['producto_id', 'fecha_vencimiento'], 'lotes_producto_vencimiento_idx');
        $this->addIndexIfMissing('lotes', ['almacen_id', 'fecha_vencimiento'], 'lotes_almacen_vencimiento_idx');

        $this->addIndexIfMissing('cobranzas', ['venta_id', 'fecha'], 'cobranzas_venta_fecha_idx');
        $this->addIndexIfMissing('pagos_proveedores', ['proveedor_id', 'fecha'], 'pagos_proveedor_fecha_idx');
        $this->addIndexIfMissing('pedidos', ['estado', 'fecha'], 'pedidos_estado_fecha_idx');
        $this->addIndexIfMissing('pedidos', ['cliente_id', 'estado'], 'pedidos_cliente_estado_idx');
        $this->addIndexIfMissing('detalle_pedidos', ['pedido_id', 'producto_id'], 'detalle_pedidos_pedido_producto_idx');
    }

    public function down(): void
    {
        $this->dropIndexIfExists('detalle_pedidos', 'detalle_pedidos_pedido_producto_idx');
        $this->dropIndexIfExists('pedidos', 'pedidos_cliente_estado_idx');
        $this->dropIndexIfExists('pedidos', 'pedidos_estado_fecha_idx');
        $this->dropIndexIfExists('pagos_proveedores', 'pagos_proveedor_fecha_idx');
        $this->dropIndexIfExists('cobranzas', 'cobranzas_venta_fecha_idx');
        $this->dropIndexIfExists('lotes', 'lotes_almacen_vencimiento_idx');
        $this->dropIndexIfExists('lotes', 'lotes_producto_vencimiento_idx');
        $this->dropIndexIfExists('kardex', 'kardex_tipo_fecha_idx');
        $this->dropIndexIfExists('kardex', 'kardex_documento_idx');
        $this->dropIndexIfExists('kardex', 'kardex_almacen_fecha_idx');
        $this->dropIndexIfExists('kardex', 'kardex_producto_fecha_idx');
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
