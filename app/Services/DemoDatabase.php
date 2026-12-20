<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use LogicException;

final class DemoDatabase
{
    public static function assertIsolated(): void
    {
        $database = config('database.connections.sqlite.database');
        $expected = storage_path('app/private/demo/ecocycle-demo.sqlite');

        if (! app()->environment('demo') || config('demo.enabled') !== true
            || config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.url')
            || ! is_string($database) || ! is_file($expected)
            || is_link($expected) || is_link(dirname($expected))
            || realpath($database) !== realpath($expected)) {
            throw new LogicException('Demo operations require the dedicated local SQLite database.');
        }

        $connection = DB::connection();
        if ($connection->getDriverName() !== 'sqlite') {
            throw new LogicException('Demo database driver must be SQLite.');
        }

        $databases = $connection->select('PRAGMA database_list');
        $main = collect($databases)->firstWhere('name', 'main');
        if ($main === null || realpath($main->file) !== realpath($expected)) {
            throw new LogicException('The active SQLite connection does not match the demo file.');
        }
    }
}
