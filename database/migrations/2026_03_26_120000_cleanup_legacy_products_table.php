<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const LEGACY_MIGRATION = '2026_02_26_000001_create_products_table';

    public function up(): void
    {
        if (Schema::hasTable('products')) {
            Schema::drop('products');
        }

        DB::table('migrations')
            ->where('migration', self::LEGACY_MIGRATION)
            ->delete();
    }

    public function down(): void
    {
        if (! Schema::hasTable('products')) {
            Schema::create('products', function (Blueprint $table) {
                $table->id();
                $table->string('codigo')->unique();
                $table->string('name');
                $table->text('description')->nullable();
                $table->decimal('purchase_price', 10, 2)->default(0);
                $table->decimal('sale_price', 10, 2)->default(0);
                $table->decimal('stock', 12, 2)->default(0);
                $table->string('unit', 20)->default('UND');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        $exists = DB::table('migrations')
            ->where('migration', self::LEGACY_MIGRATION)
            ->exists();

        if (! $exists) {
            $batch = (int) (DB::table('migrations')->max('batch') ?? 0);

            DB::table('migrations')->insert([
                'migration' => self::LEGACY_MIGRATION,
                'batch' => max(1, $batch),
            ]);
        }
    }
};
