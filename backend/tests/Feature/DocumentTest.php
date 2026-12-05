<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DocumentTest extends TestCase
{
    use RefreshDatabase;

    private function kategoriBawaan(string $nama = 'Identitas'): Category
    {
        return Category::create(['user_id' => null, 'name' => $nama]);
    }

    private function kategoriMilik(User $user, string $nama = 'Kendaraan'): Category
    {
        return Category::create(['user_id' => $user->id, 'name' => $nama]);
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

    public function test_daftar_hanya_memuat_dokumen_milik_sendiri(): void
    {
        $user = User::factory()->create();
        $orangLain = User::factory()->create();
        $kategori = $this->kategoriBawaan();

        $this->buatDokumen($user, $kategori, ['title' => 'Punya Saya']);
        $this->buatDokumen($orangLain, $kategori, ['title' => 'Punya Orang Lain']);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/documents')->assertOk();

        $this->assertSame(['Punya Saya'], array_column($response->json('data'), 'title'));
    }

    public function test_daftar_menaruh_yang_paling_dekat_kedaluwarsa_lebih_dulu(): void
    {
        $user = User::factory()->create();
        $kategori = $this->kategoriBawaan();

        $this->buatDokumen($user, $kategori, ['title' => 'Tanpa Tanggal', 'expiry_date' => null]);
        $this->buatDokumen($user, $kategori, ['title' => 'Masih Lama', 'expiry_date' => today()->addDays(200)->toDateString()]);
        $this->buatDokumen($user, $kategori, ['title' => 'Paling Dekat', 'expiry_date' => today()->addDays(5)->toDateString()]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/documents')->assertOk();

        $this->assertSame(
            ['Paling Dekat', 'Masih Lama', 'Tanpa Tanggal'],
            array_column($response->json('data'), 'title')
        );
    }

    public function test_daftar_menyaring_berdasarkan_kata_kunci_judul(): void
    {
        $user = User::factory()->create();
        $kategori = $this->kategoriBawaan();

        $this->buatDokumen($user, $kategori, ['title' => 'SIM C Leeah']);
        $this->buatDokumen($user, $kategori, ['title' => 'Paspor Leeah']);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/documents?search=paspor')->assertOk();

        $this->assertSame(['Paspor Leeah'], array_column($response->json('data'), 'title'));
    }

    public function test_daftar_menyaring_berdasarkan_kategori(): void
    {
        $user = User::factory()->create();
        $identitas = $this->kategoriBawaan('Identitas');
        $kendaraan = $this->kategoriMilik($user, 'Kendaraan');

        $this->buatDokumen($user, $identitas, ['title' => 'KTP']);
        $this->buatDokumen($user, $kendaraan, ['title' => 'STNK']);

        Sanctum::actingAs($user);

        $response = $this->getJson("/api/documents?category_id={$kendaraan->id}")->assertOk();

        $this->assertSame(['STNK'], array_column($response->json('data'), 'title'));
    }

    public function test_daftar_menyaring_dokumen_yang_sudah_kedaluwarsa(): void
    {
        $user = User::factory()->create();
        $kategori = $this->kategoriBawaan();

        $this->buatDokumen($user, $kategori, ['title' => 'Sudah Lewat', 'expiry_date' => today()->subDay()->toDateString()]);
        $this->buatDokumen($user, $kategori, ['title' => 'Masih Aman', 'expiry_date' => today()->addDays(200)->toDateString()]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/documents?expiry=expired')->assertOk();

        $this->assertSame(['Sudah Lewat'], array_column($response->json('data'), 'title'));
    }

    public function test_daftar_menyaring_dokumen_yang_hampir_kedaluwarsa(): void
    {
        $user = User::factory()->create();
        $kategori = $this->kategoriBawaan();

        $this->buatDokumen($user, $kategori, ['title' => 'Tiga Puluh Hari Lagi', 'expiry_date' => today()->addDays(30)->toDateString()]);
        $this->buatDokumen($user, $kategori, ['title' => 'Tiga Puluh Satu Hari Lagi', 'expiry_date' => today()->addDays(31)->toDateString()]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/documents?expiry=expiring_soon')->assertOk();

        $this->assertSame(['Tiga Puluh Hari Lagi'], array_column($response->json('data'), 'title'));
    }

    public function test_daftar_menyembunyikan_dokumen_terarsip_secara_bawaan(): void
    {
        $user = User::factory()->create();
        $kategori = $this->kategoriBawaan();

        $this->buatDokumen($user, $kategori, ['title' => 'Aktif']);
        $this->buatDokumen($user, $kategori, ['title' => 'Terarsip', 'status' => 'archived']);

        Sanctum::actingAs($user);

        $bawaan = $this->getJson('/api/documents')->assertOk();
        $this->assertSame(['Aktif'], array_column($bawaan->json('data'), 'title'));

        $terarsip = $this->getJson('/api/documents?status=archived')->assertOk();
        $this->assertSame(['Terarsip'], array_column($terarsip->json('data'), 'title'));
    }

    public function test_daftar_menolak_nilai_penyaring_kedaluwarsa_yang_tidak_dikenal(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/documents?expiry=ngawur')
            ->assertStatus(422)
            ->assertJsonValidationErrors('expiry');
    }

    public function test_menambah_dokumen(): void
    {
        $user = User::factory()->create();
        $kategori = $this->kategoriMilik($user);

        Sanctum::actingAs($user);

        $this->postJson('/api/documents', [
            'category_id' => $kategori->id,
            'title' => 'STNK Motor',
            'expiry_date' => today()->addDays(60)->toDateString(),
        ])
            ->assertCreated()
            ->assertJsonPath('data.title', 'STNK Motor')
            ->assertJsonPath('data.expiry_status', 'valid')
            ->assertJsonPath('data.category.name', 'Kendaraan');

        $this->assertDatabaseHas('documents', [
            'user_id' => $user->id,
            'title' => 'STNK Motor',
        ]);
    }

    public function test_menambah_dokumen_menerima_kategori_bawaan(): void
    {
        $user = User::factory()->create();
        $kategori = $this->kategoriBawaan();

        Sanctum::actingAs($user);

        $this->postJson('/api/documents', [
            'category_id' => $kategori->id,
            'title' => 'KTP',
        ])->assertCreated();
    }

    public function test_menambah_dokumen_menolak_judul_kosong(): void
    {
        $user = User::factory()->create();
        $kategori = $this->kategoriBawaan();

        Sanctum::actingAs($user);

        $this->postJson('/api/documents', ['category_id' => $kategori->id, 'title' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors('title');
    }

    public function test_menambah_dokumen_menolak_kategori_milik_pengguna_lain(): void
    {
        $user = User::factory()->create();
        $orangLain = User::factory()->create();
        $kategoriOrangLain = $this->kategoriMilik($orangLain, 'Rahasia Orang Lain');

        Sanctum::actingAs($user);

        $this->postJson('/api/documents', [
            'category_id' => $kategoriOrangLain->id,
            'title' => 'Nyelonong',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('category_id');
    }

    public function test_menambah_dokumen_menolak_format_tanggal_yang_salah(): void
    {
        $user = User::factory()->create();
        $kategori = $this->kategoriBawaan();

        Sanctum::actingAs($user);

        $this->postJson('/api/documents', [
            'category_id' => $kategori->id,
            'title' => 'KTP',
            'expiry_date' => '15-03-2027',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('expiry_date');
    }

    public function test_nomor_dokumen_disimpan_terenkripsi_tapi_terbaca_kembali(): void
    {
        $user = User::factory()->create();
        $kategori = $this->kategoriBawaan();

        Sanctum::actingAs($user);

        $id = $this->postJson('/api/documents', [
            'category_id' => $kategori->id,
            'title' => 'KTP',
            'document_number' => '3309123456780001',
        ])->assertCreated()->json('data.id');

        $tersimpan = DB::table('documents')->where('id', $id)->value('document_number');

        $this->assertNotSame('3309123456780001', $tersimpan);
        $this->assertStringNotContainsString('3309123456780001', (string) $tersimpan);

        $this->getJson("/api/documents/{$id}")
            ->assertOk()
            ->assertJsonPath('data.document_number', '3309123456780001');
    }

    public function test_detail_menghitung_sisa_hari_dan_status_masa_berlaku(): void
    {
        $user = User::factory()->create();
        $kategori = $this->kategoriBawaan();
        $dokumen = $this->buatDokumen($user, $kategori, [
            'expiry_date' => today()->addDays(10)->toDateString(),
        ]);

        Sanctum::actingAs($user);

        $this->getJson("/api/documents/{$dokumen->id}")
            ->assertOk()
            ->assertJsonPath('data.days_until_expiry', 10)
            ->assertJsonPath('data.expiry_status', 'expiring_soon');
    }

    public function test_dokumen_tanpa_tanggal_berlaku_berstatus_no_expiry(): void
    {
        $user = User::factory()->create();
        $kategori = $this->kategoriBawaan();
        $dokumen = $this->buatDokumen($user, $kategori, ['expiry_date' => null]);

        Sanctum::actingAs($user);

        $this->getJson("/api/documents/{$dokumen->id}")
            ->assertOk()
            ->assertJsonPath('data.days_until_expiry', null)
            ->assertJsonPath('data.expiry_status', 'no_expiry');
    }

    public function test_tidak_bisa_melihat_dokumen_milik_pengguna_lain(): void
    {
        $user = User::factory()->create();
        $orangLain = User::factory()->create();
        $kategori = $this->kategoriBawaan();
        $dokumen = $this->buatDokumen($orangLain, $kategori, ['title' => 'Rahasia Orang Lain']);

        Sanctum::actingAs($user);

        $this->getJson("/api/documents/{$dokumen->id}")->assertForbidden();
    }

    public function test_mengubah_dokumen_sendiri(): void
    {
        $user = User::factory()->create();
        $kategori = $this->kategoriBawaan();
        $dokumen = $this->buatDokumen($user, $kategori);

        Sanctum::actingAs($user);

        $this->putJson("/api/documents/{$dokumen->id}", ['title' => 'KTP Terbaru'])
            ->assertOk()
            ->assertJsonPath('data.title', 'KTP Terbaru');

        $this->assertDatabaseHas('documents', [
            'id' => $dokumen->id,
            'title' => 'KTP Terbaru',
        ]);
    }

    public function test_tidak_bisa_mengubah_dokumen_milik_pengguna_lain(): void
    {
        $user = User::factory()->create();
        $orangLain = User::factory()->create();
        $kategori = $this->kategoriBawaan();
        $dokumen = $this->buatDokumen($orangLain, $kategori, ['title' => 'Rahasia Orang Lain']);

        Sanctum::actingAs($user);

        $this->putJson("/api/documents/{$dokumen->id}", ['title' => 'Dibajak'])
            ->assertForbidden();

        $this->assertDatabaseHas('documents', [
            'id' => $dokumen->id,
            'title' => 'Rahasia Orang Lain',
        ]);
    }

    public function test_menghapus_dokumen_bersifat_hapus_lunak(): void
    {
        $user = User::factory()->create();
        $kategori = $this->kategoriBawaan();
        $dokumen = $this->buatDokumen($user, $kategori);

        Sanctum::actingAs($user);

        $this->deleteJson("/api/documents/{$dokumen->id}")->assertOk();

        $this->assertSoftDeleted('documents', ['id' => $dokumen->id]);
        $this->getJson('/api/documents')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_tidak_bisa_menghapus_dokumen_milik_pengguna_lain(): void
    {
        $user = User::factory()->create();
        $orangLain = User::factory()->create();
        $kategori = $this->kategoriBawaan();
        $dokumen = $this->buatDokumen($orangLain, $kategori);

        Sanctum::actingAs($user);

        $this->deleteJson("/api/documents/{$dokumen->id}")->assertForbidden();

        $this->assertDatabaseHas('documents', ['id' => $dokumen->id, 'deleted_at' => null]);
    }

    public function test_kategori_yang_masih_dipakai_dokumen_tidak_bisa_dihapus(): void
    {
        $user = User::factory()->create();
        $kategori = $this->kategoriMilik($user);
        $this->buatDokumen($user, $kategori);

        Sanctum::actingAs($user);

        $this->deleteJson("/api/categories/{$kategori->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('categories', ['id' => $kategori->id]);
    }

    public function test_kategori_tetap_terkunci_meski_dokumennya_sudah_dihapus_lunak(): void
    {
        $user = User::factory()->create();
        $kategori = $this->kategoriMilik($user);
        $dokumen = $this->buatDokumen($user, $kategori);

        Sanctum::actingAs($user);

        $this->deleteJson("/api/documents/{$dokumen->id}")->assertOk();

        $this->deleteJson("/api/categories/{$kategori->id}")->assertStatus(409);
    }

    public function test_endpoint_dokumen_menolak_permintaan_tanpa_token(): void
    {
        $this->getJson('/api/documents')->assertUnauthorized();
        $this->postJson('/api/documents', ['title' => 'KTP'])->assertUnauthorized();
    }
}