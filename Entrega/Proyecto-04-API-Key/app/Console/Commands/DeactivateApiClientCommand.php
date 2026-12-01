<?php

namespace App\Console\Commands;

use App\Models\ApiClient;
use Illuminate\Console\Command;

class DeactivateApiClientCommand extends Command
{
    protected $signature = 'api-client:deactivate {id : ID del cliente API a desactivar}';

    protected $description = 'Desactiva un cliente API para revocar inmediatamente el acceso de su API Key';

    public function handle(): int
    {
        $client = ApiClient::find($this->argument('id'));

        if (! $client) {
            $this->error('No se encontro un cliente API con ese ID.');

            return self::FAILURE;
        }

        if (! $client->active) {
            $this->warn("El cliente '{$client->name}' (ID {$client->id}) ya estaba desactivado.");

            return self::SUCCESS;
        }

        $client->update(['active' => false]);
        $this->info("Cliente '{$client->name}' (ID {$client->id}) desactivado correctamente.");

        return self::SUCCESS;
    }
}
