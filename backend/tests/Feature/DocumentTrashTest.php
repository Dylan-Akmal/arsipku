<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DocumentTrashTest extends TestCase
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
            'title' => 'KTP Leeah',
            'status' => 'active',
        ], $ubahan));
    }

    public function test_tempat_sampah_hanya_memuat_dokumen_terhapus(): void
    {
        $user = User::factory()->create();
        $kategori = $this->kategoriBawaan();

        $this->buatDokumen($user, $kategori, ['title' => 'Masih Aktif']);
        $this->buatDokumen($user, $kategori, ['title' => 'Sudah Dihapus'])->delete();

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/documents/trashed')->assertOk();

        $this->assertSame(['Sudah Dihapus'], array_column($response->json('data'), 'title'));
    }

    public function test_tempat_sampah_tidak_memuat_dokumen_milik_pengguna_lain(): void
    {
        $user = User::factory()->create();
        $orangLain = User::factory()->create();
        $kategori = $this->kategoriBawaan();

        $this->buatDokumen($user, $kategori, ['title' => 'Punya Saya'])->delete();
        $this->buatDokumen($orangLain, $kategori, ['title' => 'Punya Orang Lain'])->delete();

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/documents/trashed')->assertOk();

        $this->assertSame(['Punya Saya'], array_column($response->json('data'), 'title'));
    }

    public function test_tempat_sampah_menaruh_yang_paling_baru_dihapus_lebih_dulu(): void
    {
        $user = User::factory()->create();
        $kategori = $this->kategoriBawaan();

        $lama = $this->buatDokumen($user, $kategori, ['title' => 'Dihapus Kemarin']);
        $baru = $this->buatDokumen($user, $kategori, ['title' => 'Dihapus Barusan']);

        $lama->delete();
        $baru->delete();

        // Waktu hapus diatur manual agar urutannya pasti, tidak bergantung
        // pada dua panggilan delete yang bisa jatuh di detik yang sama.
        Document::withTrashed()->where('id', $lama->id)->update(['deleted_at' => now()->subDay()]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/documents/trashed')->assertOk();

        $this->assertSame(
            ['Dihapus Barusan', 'Dihapus Kemarin'],
            array_column($response->json('data'), 'title')
        );
    }

    public function test_memulihkan_dokumen_sendiri(): void
    {
        $user = User::factory()->create();
        $kategori = $this->kategoriBawaan();
        $dokumen = $this->buatDokumen($user, $kategori);
        $dokumen->delete();

        Sanctum::actingAs($user);

        $this->postJson("/api/documents/{$dokumen->id}/restore")
            ->assertOk()
            ->assertJsonPath('data.id', $dokumen->id);

        $this->assertDatabaseHas('documents', [
            'id' => $dokumen->id,
            'deleted_at' => null,
        ]);
    }

    public function test_dokumen_yang_dipulihkan_muncul_lagi_di_daftar_utama(): void
    {
        $user = User::factory()->create();
        $kategori = $this->kategoriBawaan();
        $dokumen = $this->buatDokumen($user, $kategori, ['title' => 'KTP Leeah']);
        $dokumen->delete();

        Sanctum::actingAs($user);

        $this->getJson('/api/documents')->assertOk()->assertJsonCount(0, 'data');

        $this->postJson("/api/documents/{$dokumen->id}/restore")->assertOk();

        $this->getJson('/api/documents')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'KTP Leeah');

        $this->getJson('/api/documents/trashed')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_tidak_bisa_memulihkan_dokumen_milik_pengguna_lain(): void
    {
        $user = User::factory()->create();
        $orangLain = User::factory()->create();
        $kategori = $this->kategoriBawaan();
        $dokumen = $this->buatDokumen($orangLain, $kategori);
        $dokumen->delete();

        Sanctum::actingAs($user);

        $this->postJson("/api/documents/{$dokumen->id}/restore")->assertForbidden();

        $this->assertSoftDeleted('documents', ['id' => $dokumen->id]);
    }

    public function test_memulihkan_dokumen_yang_tidak_ada_membalas_404(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/documents/999999/restore')->assertNotFound();
    }

    public function test_memulihkan_dokumen_yang_belum_dihapus_membalas_404(): void
    {
        $user = User::factory()->create();
        $kategori = $this->kategoriBawaan();
        $dokumen = $this->buatDokumen($user, $kategori);

        Sanctum::actingAs($user);

        $this->postJson("/api/documents/{$dokumen->id}/restore")->assertNotFound();
    }

    public function test_endpoint_tempat_sampah_menolak_permintaan_tanpa_token(): void
    {
        $this->getJson('/api/documents/trashed')->assertUnauthorized();
        $this->postJson('/api/documents/1/restore')->assertUnauthorized();
    }
}