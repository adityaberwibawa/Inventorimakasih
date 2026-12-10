<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::factory()->create([
            'name' => 'Administrator',
            'email' => 'admin@inventorimakasih.test',
            'password' => 'password',
        ]);
    }

    private function encryptedJwtCookie(TestResponse $response): string
    {
        foreach ($response->headers->getCookies() as $cookie) {
            if ($cookie->getName() === 'jwt_token') {
                return $cookie->getValue();
            }
        }

        $this->fail('Cookie jwt_token tidak ditemukan pada respons.');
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

        $this->withUnencryptedCookie('jwt_token', $this->encryptedJwtCookie($response))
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
        $this->user();

        $login = $this->post('/login', [
            'email' => 'admin@inventorimakasih.test',
            'password' => 'password',
        ]);

        $this->withUnencryptedCookie('jwt_token', $this->encryptedJwtCookie($login))
            ->post('/logout')
            ->assertRedirect('/login')
            ->assertCookieExpired('jwt_token');

        $this->get('/barang')->assertRedirect('/login');
    }

    public function test_api_login_returns_token_and_me_works(): void
    {
        $this->user();

        $login = $this->postJson('/api/auth/login', [
            'email' => 'admin@inventorimakasih.test',
            'password' => 'password',
        ]);

        $login->assertOk()
            ->assertJsonStructure(['access_token', 'token_type', 'expires_in', 'user']);

        $this->withHeader('Authorization', 'Bearer '.$login->json('access_token'))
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
