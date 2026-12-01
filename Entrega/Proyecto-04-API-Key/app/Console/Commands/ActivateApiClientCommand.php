<?php

namespace App\Console\Commands;

use App\Models\ApiClient;
use Illuminate\Console\Command;

class ActivateApiClientCommand extends Command
{
    protected $signature = 'api-client:activate {id : ID del cliente API a reactivar}';

    protected $description = 'Reactiva un cliente API previamente desactivado';

    public function handle(): int
    {
        $client = ApiClient::find($this->argument('id'));

        if (! $client) {
            $this->error('No se encontro un cliente API con ese ID.');

            return self::FAILURE;
        }

        $client->update(['active' => true]);
        $this->info("Cliente '{$client->name}' (ID {$client->id}) activado correctamente.");

        return self::SUCCESS;
    }
}
