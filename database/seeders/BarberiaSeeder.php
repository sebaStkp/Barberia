<?php

namespace Database\Seeders;

use App\Models\HorarioAtencion;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class BarberiaSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@barberia.com'],
            [
                'name' => 'Administrador',
                'password' => Hash::make('password123'),
                'email_verified_at' => now(),
            ]
        );

        // 2. Crear 2 Barberos (solo campos nativos de users)
        $barbero1 = User::firstOrCreate(
            ['email' => 'carlos@barberia.com'],
            [
                'name' => 'Carlos Mendoza',
                'password' => Hash::make('password123'),
                'email_verified_at' => now(),
            ]
        );

        $barbero2 = User::firstOrCreate(
            ['email' => 'lucas@barberia.com'],
            [
                'name' => 'Lucas Silveira',
                'password' => Hash::make('password123'),
                'email_verified_at' => now(),
            ]
        );

        // 3. Crear Servicios
        $corte = Servicio::firstOrCreate(
            ['nombre' => 'Corte Clásico'],
            [
                'descripcion' => 'Corte a tijera o máquina con perfilado y lavado.',
                'duracion_minutos' => 30,
                'precio' => 35.00,
                'activo' => true,
            ]
        );

        $barba = Servicio::firstOrCreate(
            ['nombre' => 'Afeitado y Perfilado de Barba'],
            [
                'descripcion' => 'Arreglo con toalla caliente, navaja y bálsamo.',
                'duracion_minutos' => 20,
                'precio' => 25.00,
                'activo' => true,
            ]
        );

        $combo = Servicio::firstOrCreate(
            ['nombre' => 'Combo Corte + Barba'],
            [
                'descripcion' => 'Servicio integral completo de cabello y barba.',
                'duracion_minutos' => 50,
                'precio' => 50.00,
                'activo' => true,
            ]
        );

        // 4. Asignar servicios a los barberos
        $barbero1->servicios()->syncWithoutDetaching([$corte->id, $barba->id, $combo->id]);
        $barbero2->servicios()->syncWithoutDetaching([$corte->id, $barba->id]);

        // 5. Configurar horarios de atención semanales (Lunes a Sábado: 1 a 6)
        $barberos = [$barbero1, $barbero2];

        foreach ($barberos as $barbero) {
            for ($dia = 1; $dia <= 6; $dia++) {
                HorarioAtencion::firstOrCreate(
                    [
                        'barbero_id' => $barbero->id,
                        'dia_semana' => $dia,
                    ],
                    [
                        'hora_apertura' => '09:00:00',
                        'hora_cierre' => '19:00:00',
                        'inicio_almuerzo' => '13:00:00',
                        'fin_almuerzo' => '14:00:00',
                    ]
                );
            }

            // Domingo descanso (0)
            HorarioAtencion::firstOrCreate(
                [
                    'barbero_id' => $barbero->id,
                    'dia_semana' => 0,
                ],
                [
                    'hora_apertura' => '09:00:00',
                    'hora_cierre' => '13:00:00',
                ]
            );
        }
    }
}