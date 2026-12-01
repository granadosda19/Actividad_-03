<?php

namespace App\Console\Commands;

use App\Models\ApiClient;
use Illuminate\Console\Command;

class CreateApiClientCommand extends Command
{
    protected $signature = 'api-client:create
                            {name : Nombre unico de la aplicacion consumidora}
                            {--description= : Descripcion opcional de la aplicacion}
                            {--inactive : Crear el cliente en estado inactivo}';

    protected $description = 'Registra una aplicacion consumidora y genera una API Key aleatoria (mostrada una sola vez)';

    public function handle(): int
    {
        $name = trim((string) $this->argument('name'));

        if (ApiClient::where('name', $name)->exists()) {
            $this->error("Ya existe un cliente API registrado con el nombre '{$name}'.");

            return self::FAILURE;
        }

        $result = ApiClient::createWithKey(
            name: $name,
            description: $this->option('description') ?: null,
            active: ! (bool) $this->option('inactive'),
        );

        /** @var ApiClient $client */
        $client = $result['client'];

        $this->info('Cliente API creado correctamente.');
        $this->table(
            ['ID', 'Aplicacion', 'Prefijo', 'Activa'],
            [[$client->id, $client->name, $client->key_prefix.'...', $client->active ? 'SI' : 'NO']]
        );
        $this->warn('API Key (se muestra una sola vez, guardela en un gestor de secretos):');
        $this->line($result['plain_key']);

        return self::SUCCESS;
    }
}
