<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * V-11 — cabeçalhos de segurança em toda resposta da API, inclusive nas de
 * erro, que saem de uma exceção e não do controller.
 */
class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    private function assertSecurityHeaders(TestResponse $response): void
    {
        $response->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
            ->assertHeader('Cross-Origin-Resource-Policy', 'same-site')
            ->assertHeaderMissing('X-Powered-By');
    }

    public function test_resposta_json_de_sucesso_traz_os_cabecalhos_e_a_politica_de_conteudo(): void
    {
        $response = $this->actingAs(User::factory()->admin()->create())
            ->getJson('/api/users')
            ->assertStatus(201);

        $this->assertSecurityHeaders($response);
        $response->assertHeader('Content-Security-Policy', "default-src 'none'; frame-ancestors 'none'");
    }

    public function test_respostas_de_erro_tambem_trazem_os_cabecalhos(): void
    {
        $this->assertSecurityHeaders($this->getJson('/api/users')->assertStatus(401));
        $this->assertSecurityHeaders($this->getJson('/api/rota-que-nao-existe')->assertStatus(404));

        $validacao = $this->postJson('/api/auth/login', [])->assertStatus(422);
        $this->assertSecurityHeaders($validacao);
        $validacao->assertHeader('Content-Security-Policy', "default-src 'none'; frame-ancestors 'none'");
    }

    public function test_hsts_so_vai_por_https(): void
    {
        $this->getJson('https://localhost/api/auth/session')
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000');

        $this->getJson('http://localhost/api/auth/session')
            ->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_pagina_de_saude_continua_respondendo_sem_a_politica_de_json(): void
    {
        $response = $this->get('/up')->assertOk();

        $this->assertSecurityHeaders($response);
        $response->assertHeaderMissing('Content-Security-Policy');
    }
}
