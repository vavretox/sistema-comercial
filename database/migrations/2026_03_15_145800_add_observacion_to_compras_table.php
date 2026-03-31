<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('compras', 'observacion')) {
            return;
        }

        Schema::table('compras', function (Blueprint $table) {
            $table->text('observacion')->nullable()->after('total');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('compras', 'observacion')) {
            return;
        }

        Schema::table('compras', function (Blueprint $table) {
            $table->dropColumn('observacion');
        });
    }
};
