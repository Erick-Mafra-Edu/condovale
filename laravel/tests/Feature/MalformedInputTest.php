<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Defeitos achados pela varredura OWASP ZAP (DEF-13 e DEF-14): entradas
 * malformadas que derrubavam a requisição com HTTP 500 em vez de serem
 * recusadas.
 */
class MalformedInputTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    /**
     * DEF-13: os controllers recebem `int $id`, e um identificador que não é
     * número (`.env`, `trace.axd`) chegava até eles e virava TypeError.
     */
    public function test_identificador_que_nao_e_numero_responde_404(): void
    {
        foreach ([
            ['get', '/api/users/.env'],
            ['get', '/api/units/trace.axd'],
            ['get', '/api/occurrences/.htaccess'],
            ['get', '/api/notices/abc'],
            ['get', '/api/common-areas/1x'],
            ['patch', '/api/units/abc'],
            ['delete', '/api/occurrence-types/abc'],
            ['get', '/api/occurrences/1/attachments/abc'],
        ] as [$method, $uri]) {
            $this->actingAs($this->admin)->json($method, $uri)
                ->assertStatus(404)
                ->assertJsonPath('status', false);
        }
    }

    /**
     * DEF-14: a regra date_format repassa o valor ao
     * DateTime::createFromFormat, que no PHP 8 lança ValueError diante de um
     * byte nulo.
     */
    public function test_byte_nulo_na_entrada_e_recusado_com_400(): void
    {
        $nulo = "2026-11-01\0<script>";

        foreach ([
            '/api/reports/occurrences?'.http_build_query(['from' => $nulo, 'to' => '2026-11-30']),
            '/api/reports/reservations?'.http_build_query(['from' => '2026-11-01', 'to' => $nulo]),
            '/api/audit-logs?'.http_build_query(['from' => $nulo, 'to' => '2026-11-30']),
            '/api/common-areas/1/availability?'.http_build_query(['start_date' => $nulo, 'end_date' => '2026-11-30']),
        ] as $uri) {
            $this->actingAs($this->admin)->getJson($uri)
                ->assertStatus(400)
                ->assertJsonPath('error', 'A requisição contém um caractere inválido.');
        }

        // No meio do texto: nas pontas, o TrimStrings do Laravel já o remove.
        $this->actingAs(User::factory()->syndic()->create())
            ->postJson('/api/notices', ['title' => "Avi\0so", 'content' => 'Texto'])
            ->assertStatus(400);
    }

    public function test_entrada_valida_continua_passando(): void
    {
        $this->actingAs($this->admin)
            ->getJson('/api/reports/occurrences?from=2026-11-01&to=2026-11-30')
            ->assertStatus(201);

        $this->actingAs($this->admin)->getJson("/api/users/{$this->admin->id}")->assertStatus(201);
    }
}
