<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Pengaman: tes hanya boleh berjalan di SQLite memori. Dicek sebelum RefreshDatabase
     * bekerja, supaya db_alumnimap tidak pernah tersentuh (misalnya karena config ter-cache).
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();
        $koneksi = $app['config']->get('database.default');
        $database = $app['config']->get("database.connections.{$koneksi}.database");

        if ($koneksi !== 'sqlite' || $database !== ':memory:') {
            throw new RuntimeException("Tes dihentikan: database tes harus SQLite :memory:, bukan {$koneksi} ({$database}). Jalankan php artisan config:clear.");
        }

        return $app;
    }
}
