<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesPermisosSeeder::class,
            PlanCuentasSeeder::class,
            ConfiguracionSeeder::class,
            AdminUserSeeder::class,
            DatosEjemploSeeder::class,
            RutaPlanificacionDemoSeeder::class,
        ]);
    }
}
