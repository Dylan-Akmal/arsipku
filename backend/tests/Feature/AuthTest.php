<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    /** Data registrasi yang valid, dipakai ulang oleh beberapa tes. */
    private function dataRegistrasi(array $ubahan = []): array
    {
        return array_merge([
            'name' => 'Leeah',
            'email' => 'leeah@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ], $ubahan);
    }

    public function test_registrasi_mengembalikan_token_dan_data_pengguna(): void
    {
        $response = $this->postJson('/api/auth/register', $this->dataRegistrasi());

        $response->assertCreated()
            ->assertJsonStructure([
                'message',
                'data' => [
                    'user' => ['id', 'name', 'email', 'created_at'],
                    'token',
                ],
            ])
            ->assertJsonPath('data.user.email', 'leeah@example.com');

        $this->assertDatabaseHas('users', ['email' => 'leeah@example.com']);
    }

    public function test_registrasi_tidak_pernah_menyimpan_kata_sandi_apa_adanya(): void
    {
        $this->postJson('/api/auth/register', $this->dataRegistrasi())->assertCreated();

        $user = User::where('email', 'leeah@example.com')->firstOrFail();

        $this->assertNotSame('rahasia123', $user->password);
    }

    public function test_registrasi_membuat_pengaturan_pengingat_bawaan(): void
    {
        $this->postJson('/api/auth/register', $this->dataRegistrasi())->assertCreated();

        $user = User::where('email', 'leeah@example.com')->firstOrFail();

        $this->assertNotNull($user->reminderSetting);
    }

    public function test_registrasi_menolak_email_yang_sudah_terdaftar(): void
    {
        User::factory()->create(['email' => 'leeah@example.com']);

        $this->postJson('/api/auth/register', $this->dataRegistrasi())
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_registrasi_menolak_kata_sandi_tanpa_angka(): void
    {
        $this->postJson('/api/auth/register', $this->dataRegistrasi([
            'password' => 'rahasiasekali',
            'password_confirmation' => 'rahasiasekali',
        ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('password');
    }

    public function test_registrasi_menolak_konfirmasi_kata_sandi_yang_berbeda(): void
    {
        $this->postJson('/api/auth/register', $this->dataRegistrasi([
            'password_confirmation' => 'rahasia456',
        ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('password');
    }

    public function test_login_mengembalikan_token(): void
    {
        User::factory()->create([
            'email' => 'leeah@example.com',
            'password' => 'rahasia123',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'leeah@example.com',
            'password' => 'rahasia123',
        ])
            ->assertOk()
            ->assertJsonStructure(['message', 'data' => ['user' => ['id', 'email'], 'token']])
            ->assertJsonPath('data.user.email', 'leeah@example.com');
    }

    public function test_login_menolak_kata_sandi_yang_salah(): void
    {
        User::factory()->create([
            'email' => 'leeah@example.com',
            'password' => 'rahasia123',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'leeah@example.com',
            'password' => 'salahtotal9',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_login_tidak_membocorkan_email_mana_yang_terdaftar(): void
    {
        User::factory()->create([
            'email' => 'leeah@example.com',
            'password' => 'rahasia123',
        ]);

        $pesanSalahSandi = $this->postJson('/api/auth/login', [
            'email' => 'leeah@example.com',
            'password' => 'salahtotal9',
        ])->json('errors.email');

        $pesanTidakTerdaftar = $this->postJson('/api/auth/login', [
            'email' => 'bukansiapasiapa@example.com',
            'password' => 'rahasia123',
        ])->json('errors.email');

        $this->assertSame($pesanSalahSandi, $pesanTidakTerdaftar);
    }

    public function test_me_mengembalikan_pengguna_yang_sedang_login(): void
    {
        $token = $this->postJson('/api/auth/register', $this->dataRegistrasi())
            ->json('data.token');

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'leeah@example.com');
    }

    public function test_me_menolak_permintaan_tanpa_token(): void
    {
        $this->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_logout_mencabut_token_yang_sedang_dipakai(): void
    {
        $token = $this->postJson('/api/auth/register', $this->dataRegistrasi())
            ->json('data.token');

        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->withToken($token)->postJson('/api/auth/logout')->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);

        // Dalam satu tes, guard menyimpan pengguna yang sudah diselesaikan pada
        // permintaan sebelumnya. Dilupakan dulu agar permintaan berikutnya
        // benar-benar memeriksa token ke basis data, seperti di dunia nyata.
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
    }
}