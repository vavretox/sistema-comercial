<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class AlertasVencimiento extends Command
{
    protected $signature = 'alertas:vencimiento {--dias=30}';
    protected $description = 'Genera alertas de lotes por vencer';

    public function handle(): int
    {
        $this->info('Pendiente de implementar.');
        return self::SUCCESS;
    }
}
