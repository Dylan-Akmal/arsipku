<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    private function kategoriBawaan(string $nama): Category
    {
        return Category::create(['user_id' => null, 'name' => $nama]);
    }

    private function kategoriMilik(User $user, string $nama): Category
    {
        return Category::create(['user_id' => $user->id, 'name' => $nama]);
    }

    public function test_daftar_memuat_kategori_bawaan_dan_kategori_sendiri(): void
    {
        $user = User::factory()->create();
        $this->kategoriBawaan('Identitas');
        $this->kategoriMilik($user, 'Kendaraan');

        Sanctum::actingAs($user);

        $this->getJson('/api/categories')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure(['data' => [['id', 'name', 'icon', 'is_default']]]);
    }

    public function test_daftar_tidak_memuat_kategori_milik_pengguna_lain(): void
    {
        $user = User::factory()->create();
        $orangLain = User::factory()->create();
        $this->kategoriMilik($user, 'Kendaraan');
        $this->kategoriMilik($orangLain, 'Rahasia Orang Lain');

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/categories')->assertOk();

        $this->assertSame(['Kendaraan'], array_column($response->json('data'), 'name'));
    }

    public function test_daftar_menaruh_kategori_bawaan_lebih_dulu(): void
    {
        $user = User::factory()->create();
        // Nama sengaja dibalik urutannya agar yang diuji benar-benar aturan bawaan-dulu
        $this->kategoriBawaan('Zzz Bawaan');
        $this->kategoriMilik($user, 'Aaa Milik Sendiri');

        Sanctum::actingAs($user);

        $this->getJson('/api/categories')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Zzz Bawaan')
            ->assertJsonPath('data.0.is_default', true)
            ->assertJsonPath('data.1.is_default', false);
    }

    public function test_menambah_kategori_milik_sendiri(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/categories', ['name' => 'Kendaraan', 'icon' => 'car'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Kendaraan')
            ->assertJsonPath('data.is_default', false);

        $this->assertDatabaseHas('categories', [
            'user_id' => $user->id,
            'name' => 'Kendaraan',
        ]);
    }

    public function test_menambah_kategori_menolak_nama_kosong(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/categories', ['name' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');
    }

    public function test_menambah_kategori_menolak_nama_yang_sama_dengan_kategori_bawaan(): void
    {
        $user = User::factory()->create();
        $this->kategoriBawaan('Identitas');

        Sanctum::actingAs($user);

        $this->postJson('/api/categories', ['name' => 'Identitas'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');
    }

    public function test_menambah_kategori_menolak_nama_yang_sudah_dipakai_sendiri(): void
    {
        $user = User::factory()->create();
        $this->kategoriMilik($user, 'Kendaraan');

        Sanctum::actingAs($user);

        $this->postJson('/api/categories', ['name' => 'Kendaraan'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');
    }

    public function test_nama_kategori_boleh_sama_dengan_milik_pengguna_lain(): void
    {
        $user = User::factory()->create();
        $orangLain = User::factory()->create();
        $this->kategoriMilik($orangLain, 'Kendaraan');

        Sanctum::actingAs($user);

        $this->postJson('/api/categories', ['name' => 'Kendaraan'])->assertCreated();

        $this->assertDatabaseCount('categories', 2);
    }

    public function test_mengubah_kategori_sendiri(): void
    {
        $user = User::factory()->create();
        $kategori = $this->kategoriMilik($user, 'Kendaraan');

        Sanctum::actingAs($user);

        $this->putJson("/api/categories/{$kategori->id}", ['name' => 'Kendaraan Pribadi'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Kendaraan Pribadi');

        $this->assertDatabaseHas('categories', [
            'id' => $kategori->id,
            'name' => 'Kendaraan Pribadi',
        ]);
    }

    public function test_tidak_bisa_mengubah_kategori_milik_pengguna_lain(): void
    {
        $user = User::factory()->create();
        $orangLain = User::factory()->create();
        $kategori = $this->kategoriMilik($orangLain, 'Rahasia Orang Lain');

        Sanctum::actingAs($user);

        $this->putJson("/api/categories/{$kategori->id}", ['name' => 'Dibajak'])
            ->assertForbidden();

        $this->assertDatabaseHas('categories', [
            'id' => $kategori->id,
            'name' => 'Rahasia Orang Lain',
        ]);
    }

    public function test_tidak_bisa_mengubah_kategori_bawaan(): void
    {
        $kategori = $this->kategoriBawaan('Identitas');

        Sanctum::actingAs(User::factory()->create());

        $this->putJson("/api/categories/{$kategori->id}", ['name' => 'Diubah'])
            ->assertForbidden();
    }

    public function test_menghapus_kategori_sendiri(): void
    {
        $user = User::factory()->create();
        $kategori = $this->kategoriMilik($user, 'Kendaraan');

        Sanctum::actingAs($user);

        $this->deleteJson("/api/categories/{$kategori->id}")->assertOk();

        $this->assertDatabaseMissing('categories', ['id' => $kategori->id]);
    }

    public function test_tidak_bisa_menghapus_kategori_milik_pengguna_lain(): void
    {
        $user = User::factory()->create();
        $orangLain = User::factory()->create();
        $kategori = $this->kategoriMilik($orangLain, 'Rahasia Orang Lain');

        Sanctum::actingAs($user);

        $this->deleteJson("/api/categories/{$kategori->id}")->assertForbidden();

        $this->assertDatabaseHas('categories', ['id' => $kategori->id]);
    }

    public function test_tidak_bisa_menghapus_kategori_bawaan(): void
    {
        $kategori = $this->kategoriBawaan('Identitas');

        Sanctum::actingAs(User::factory()->create());

        $this->deleteJson("/api/categories/{$kategori->id}")->assertForbidden();

        $this->assertDatabaseHas('categories', ['id' => $kategori->id]);
    }

    public function test_endpoint_kategori_menolak_permintaan_tanpa_token(): void
    {
        $this->getJson('/api/categories')->assertUnauthorized();
        $this->postJson('/api/categories', ['name' => 'Kendaraan'])->assertUnauthorized();
    }
}