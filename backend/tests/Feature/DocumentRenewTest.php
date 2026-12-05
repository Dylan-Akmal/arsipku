<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DocumentRenewTest extends TestCase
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
            'title' => 'SIM C Leeah',
            'status' => 'active',
        ], $ubahan));
    }

    public function test_memperpanjang_mengubah_tanggal_berlaku_dan_menandai_waktunya(): void
    {
        $user = User::factory()->create();
        $kategori = $this->kategoriBawaan();
        $dokumen = $this->buatDokumen($user, $kategori, [
            'expiry_date' => today()->subDays(3)->toDateString(),
        ]);

        $tanggalBaru = today()->addYears(5)->toDateString();

        Sanctum::actingAs($user);

        $this->postJson("/api/documents/{$dokumen->id}/renew", ['expiry_date' => $tanggalBaru])
            ->assertOk()
            ->assertJsonPath('data.expiry_date', $tanggalBaru);

        $segar = $dokumen->fresh();

        $this->assertSame($tanggalBaru, $segar->expiry_date->toDateString());
        $this->assertNotNull($segar->renewed_at);
    }

    public function test_memperpanjang_mengubah_status_masa_berlaku_dari_kedaluwarsa_menjadi_aman(): void
    {
        $user = User::factory()->create();
        $kategori = $this->kategoriBawaan();
        $dokumen = $this->buatDokumen($user, $kategori, [
            'expiry_date' => today()->subDay()->toDateString(),
        ]);

        Sanctum::actingAs($user);

        $this->getJson("/api/documents/{$dokumen->id}")
            ->assertOk()
            ->assertJsonPath('data.expiry_status', 'expired');

        $this->postJson("/api/documents/{$dokumen->id}/renew", [
            'expiry_date' => today()->addYears(5)->toDateString(),
        ])
            ->assertOk()
            ->assertJsonPath('data.expiry_status', 'valid');
    }

    public function test_memperpanjang_mengaktifkan_kembali_dokumen_yang_terarsip(): void
    {
        $user = User::factory()->create();
        $kategori = $this->kategoriBawaan();
        $dokumen = $this->buatDokumen($user, $kategori, [
            'status' => 'archived',
            'expiry_date' => today()->subDay()->toDateString(),
        ]);

        Sanctum::actingAs($user);

        $this->postJson("/api/documents/{$dokumen->id}/renew", [
            'expiry_date' => today()->addYear()->toDateString(),
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'active');

        $this->assertDatabaseHas('documents', [
            'id' => $dokumen->id,
            'status' => 'active',
        ]);
    }

    public function test_memperpanjang_menolak_tanggal_kosong(): void
    {
        $user = User::factory()->create();
        $dokumen = $this->buatDokumen($user, $this->kategoriBawaan());

        Sanctum::actingAs($user);

        $this->postJson("/api/documents/{$dokumen->id}/renew", [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('expiry_date');
    }

    public function test_memperpanjang_menolak_format_tanggal_yang_salah(): void
    {
        $user = User::factory()->create();
        $dokumen = $this->buatDokumen($user, $this->kategoriBawaan());

        Sanctum::actingAs($user);

        $this->postJson("/api/documents/{$dokumen->id}/renew", ['expiry_date' => '15-03-2030'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('expiry_date');
    }

    public function test_memperpanjang_menolak_tanggal_hari_ini(): void
    {
        $user = User::factory()->create();
        $dokumen = $this->buatDokumen($user, $this->kategoriBawaan());

        Sanctum::actingAs($user);

        $this->postJson("/api/documents/{$dokumen->id}/renew", [
            'expiry_date' => today()->toDateString(),
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('expiry_date');
    }

    public function test_memperpanjang_menolak_tanggal_yang_sudah_lewat(): void
    {
        $user = User::factory()->create();
        $dokumen = $this->buatDokumen($user, $this->kategoriBawaan());

        Sanctum::actingAs($user);

        $this->postJson("/api/documents/{$dokumen->id}/renew", [
            'expiry_date' => today()->subDay()->toDateString(),
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('expiry_date');
    }

    public function test_tidak_bisa_memperpanjang_dokumen_milik_pengguna_lain(): void
    {
        $user = User::factory()->create();
        $orangLain = User::factory()->create();
        $dokumen = $this->buatDokumen($orangLain, $this->kategoriBawaan(), [
            'expiry_date' => today()->subDay()->toDateString(),
        ]);

        Sanctum::actingAs($user);

        $this->postJson("/api/documents/{$dokumen->id}/renew", [
            'expiry_date' => today()->addYear()->toDateString(),
        ])->assertForbidden();

        $this->assertNull($dokumen->fresh()->renewed_at);
    }

    public function test_endpoint_perpanjangan_menolak_permintaan_tanpa_token(): void
    {
        $this->postJson('/api/documents/1/renew', [
            'expiry_date' => today()->addYear()->toDateString(),
        ])->assertUnauthorized();
    }
}