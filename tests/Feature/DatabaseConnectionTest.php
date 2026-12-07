<?php

namespace Tests\Feature;

use App\Models\Produk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseConnectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_tests_use_in_memory_sqlite_database(): void
    {
        $connection = DB::connection();

        $this->assertSame('sqlite', $connection->getDriverName());
        $this->assertSame(':memory:', $connection->getDatabaseName());
    }

    public function test_migrations_create_application_tables(): void
    {
        $this->assertTrue(Schema::hasTable('produks'));
        $this->assertTrue(Schema::hasColumns('produks', ['nama_produk', 'deskripsi', 'harga', 'stok', 'gambar', 'deleted_at']));
    }

    public function test_produk_can_be_written_and_read_back(): void
    {
        $produk = Produk::factory()->create(['nama_produk' => 'Kopi Susu']);

        $this->assertModelExists($produk);
        $this->assertSame('Kopi Susu', Produk::find($produk->id)->nama_produk);
    }
}
