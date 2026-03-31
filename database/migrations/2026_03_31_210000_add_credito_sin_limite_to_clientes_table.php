<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            if (! Schema::hasColumn('clientes', 'credito_sin_limite')) {
                $table->boolean('credito_sin_limite')->default(false)->after('limite_credito');
            }
        });
    }

    public function down(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            if (Schema::hasColumn('clientes', 'credito_sin_limite')) {
                $table->dropColumn('credito_sin_limite');
            }
        });
    }
};
