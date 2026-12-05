<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Document;
use App\Models\DocumentFile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DocumentFileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Semua berkas ditulis ke disk palsu, tidak menyentuh storage asli
        Storage::fake();
    }

    private function kategoriBawaan(string $nama = 'Identitas'): Category
    {
        return Category::create(['user_id' => null, 'name' => $nama]);
    }

    private function buatDokumen(User $user, array $ubahan = []): Document
    {
        return Document::create(array_merge([
            'user_id' => $user->id,
            'category_id' => $this->kategoriBawaan('Kategori '.uniqid())->id,
            'title' => 'KTP Leeah',
            'status' => 'active',
        ], $ubahan));
    }

    /** Unggahan harus dikirim sebagai multipart, bukan JSON. */
    private function unggah(Document $document, UploadedFile $berkas)
    {
        return $this->post(
            "/api/documents/{$document->id}/files",
            ['file' => $berkas],
            ['Accept' => 'application/json']
        );
    }

    public function test_mengunggah_berkas_menyimpannya_dan_mencatat_metadatanya(): void
    {
        $user = User::factory()->create();
        $dokumen = $this->buatDokumen($user);

        Sanctum::actingAs($user);

        $this->unggah($dokumen, UploadedFile::fake()->image('ktp.jpg'))
            ->assertCreated()
            ->assertJsonPath('data.original_name', 'ktp.jpg')
            ->assertJsonPath('data.sort_order', 1);

        $berkas = DocumentFile::firstOrFail();

        Storage::assertExists($berkas->storage_path);
        $this->assertStringContainsString("documents/{$user->id}/{$dokumen->id}", $berkas->storage_path);
        $this->assertGreaterThan(0, $berkas->size_bytes);
    }

    public function test_mengunggah_berkas_pdf(): void
    {
        $user = User::factory()->create();
        $dokumen = $this->buatDokumen($user);

        Sanctum::actingAs($user);

        $this->unggah($dokumen, UploadedFile::fake()->create('ktp.pdf', 100, 'application/pdf'))
            ->assertCreated()
            ->assertJsonPath('data.original_name', 'ktp.pdf');
    }

    public function test_berkas_disimpan_di_luar_folder_publik(): void
    {
        $user = User::factory()->create();
        $dokumen = $this->buatDokumen($user);

        Sanctum::actingAs($user);

        $this->unggah($dokumen, UploadedFile::fake()->image('ktp.jpg'))->assertCreated();

        $berkas = DocumentFile::firstOrFail();

        $this->assertStringStartsNotWith('public/', $berkas->storage_path);
    }

    public function test_nomor_urut_berkas_bertambah_setiap_unggahan(): void
    {
        $user = User::factory()->create();
        $dokumen = $this->buatDokumen($user);

        Sanctum::actingAs($user);

        $this->unggah($dokumen, UploadedFile::fake()->image('halaman-1.jpg'))
            ->assertCreated()
            ->assertJsonPath('data.sort_order', 1);

        $this->unggah($dokumen, UploadedFile::fake()->image('halaman-2.jpg'))
            ->assertCreated()
            ->assertJsonPath('data.sort_order', 2);
    }

    public function test_unggahan_menolak_jenis_berkas_yang_tidak_diizinkan(): void
    {
        $user = User::factory()->create();
        $dokumen = $this->buatDokumen($user);

        Sanctum::actingAs($user);

        $this->unggah($dokumen, UploadedFile::fake()->create('catatan.txt', 10, 'text/plain'))
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');

        $this->assertDatabaseCount('document_files', 0);
    }

    public function test_unggahan_menolak_berkas_lebih_dari_lima_megabita(): void
    {
        $user = User::factory()->create();
        $dokumen = $this->buatDokumen($user);

        Sanctum::actingAs($user);

        $this->unggah($dokumen, UploadedFile::fake()->create('besar.pdf', 6000, 'application/pdf'))
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');
    }

    public function test_unggahan_menolak_permintaan_tanpa_berkas(): void
    {
        $user = User::factory()->create();
        $dokumen = $this->buatDokumen($user);

        Sanctum::actingAs($user);

        $this->post("/api/documents/{$dokumen->id}/files", [], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');
    }

    public function test_satu_dokumen_maksimal_sepuluh_berkas(): void
    {
        $user = User::factory()->create();
        $dokumen = $this->buatDokumen($user);

        for ($i = 1; $i <= 10; $i++) {
            DocumentFile::create([
                'document_id' => $dokumen->id,
                'storage_path' => "documents/{$user->id}/{$dokumen->id}/berkas-{$i}.jpg",
                'original_name' => "berkas-{$i}.jpg",
                'mime_type' => 'image/jpeg',
                'size_bytes' => 1024,
                'sort_order' => $i,
            ]);
        }

        Sanctum::actingAs($user);

        $this->unggah($dokumen, UploadedFile::fake()->image('kesebelas.jpg'))
            ->assertStatus(422);

        $this->assertDatabaseCount('document_files', 10);
    }

    public function test_tidak_bisa_mengunggah_ke_dokumen_milik_pengguna_lain(): void
    {
        $user = User::factory()->create();
        $orangLain = User::factory()->create();
        $dokumen = $this->buatDokumen($orangLain);

        Sanctum::actingAs($user);

        $this->unggah($dokumen, UploadedFile::fake()->image('nyelonong.jpg'))
            ->assertForbidden();

        $this->assertDatabaseCount('document_files', 0);
    }

    public function test_mengunduh_berkas_milik_sendiri(): void
    {
        $user = User::factory()->create();
        $dokumen = $this->buatDokumen($user);

        Sanctum::actingAs($user);

        $id = $this->unggah($dokumen, UploadedFile::fake()->image('ktp.jpg'))
            ->assertCreated()
            ->json('data.id');

        $this->get("/api/documents/{$dokumen->id}/files/{$id}")->assertOk();
    }

    public function test_tidak_bisa_mengunduh_berkas_dokumen_milik_pengguna_lain(): void
    {
        $user = User::factory()->create();
        $orangLain = User::factory()->create();
        $dokumen = $this->buatDokumen($orangLain);

        Sanctum::actingAs($orangLain);
        $id = $this->unggah($dokumen, UploadedFile::fake()->image('rahasia.jpg'))
            ->assertCreated()
            ->json('data.id');

        Sanctum::actingAs($user);
        $this->getJson("/api/documents/{$dokumen->id}/files/{$id}")->assertForbidden();
    }

    public function test_berkas_milik_dokumen_lain_tidak_ditemukan_lewat_dokumen_ini(): void
    {
        $user = User::factory()->create();
        $dokumenA = $this->buatDokumen($user, ['title' => 'Dokumen A']);
        $dokumenB = $this->buatDokumen($user, ['title' => 'Dokumen B']);

        Sanctum::actingAs($user);

        $id = $this->unggah($dokumenA, UploadedFile::fake()->image('punya-a.jpg'))
            ->assertCreated()
            ->json('data.id');

        $this->getJson("/api/documents/{$dokumenB->id}/files/{$id}")->assertNotFound();
    }

    public function test_menghapus_berkas_juga_menghapusnya_dari_penyimpanan(): void
    {
        $user = User::factory()->create();
        $dokumen = $this->buatDokumen($user);

        Sanctum::actingAs($user);

        $id = $this->unggah($dokumen, UploadedFile::fake()->image('ktp.jpg'))
            ->assertCreated()
            ->json('data.id');

        $jalur = DocumentFile::findOrFail($id)->storage_path;
        Storage::assertExists($jalur);

        $this->deleteJson("/api/documents/{$dokumen->id}/files/{$id}")->assertOk();

        $this->assertDatabaseMissing('document_files', ['id' => $id]);
        Storage::assertMissing($jalur);
    }

    public function test_tidak_bisa_menghapus_berkas_dokumen_milik_pengguna_lain(): void
    {
        $user = User::factory()->create();
        $orangLain = User::factory()->create();
        $dokumen = $this->buatDokumen($orangLain);

        Sanctum::actingAs($orangLain);
        $id = $this->unggah($dokumen, UploadedFile::fake()->image('rahasia.jpg'))
            ->assertCreated()
            ->json('data.id');

        Sanctum::actingAs($user);
        $this->deleteJson("/api/documents/{$dokumen->id}/files/{$id}")->assertForbidden();

        $this->assertDatabaseHas('document_files', ['id' => $id]);
    }

    public function test_endpoint_berkas_menolak_permintaan_tanpa_token(): void
    {
        $this->getJson('/api/documents/1/files/1')->assertUnauthorized();
        $this->post('/api/documents/1/files', [], ['Accept' => 'application/json'])->assertUnauthorized();
    }
}