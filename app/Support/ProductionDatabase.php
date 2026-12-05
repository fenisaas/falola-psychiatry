<?php

namespace App\Support;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Throwable;

final class ProductionDatabase
{
    public function connection(): Connection
    {
        if (config('database.default') !== 'mysql') {
            throw new ReleaseFailure('Set DB_CONNECTION=mysql explicitly in Easypanel.');
        }

        $mysql = config('database.connections.mysql');
        if (($mysql['url'] ?? '') !== '') {
            throw new ReleaseFailure('Remove DB_URL in Easypanel. It can override the individual MySQL settings.');
        }

        if (($mysql['unix_socket'] ?? '') !== '') {
            throw new ReleaseFailure('Remove DB_SOCKET and use the internal Easypanel MySQL host and port.');
        }

        $required = ['host' => 'DB_HOST', 'port' => 'DB_PORT', 'database' => 'DB_DATABASE', 'username' => 'DB_USERNAME', 'password' => 'DB_PASSWORD'];
        $missing = array_values(array_filter($required, fn (string $key): bool => blank($mysql[$key] ?? null), ARRAY_FILTER_USE_KEY));
        if ($missing !== []) {
            throw new ReleaseFailure('Set '.implode(', ', $missing).' in Easypanel.');
        }

        if (filter_var($mysql['port'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]) === false) {
            throw new ReleaseFailure('Set DB_PORT to a valid MySQL TCP port.');
        }

        foreach (['session.connection' => 'SESSION_CONNECTION', 'cache.stores.database.connection' => 'DB_CACHE_CONNECTION', 'cache.stores.database.lock_connection' => 'DB_CACHE_LOCK_CONNECTION'] as $key => $variable) {
            if (filled(config($key)) && config($key) !== 'mysql') {
                throw new ReleaseFailure("Set {$variable} to mysql or leave it unset.");
            }
        }

        try {
            $connection = DB::connection();
        } catch (Throwable) {
            throw new ReleaseFailure('Laravel could not resolve the production MySQL connection. Check the database configuration.');
        }

        if ($connection->getDriverName() !== 'mysql') {
            throw new ReleaseFailure('The effective production database driver must be MySQL. Check the database configuration.');
        }

        if (! extension_loaded('pdo_mysql')) {
            throw new ReleaseFailure('The production PHP image must include PDO MySQL.');
        }

        return $connection;
    }
}
