<?php

namespace Tests\Feature;

use App\Models\Produk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\Fluent\AssertableJson;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProduksTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic feature test example.
     */
    public function test_example(): void
    {
        $response = $this->get('/produks');

        $response->assertStatus(302);
    }

    public function test_produk_index(): void
    {
        Produk::factory()->count(20)->create();

        $response = $this->getJson('/api/produks');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 15)
            ->assertJsonPath('meta.total', 20)
            ->assertJsonPath('meta.last_page', 2);
    }

    public function test_produk_index_halaman_2(): void
    {
        Produk::factory()->count(20)->create();

        $response = $this->getJson('/api/produks?page=2');

        $response->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.current_page', 2);
    }

    public function test_produk_index_menggunakan_format_resource(): void
    {
        Produk::factory()->create([
            'harga' => 15000,
            'stok' => 10,
        ]);

        $response = $this->getJson('/api/produks');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.harga', 'Rp.15.000')
            ->assertJsonPath('data.0.stok', 10)
            ->assertJsonMissing(['jumlah_stok']);
    }

    public function test_produk_create(): void
    {
        $payload = [
            'nama_produk' => 'Kopi Susu',
            'deskripsi' => 'Kopi dengan susu',
            'harga' => 15000,
            'stok' => 10,
        ];

        $response = $this->postJson('/api/produks', $payload);

        $response->assertCreated();
    }

    /**
     * Input melalui web form (POST biasa, bukan API/JSON).
     */
    private function validPayload(): array
    {
        return [
            'nama_produk' => 'Kopi Susu',
            'deskripsi' => 'Kopi dengan susu',
            'harga' => 15000,
            'stok' => 10,
        ];
    }

    public function test_halaman_form_create_tampil_untuk_user_login(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/produks/create');

        $response->assertOk()
            ->assertViewIs('barang.create');
    }

    public function test_guest_diredirect_ke_login_saat_buka_form_create(): void
    {
        $response = $this->get('/produks/create');

        $response->assertRedirect('/login');
    }

    public function test_guest_submit_form_diredirect_ke_login_dan_data_tidak_tersimpan(): void
    {
        $response = $this->post('/produks/store', $this->validPayload());

        $response->assertRedirect('/login');
        $this->assertDatabaseCount('produks', 0);
    }

    public function test_input_valid_melalui_form_tersimpan_ke_database(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/produks/store', $this->validPayload());

        $response->assertRedirect('/produks')
            ->assertSessionHas('success', 'Data berhasil ditambah');

        $this->assertDatabaseHas('produks', [
            'nama_produk' => 'Kopi Susu',
            'deskripsi' => 'Kopi dengan susu',
            'harga' => 15000,
            'stok' => 10,
        ]);
    }

    public function test_input_kosong_melalui_form_ditolan_dan_kembali_ke_form(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->post('/produks/store', [
                'nama_produk' => '',
                'deskripsi' => '',
                'harga' => '',
                'stok' => '',
            ]);

        $response->assertRedirect('/produks/create')
            ->assertSessionHasErrors(['nama_produk', 'deskripsi', 'harga', 'stok']);

        $this->assertDatabaseCount('produks', 0);
    }

    public static function inputTidakValidProvider(): array
    {
        return [
            'nama kurang dari 3 karakter' => ['nama_produk', ['nama_produk' => 'AB']],
            'deskripsi kurang dari 10 karakter' => ['deskripsi', ['deskripsi' => 'Pendek']],
            'harga bukan angka' => ['harga', ['harga' => 'bukan angka']],
            'stok bukan angka' => ['stok', ['stok' => 'banyak']],
        ];
    }

    #[DataProvider('inputTidakValidProvider')]
    public function test_input_tidak_valid_ditolan_dan_kembali_ke_form(string $fieldError, array $override): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->post('/produks/store', array_merge($this->validPayload(), $override));

        $response->assertRedirect('/produks/create')
            ->assertSessionHasErrors($fieldError)
            ->assertSessionHasInput($fieldError, $override[$fieldError]);

        $this->assertDatabaseCount('produks', 0);
    }

    /**
     * Update produk melalui API (PUT /api/produks/{id}).
     */
    public function test_api_update_produk_valid_tersimpan_ke_database(): void
    {
        $produk = Produk::factory()->create();

        $response = $this->putJson("/api/produks/{$produk->id}", [
            'nama_produk' => 'Kopi Susu Gula Aren',
            'harga' => 18000,
            'stok' => 25,
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Data berhasil diubah')
            ->assertJsonPath('data.nama_produk', 'Kopi Susu Gula Aren');

        $this->assertDatabaseHas('produks', [
            'id' => $produk->id,
            'nama_produk' => 'Kopi Susu Gula Aren',
            'harga' => 18000,
            'stok' => 25,
            // field yang tidak ikut payload tidak boleh ikut terubah
            'deskripsi' => $produk->deskripsi,
        ]);
    }

    public function test_api_update_produk_tidak_ditemukan_mengembalikan_404(): void
    {
        $response = $this->putJson('/api/produks/999', [
            'nama_produk' => 'Kopi Susu Gula Aren',
            'harga' => 18000,
            'stok' => 25,
        ]);

        $response->assertNotFound()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Produk tidak ditemukan');

        $this->assertDatabaseCount('produks', 0);
    }

    public function test_api_update_produk_yang_sudah_dihapus_mengembalikan_404(): void
    {
        $produk = Produk::factory()->create();
        $produk->delete();

        $response = $this->putJson("/api/produks/{$produk->id}", [
            'nama_produk' => 'Kopi Susu Gula Aren',
            'harga' => 18000,
            'stok' => 25,
        ]);

        $response->assertNotFound()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Produk tidak ditemukan');

        $this->assertSoftDeleted('produks', ['id' => $produk->id]);
    }

    public function test_api_update_produk_payload_kosong_ditolan_dengan_422(): void
    {
        $produk = Produk::factory()->create();

        $response = $this->putJson("/api/produks/{$produk->id}", []);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Silahkan isi semua field')
            ->assertJson(function (AssertableJson $json) {
                $json->has('data.nama_produk')
                    ->has('data.harga')
                    ->has('data.stok')
                    ->etc();
            });

        $this->assertDatabaseHas('produks', [
            'id' => $produk->id,
            'nama_produk' => $produk->nama_produk,
            'harga' => $produk->harga,
            'stok' => $produk->stok,
        ]);
    }

    public static function apiUpdateInputTidakValidProvider(): array
    {
        $valid = [
            'nama_produk' => 'Kopi Susu Gula Aren',
            'harga' => 18000,
            'stok' => 25,
        ];

        return [
            'nama kurang dari 3 karakter' => [
                array_merge($valid, ['nama_produk' => 'AB']), ['nama_produk'],
            ],
            'harga bukan angka' => [
                array_merge($valid, ['harga' => 'bukan angka']), ['harga'],
            ],
            'stok bukan angka' => [
                array_merge($valid, ['stok' => 'banyak']), ['stok'],
            ],
        ];
    }

    #[DataProvider('apiUpdateInputTidakValidProvider')]
    public function test_api_update_produk_input_tidak_valid_ditolan_dengan_422(array $payload, array $fieldErrors): void
    {
        $produk = Produk::factory()->create([
            'harga' => 15000,
            'stok' => 10,
        ]);

        $response = $this->putJson("/api/produks/{$produk->id}", $payload);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJson(function (AssertableJson $json) use ($fieldErrors) {
                $json->has('data.' . $fieldErrors[0])
                    ->etc();
            });

        $this->assertDatabaseHas('produks', [
            'id' => $produk->id,
            'harga' => 15000,
            'stok' => 10,
        ]);
    }
}
