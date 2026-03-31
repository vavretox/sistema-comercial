<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->normalizeBlankCommercialFields();
        $this->addDetalleVentasHistoricalCostColumns();
        $this->backfillDetalleVentasHistoricalCosts();
        $this->addOperationalIndexes();
    }

    public function down(): void
    {
        $this->dropOperationalIndexes();

        Schema::table('detalle_ventas', function (Blueprint $table) {
            if (Schema::hasColumn('detalle_ventas', 'costo_total_historico')) {
                $table->dropColumn('costo_total_historico');
            }
            if (Schema::hasColumn('detalle_ventas', 'costo_unitario_historico')) {
                $table->dropColumn('costo_unitario_historico');
            }
        });
    }

    private function normalizeBlankCommercialFields(): void
    {
        DB::statement("
            UPDATE clientes
            SET
                ci = NULLIF(TRIM(ci), ''),
                nit = NULLIF(TRIM(nit), ''),
                nit_ci = NULLIF(TRIM(nit_ci), ''),
                company_name = NULLIF(TRIM(company_name), ''),
                ruta_codigo = NULLIF(TRIM(ruta_codigo), ''),
                telefono = NULLIF(TRIM(telefono), ''),
                email = NULLIF(TRIM(email), ''),
                direccion = NULLIF(TRIM(direccion), ''),
                gps_referencia = NULLIF(TRIM(gps_referencia), '')
        ");

        DB::statement("
            UPDATE proveedores
            SET
                razon_social = NULLIF(TRIM(razon_social), ''),
                nit = NULLIF(TRIM(nit), ''),
                gerente_general = NULLIF(TRIM(gerente_general), ''),
                contacto = NULLIF(TRIM(contacto), ''),
                telefono = NULLIF(TRIM(telefono), ''),
                telefono_secundario = NULLIF(TRIM(telefono_secundario), ''),
                email = NULLIF(TRIM(email), ''),
                sitio_web = NULLIF(TRIM(sitio_web), ''),
                direccion = NULLIF(TRIM(direccion), ''),
                ciudad = NULLIF(TRIM(ciudad), ''),
                pais = NULLIF(TRIM(pais), ''),
                observaciones = NULLIF(TRIM(observaciones), '')
        ");
    }

    private function addDetalleVentasHistoricalCostColumns(): void
    {
        Schema::table('detalle_ventas', function (Blueprint $table) {
            if (! Schema::hasColumn('detalle_ventas', 'costo_unitario_historico')) {
                $table->decimal('costo_unitario_historico', 12, 4)->nullable()->after('precio_unitario_presentacion');
            }
            if (! Schema::hasColumn('detalle_ventas', 'costo_total_historico')) {
                $table->decimal('costo_total_historico', 12, 2)->nullable()->after('subtotal');
            }
        });
    }

    private function backfillDetalleVentasHistoricalCosts(): void
    {
        DB::statement("
            UPDATE detalle_ventas dv
            LEFT JOIN productos p
                ON p.id = dv.producto_id
            LEFT JOIN (
                SELECT
                    documento_id AS venta_id,
                    producto_id,
                    ABS(SUM(costo_total)) AS costo_total_producto,
                    ABS(SUM(cantidad)) AS cantidad_total_producto
                FROM kardex
                WHERE documento_tipo = 'venta'
                  AND tipo = 'OUT'
                GROUP BY documento_id, producto_id
            ) kk
                ON kk.venta_id = dv.venta_id
               AND kk.producto_id = dv.producto_id
            SET
                dv.costo_unitario_historico = COALESCE(
                    dv.costo_unitario_historico,
                    CASE
                        WHEN COALESCE(kk.cantidad_total_producto, 0) > 0
                        THEN ROUND(kk.costo_total_producto / kk.cantidad_total_producto, 4)
                        ELSE COALESCE(p.precio_compra, 0)
                    END
                ),
                dv.costo_total_historico = COALESCE(
                    dv.costo_total_historico,
                    ROUND(
                        COALESCE(dv.cantidad, 0) * CASE
                            WHEN COALESCE(kk.cantidad_total_producto, 0) > 0
                            THEN ROUND(kk.costo_total_producto / kk.cantidad_total_producto, 4)
                            ELSE COALESCE(p.precio_compra, 0)
                        END,
                        2
                    )
                )
        ");
    }

    private function addOperationalIndexes(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            if (! $this->indexExists('clientes', 'clientes_estado_nombre_idx')) {
                $table->index(['estado', 'nombre'], 'clientes_estado_nombre_idx');
            }
            if (! $this->indexExists('clientes', 'clientes_ruta_estado_idx')) {
                $table->index(['ruta_venta_id', 'estado'], 'clientes_ruta_estado_idx');
            }
        });

        Schema::table('proveedores', function (Blueprint $table) {
            if (! $this->indexExists('proveedores', 'proveedores_estado_nombre_idx')) {
                $table->index(['estado', 'nombre'], 'proveedores_estado_nombre_idx');
            }
        });

        Schema::table('compras', function (Blueprint $table) {
            if (! $this->indexExists('compras', 'compras_estado_fecha_idx')) {
                $table->index(['estado', 'fecha'], 'compras_estado_fecha_idx');
            }
            if (! $this->indexExists('compras', 'compras_proveedor_fecha_idx')) {
                $table->index(['proveedor_id', 'fecha'], 'compras_proveedor_fecha_idx');
            }
            if (! $this->indexExists('compras', 'compras_almacen_fecha_idx')) {
                $table->index(['almacen_id', 'fecha'], 'compras_almacen_fecha_idx');
            }
        });

        Schema::table('ventas', function (Blueprint $table) {
            if (! $this->indexExists('ventas', 'ventas_estado_fecha_idx')) {
                $table->index(['estado', 'fecha'], 'ventas_estado_fecha_idx');
            }
            if (! $this->indexExists('ventas', 'ventas_vendedor_fecha_idx')) {
                $table->index(['vendedor_id', 'fecha'], 'ventas_vendedor_fecha_idx');
            }
            if (! $this->indexExists('ventas', 'ventas_cliente_estado_idx')) {
                $table->index(['cliente_id', 'estado'], 'ventas_cliente_estado_idx');
            }
            if (! $this->indexExists('ventas', 'ventas_tipo_estado_fecha_idx')) {
                $table->index(['tipo', 'estado', 'fecha'], 'ventas_tipo_estado_fecha_idx');
            }
        });

        Schema::table('detalle_compras', function (Blueprint $table) {
            if (! $this->indexExists('detalle_compras', 'detalle_compras_compra_producto_idx')) {
                $table->index(['compra_id', 'producto_id'], 'detalle_compras_compra_producto_idx');
            }
        });

        Schema::table('detalle_ventas', function (Blueprint $table) {
            if (! $this->indexExists('detalle_ventas', 'detalle_ventas_venta_producto_idx')) {
                $table->index(['venta_id', 'producto_id'], 'detalle_ventas_venta_producto_idx');
            }
        });

        Schema::table('cobranzas', function (Blueprint $table) {
            if (! $this->indexExists('cobranzas', 'cobranzas_fecha_venta_idx')) {
                $table->index(['fecha', 'venta_id'], 'cobranzas_fecha_venta_idx');
            }
        });

        Schema::table('ruta_cliente_programaciones', function (Blueprint $table) {
            if (! $this->indexExists('ruta_cliente_programaciones', 'rcp_ruta_estado_fecha_idx')) {
                $table->index(['ruta_venta_id', 'estado', 'programado_para'], 'rcp_ruta_estado_fecha_idx');
            }
            if (! $this->indexExists('ruta_cliente_programaciones', 'rcp_vendedor_estado_fecha_idx')) {
                $table->index(['vendedor_id', 'estado', 'programado_para'], 'rcp_vendedor_estado_fecha_idx');
            }
        });
    }

    private function dropOperationalIndexes(): void
    {
        $drops = [
            ['clientes', 'clientes_estado_nombre_idx'],
            ['clientes', 'clientes_ruta_estado_idx'],
            ['proveedores', 'proveedores_estado_nombre_idx'],
            ['compras', 'compras_estado_fecha_idx'],
            ['compras', 'compras_proveedor_fecha_idx'],
            ['compras', 'compras_almacen_fecha_idx'],
            ['ventas', 'ventas_estado_fecha_idx'],
            ['ventas', 'ventas_vendedor_fecha_idx'],
            ['ventas', 'ventas_cliente_estado_idx'],
            ['ventas', 'ventas_tipo_estado_fecha_idx'],
            ['detalle_compras', 'detalle_compras_compra_producto_idx'],
            ['detalle_ventas', 'detalle_ventas_venta_producto_idx'],
            ['cobranzas', 'cobranzas_fecha_venta_idx'],
            ['ruta_cliente_programaciones', 'rcp_ruta_estado_fecha_idx'],
            ['ruta_cliente_programaciones', 'rcp_vendedor_estado_fecha_idx'],
        ];

        foreach ($drops as [$tableName, $indexName]) {
            if (! $this->indexExists($tableName, $indexName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($indexName) {
                $table->dropIndex($indexName);
            });
        }
    }

    private function indexExists(string $table, string $indexName): bool
    {
        $database = DB::getDatabaseName();

        $result = DB::select(
            'SELECT COUNT(*) AS total
             FROM information_schema.statistics
             WHERE table_schema = ? AND table_name = ? AND index_name = ?',
            [$database, $table, $indexName]
        );

        return (int) ($result[0]->total ?? 0) > 0;
    }
};
