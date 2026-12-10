<?php

namespace Tests\Concerns;

use App\Models\User;
use Illuminate\Testing\TestResponse;

trait AuthenticatesJwt
{
    protected function webLogin(?User $user = null): static
    {
        $user ??= User::factory()->create([
            'email' => 'admin@inventorimakasih.test',
            'password' => 'password',
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect();

        return $this->withUnencryptedCookie('jwt_token', $this->jwtCookie($response));
    }

    protected function apiLogin(?User $user = null): string
    {
        $user ??= User::factory()->create([
            'email' => 'admin@inventorimakasih.test',
            'password' => 'password',
        ]);

        return $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk()->json('access_token');
    }

    protected function apiAs(string $token): static
    {
        return $this->withHeader('Authorization', 'Bearer '.$token);
    }

    protected function jwtCookie(TestResponse $response): string
    {
        foreach ($response->headers->getCookies() as $cookie) {
            if ($cookie->getName() === 'jwt_token') {
                return $cookie->getValue();
            }
        }

        $this->fail('Cookie jwt_token tidak ditemukan pada respons.');
    }
}
