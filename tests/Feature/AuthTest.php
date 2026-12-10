<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\Concerns\AuthenticatesJwt;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use AuthenticatesJwt;
    use RefreshDatabase;

    private function user(): User
    {
        return User::factory()->create([
            'name' => 'Administrator',
            'email' => 'admin@inventorimakasih.test',
            'password' => 'password',
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/barang')->assertRedirect('/login');
    }

    public function test_web_login_sets_cookie_and_allows_inventory(): void
    {
        $this->user();

        $response = $this->post('/login', [
            'email' => 'admin@inventorimakasih.test',
            'password' => 'password',
        ]);

        $response->assertRedirect('/barang');
        $response->assertCookie('jwt_token');

        // Tanpa cookie, request berikutnya harus ditolak: bukti cookie yang bekerja.
        $this->defaultCookies = [];
        $this->get('/barang')->assertRedirect('/login');

        $this->withUnencryptedCookie('jwt_token', $this->jwtCookie($response))
            ->get('/barang')
            ->assertOk();
    }

    public function test_web_login_rejects_wrong_password(): void
    {
        $this->user();

        $this->post('/login', [
            'email' => 'admin@inventorimakasih.test',
            'password' => 'salah',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_web_logout_clears_cookie(): void
    {
        $user = $this->user();

        $login = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->withUnencryptedCookie('jwt_token', $this->jwtCookie($login))
            ->post('/logout')
            ->assertRedirect('/login')
            ->assertCookieExpired('jwt_token');

        $this->defaultCookies = [];
        $this->get('/barang')->assertRedirect('/login');
    }

    public function test_api_login_returns_token_and_me_works(): void
    {
        $token = $this->apiLogin($this->user());

        $this->apiAs($token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('email', 'admin@inventorimakasih.test');
    }

    public function test_api_requires_token(): void
    {
        $this->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_expired_or_invalid_token_redirects_to_login(): void
    {
        $this->withUnencryptedCookie('jwt_token', Crypt::encryptString('token-rusak'))
            ->get('/barang')
            ->assertRedirect('/login');
    }
}
