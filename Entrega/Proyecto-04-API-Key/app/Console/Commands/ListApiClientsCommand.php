<?php

namespace App\Console\Commands;

use App\Models\ApiClient;
use Illuminate\Console\Command;

class ListApiClientsCommand extends Command
{
    protected $signature = 'api-client:list';

    protected $description = 'Lista las aplicaciones consumidoras registradas sin exponer sus API Keys ni hashes';

    public function handle(): int
    {
        $clients = ApiClient::orderBy('id')->get();

        if ($clients->isEmpty()) {
            $this->info('No hay clientes API registrados.');

            return self::SUCCESS;
        }

        $rows = $clients->map(fn (ApiClient $client): array => [
            $client->id,
            $client->name,
            $client->key_prefix.'...',
            $client->active ? 'Activa' : 'Desactivada',
            $client->last_used_at?->toDateTimeString() ?? 'Nunca',
            $client->created_at?->toDateTimeString() ?? '-',
        ])->all();

        $this->table(['ID', 'Aplicacion', 'Prefijo', 'Estado', 'Ultimo uso', 'Creada'], $rows);

        return self::SUCCESS;
    }
}
