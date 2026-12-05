<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DocumentSummaryTest extends TestCase
{
    use RefreshDatabase;

    private function kategoriBawaan(string $nama = 'Identitas'): Category
    {
        return Category::create(['user_id' => null, 'name' => $nama]);
    }

    private function buatDokumen(User $user, Category $kategori, array $ubahan = []): Document
    {
        return Document::create(array_merge([
            'user_id' => $user->id,
            'category_id' => $kategori->id,
            'title' => 'Dokumen',
            'status' => 'active',
        ], $ubahan));
    }

    public function test_ringkasan_menghitung_setiap_status_masa_berlaku(): void
    {
        $user = User::factory()->create();
        $kategori = $this->kategoriBawaan();

        $this->buatDokumen($user, $kategori, ['title' => 'Sudah Lewat', 'expiry_date' => today()->subDay()->toDateString()]);
        $this->buatDokumen($user, $kategori, ['title' => 'Lima Hari Lagi', 'expiry_date' => today()->addDays(5)->toDateString()]);
        $this->buatDokumen($user, $kategori, ['title' => 'Tepat Tiga Puluh Hari', 'expiry_date' => today()->addDays(30)->toDateString()]);
        $this->buatDokumen($user, $kategori, ['title' => 'Masih Lama', 'expiry_date' => today()->addDays(200)->toDateString()]);
        $this->buatDokumen($user, $kategori, ['title' => 'Tanpa Tanggal', 'expiry_date' => null]);

        Sanctum::actingAs($user);

        $this->getJson('/api/documents/summary')
            ->assertOk()
            ->assertJsonPath('data.expiring_soon_days', 30)
            ->assertJsonPath('data.counts.total', 5)
            ->assertJsonPath('data.counts.expired', 1)
            ->assertJsonPath('data.counts.expiring_soon', 2)
            ->assertJsonPath('data.counts.valid', 1)
            ->assertJsonPath('data.counts.no_expiry', 1);
    }

    public function test_ringkasan_tidak_menghitung_dokumen_milik_pengguna_lain(): void
    {
        $user = User::factory()->create();
        $orangLain = User::factory()->create();
        $kategori = $this->kategoriBawaan();

        $this->buatDokumen($user, $kategori, ['expiry_date' => today()->addDays(5)->toDateString()]);
        $this->buatDokumen($orangLain, $kategori, ['expiry_date' => today()->addDays(5)->toDateString()]);

        Sanctum::actingAs($user);

        $this->getJson('/api/documents/summary')
            ->assertOk()
            ->assertJsonPath('data.counts.total', 1);
    }

    public function test_ringkasan_tidak_menghitung_dokumen_terarsip(): void
    {
        $user = User::factory()->create();
        $kategori = $this->kategoriBawaan();

        $this->buatDokumen($user, $kategori, ['title' => 'Aktif']);
        $this->buatDokumen($user, $kategori, ['title' => 'Terarsip', 'status' => 'archived']);

        Sanctum::actingAs($user);

        $this->getJson('/api/documents/summary')
            ->assertOk()
            ->assertJsonPath('data.counts.total', 1);
    }

    public function test_ringkasan_tidak_menghitung_dokumen_yang_sudah_dihapus(): void
    {
        $user = User::factory()->create();
        $kategori = $this->kategoriBawaan();

        $this->buatDokumen($user, $kategori, ['title' => 'Tetap Ada']);
        $this->buatDokumen($user, $kategori, ['title' => 'Dihapus'])->delete();

        Sanctum::actingAs($user);

        $this->getJson('/api/documents/summary')
            ->assertOk()
            ->assertJsonPath('data.counts.total', 1);
    }

    public function test_daftar_mendesak_terurut_dari_yang_paling_dekat(): void
    {
        $user = User::factory()->create();
        $kategori = $this->kategoriBawaan();

        $this->buatDokumen($user, $kategori, ['title' => 'Lima Hari Lagi', 'expiry_date' => today()->addDays(5)->toDateString()]);
        $this->buatDokumen($user, $kategori, ['title' => 'Sudah Lewat', 'expiry_date' => today()->subDays(2)->toDateString()]);
        $this->buatDokumen($user, $kategori, ['title' => 'Tepat Tiga Puluh Hari', 'expiry_date' => today()->addDays(30)->toDateString()]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/documents/summary')->assertOk();

        $this->assertSame(
            ['Sudah Lewat', 'Lima Hari Lagi', 'Tepat Tiga Puluh Hari'],
            array_column($response->json('data.upcoming'), 'title')
        );
    }

    public function test_daftar_mendesak_tidak_memuat_dokumen_yang_masih_lama(): void
    {
        $user = User::factory()->create();
        $kategori = $this->kategoriBawaan();

        $this->buatDokumen($user, $kategori, ['title' => 'Masih Lama', 'expiry_date' => today()->addDays(200)->toDateString()]);
        $this->buatDokumen($user, $kategori, ['title' => 'Tanpa Tanggal', 'expiry_date' => null]);

        Sanctum::actingAs($user);

        $this->getJson('/api/documents/summary')
            ->assertOk()
            ->assertJsonCount(0, 'data.upcoming');
    }

    public function test_ringkasan_akun_kosong_mengembalikan_nol(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/documents/summary')
            ->assertOk()
            ->assertJsonPath('data.counts.total', 0)
            ->assertJsonPath('data.counts.expired', 0)
            ->assertJsonPath('data.counts.expiring_soon', 0)
            ->assertJsonPath('data.counts.valid', 0)
            ->assertJsonPath('data.counts.no_expiry', 0)
            ->assertJsonCount(0, 'data.upcoming');
    }

    public function test_endpoint_ringkasan_menolak_permintaan_tanpa_token(): void
    {
        $this->getJson('/api/documents/summary')->assertUnauthorized();
    }
}