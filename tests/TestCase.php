<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /** RefreshDatabase çalışmadan önce, testlerin gerçek veritabanına bağlanmadığından emin olur. */
    public function createApplication()
    {
        $app = parent::createApplication();

        $connection = config('database.default');
        if ($connection !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            throw new RuntimeException("Testler yalnızca bellekteki SQLite ile çalışır; '{$connection}' bağlantısı reddedildi.");
        }

        return $app;
    }
}
