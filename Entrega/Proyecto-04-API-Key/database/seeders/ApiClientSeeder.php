<?php

namespace Database\Seeders;

use App\Models\ApiClient;
use Illuminate\Database\Seeder;

class ApiClientSeeder extends Seeder
{
    public function run(): void
    {
        $clientsToSeed = [
            [
                'name' => 'Portal Estudiantil Web',
                'description' => 'Aplicacion web institucional que consulta catalogo de materias y matriculas.',
                'active' => true,
            ],
            [
                'name' => 'Servicio de Horarios',
                'description' => 'Microservicio interno de sincronizacion de cupos y materias.',
                'active' => true,
            ],
            [
                'name' => 'Integracion Legacy Desactivada',
                'description' => 'Cliente de prueba en estado inactivo para validar rechazo 403.',
                'active' => false,
            ],
        ];

        $generated = [];

        foreach ($clientsToSeed as $item) {
            if (ApiClient::where('name', $item['name'])->exists()) {
                continue;
            }

            $result = ApiClient::createWithKey(
                name: $item['name'],
                description: $item['description'],
                active: $item['active'],
            );

            $generated[] = [
                'id' => $result['client']->id,
                'name' => $result['client']->name,
                'active' => $result['client']->active ? 'SI' : 'NO',
                'plain_key' => $result['plain_key'],
            ];
        }

        if ($this->command && count($generated) > 0) {
            $this->command->warn('=== API KEYS GENERADAS (SE MUESTRAN UNA SOLA VEZ) ===');
            $this->command->table(['ID', 'Aplicacion', 'Activa', 'API Key (guardar ahora)'], $generated);
            $this->command->info('Las llaves se almacenan unicamente como hash SHA-256 en la tabla api_clients.');
        }
    }
}
