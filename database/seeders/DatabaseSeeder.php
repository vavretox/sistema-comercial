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
            UsuariosBaseSeeder::class,
        ]);

        if (app()->environment(['local', 'testing'])) {
            $this->call([
                DatosEjemploSeeder::class,
                RutaPlanificacionDemoSeeder::class,
            ]);
        }
    }
}
