<?php

namespace App\Console\Commands;

use App\Models\Inventario\Producto;
use Illuminate\Console\Command;

class NormalizarPresentacionesBase extends Command
{
    protected $signature = 'productos:normalizar-presentaciones-base {--solo-invalidos : Procesa solo productos sin base valida}';

    protected $description = 'Asegura que todos los productos tengan una presentacion base activa y valida.';

    public function handle(): int
    {
        $soloInvalidos = (bool) $this->option('solo-invalidos');

        $query = Producto::query()->with('presentaciones');
        if ($soloInvalidos) {
            $query->where(function ($q) {
                $q->whereDoesntHave('presentaciones')
                    ->orWhereDoesntHave('presentaciones', function ($sub) {
                        $sub->where('es_base', true)
                            ->where('activo', true)
                            ->where('factor_unidades', '>', 0);
                    });
            });
        }

        $productos = $query->get();
        if ($productos->isEmpty()) {
            $this->info('No hay productos para normalizar.');
            return self::SUCCESS;
        }

        $creadas = 0;
        $actualizadas = 0;

        $bar = $this->output->createProgressBar($productos->count());
        $bar->start();

        foreach ($productos as $producto) {
            $resultado = $producto->ensurePresentacionBase();
            if ($resultado['created'] ?? false) {
                $creadas++;
            }
            if ($resultado['updated'] ?? false) {
                $actualizadas++;
            }
            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);
        $this->info("Normalizacion completada. Creadas: {$creadas}. Actualizadas: {$actualizadas}.");

        return self::SUCCESS;
    }
}
