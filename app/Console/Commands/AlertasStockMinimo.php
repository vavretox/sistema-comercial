<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class AlertasStockMinimo extends Command
{
    protected $signature = 'alertas:stock-minimo';
    protected $description = 'Genera alertas de productos bajo stock minimo';

    public function handle(): int
    {
        $this->info('Pendiente de implementar.');
        return self::SUCCESS;
    }
}
