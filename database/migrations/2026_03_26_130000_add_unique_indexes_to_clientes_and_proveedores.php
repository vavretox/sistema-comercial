<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            if (! $this->indexExists('clientes', 'clientes_ci_unique')) {
                $table->unique('ci', 'clientes_ci_unique');
            }
            if (! $this->indexExists('clientes', 'clientes_nit_unique')) {
                $table->unique('nit', 'clientes_nit_unique');
            }
            if (! $this->indexExists('clientes', 'clientes_nit_ci_unique')) {
                $table->unique('nit_ci', 'clientes_nit_ci_unique');
            }
            if (! $this->indexExists('clientes', 'clientes_email_unique')) {
                $table->unique('email', 'clientes_email_unique');
            }
        });

        Schema::table('proveedores', function (Blueprint $table) {
            if (! $this->indexExists('proveedores', 'proveedores_nit_unique')) {
                $table->unique('nit', 'proveedores_nit_unique');
            }
            if (! $this->indexExists('proveedores', 'proveedores_email_unique')) {
                $table->unique('email', 'proveedores_email_unique');
            }
        });
    }

    public function down(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            if ($this->indexExists('clientes', 'clientes_ci_unique')) {
                $table->dropUnique('clientes_ci_unique');
            }
            if ($this->indexExists('clientes', 'clientes_nit_unique')) {
                $table->dropUnique('clientes_nit_unique');
            }
            if ($this->indexExists('clientes', 'clientes_nit_ci_unique')) {
                $table->dropUnique('clientes_nit_ci_unique');
            }
            if ($this->indexExists('clientes', 'clientes_email_unique')) {
                $table->dropUnique('clientes_email_unique');
            }
        });

        Schema::table('proveedores', function (Blueprint $table) {
            if ($this->indexExists('proveedores', 'proveedores_nit_unique')) {
                $table->dropUnique('proveedores_nit_unique');
            }
            if ($this->indexExists('proveedores', 'proveedores_email_unique')) {
                $table->dropUnique('proveedores_email_unique');
            }
        });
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
