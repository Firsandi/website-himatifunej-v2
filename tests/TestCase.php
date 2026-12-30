<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUpTraits()
    {
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            throw new RuntimeException(
                'ABORTED: PHPUnit dilarang keras berjalan di koneksi database non-SQLite (:memory:). Koneksi terdeteksi: '.(string) config('database.default')
            );
        }

        return parent::setUpTraits();
    }
}
