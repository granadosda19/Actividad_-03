<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ApiClient extends Model
{
    use HasFactory;

    protected $table = 'api_clients';

    protected $fillable = [
        'name',
        'description',
        'key_prefix',
        'key_hash',
        'active',
        'last_used_at',
    ];

    /**
     * Nunca exponer el hash de la API Key en serializaciones JSON.
     *
     * @var list<string>
     */
    protected $hidden = [
        'key_hash',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'last_used_at' => 'datetime',
        ];
    }

    /**
     * Genera una API Key criptograficamente segura.
     */
    public static function generatePlainKey(): string
    {
        return 'ak_live_'.bin2hex(random_bytes(24));
    }

    /**
     * Calcula el hash SHA-256 de la API Key para almacenamiento seguro.
     */
    public static function hashKey(string $plainKey): string
    {
        return hash('sha256', $plainKey);
    }

    /**
     * Extrae un prefijo no secreto para identificar la llave en listados.
     */
    public static function extractPrefix(string $plainKey): string
    {
        return substr($plainKey, 0, 12);
    }

    /**
     * Crea un cliente API almacenando unicamente el hash y devuelve la llave
     * en texto plano una sola vez para ser entregada al administrador.
     *
     * @return array{client: self, plain_key: string}
     */
    public static function createWithKey(
        string $name,
        ?string $description = null,
        bool $active = true,
        ?string $plainKey = null,
    ): array {
        $key = $plainKey ?? self::generatePlainKey();

        $client = self::create([
            'name' => $name,
            'description' => $description,
            'key_prefix' => self::extractPrefix($key),
            'key_hash' => self::hashKey($key),
            'active' => $active,
        ]);

        return [
            'client' => $client,
            'plain_key' => $key,
        ];
    }

    /**
     * Busca un cliente a partir de la API Key enviada en el header
     * utilizando comparacion en tiempo constante.
     */
    public static function findByPlainKey(string $plainKey): ?self
    {
        $hash = self::hashKey($plainKey);
        $client = self::where('key_hash', $hash)->first();

        if (! $client || ! hash_equals($client->key_hash, $hash)) {
            return null;
        }

        return $client;
    }
}
