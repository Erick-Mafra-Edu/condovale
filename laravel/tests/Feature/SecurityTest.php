<?php

namespace Tests\Feature;

use App\Models\Notice;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Segurança (OWASP Top 10): injeção de SQL, XSS armazenado, parâmetros de
 * consulta adulterados e controle de acesso.
 *
 * O contrato genérico das listagens (HandlePaginationAction) é a principal
 * porta de entrada de texto livre para o banco: `search`, `sort`, `filters`,
 * `filtersOr`, `filtersIn`, `attributes` e `relations` chegam da query string.
 */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create(['name' => 'Ana Admin', 'email' => 'ana@condovale.test']);
        User::factory()->resident()->count(3)->create();
    }

    // --- Injeção de SQL ---------------------------------------------------

    public function test_busca_com_comando_sql_e_tratada_como_texto(): void
    {
        $antes = User::count();

        foreach (["' OR '1'='1", "'; DROP TABLE users; --", '" OR 1=1 --', "%' UNION SELECT password FROM users --"] as $carga) {
            $this->actingAs($this->admin)->getJson('/api/users?search='.urlencode($carga))
                ->assertStatus(201)
                ->assertJsonPath('total', 0);
        }

        $this->assertSame($antes, User::count());
    }

    public function test_ordenacao_e_filtro_so_aceitam_colunas_da_tabela(): void
    {
        $antes = User::count();

        $this->actingAs($this->admin)->getJson('/api/users?'.http_build_query([
            'sort' => 'name; DROP TABLE users; --',
            'direction' => 'desc; DELETE FROM users',
        ]))->assertStatus(201)->assertJsonPath('total', $antes);

        // Coluna inventada no filtro é descartada; o valor nunca vira SQL.
        $this->actingAs($this->admin)->getJson('/api/users?filters='.urlencode('1=1 OR id:>:0'))
            ->assertStatus(201)
            ->assertJsonPath('total', $antes);

        $this->actingAs($this->admin)->getJson('/api/users?filters='.urlencode("status:=:active' OR '1'='1"))
            ->assertStatus(201)
            ->assertJsonPath('total', 0);

        $this->assertSame($antes, User::count());
    }

    public function test_operador_fora_da_lista_e_recusado_no_filtro_em_bloco(): void
    {
        $this->actingAs($this->admin)->getJson('/api/users?filtersOr='.urlencode('name:= OR 1=1 --:x'))
            ->assertStatus(201)
            ->assertJsonPath('total', User::count());
    }

    public function test_attributes_nao_abre_coluna_oculta(): void
    {
        $resposta = $this->actingAs($this->admin)
            ->getJson('/api/users?attributes=id,email,password,remember_token')
            ->assertStatus(201);

        $linha = $resposta->json('data.0');
        $this->assertArrayHasKey('email', $linha);
        $this->assertArrayNotHasKey('password', $linha);
        $this->assertArrayNotHasKey('remember_token', $linha);
        $this->assertStringNotContainsString('$argon2id$', $resposta->getContent());
    }

    // --- Parâmetro relations adulterado -----------------------------------

    /**
     * Defeito encontrado por este teste: qualquer método público do model
     * passava como relação, e `relations=delete` respondia 500.
     */
    public function test_relations_so_aceita_relacao_declarada(): void
    {
        Unit::factory()->create();
        $antes = User::count();

        foreach (['delete', 'forceDelete', 'getTable', 'unit.delete', 'unit.occupancies.delete', 'roles.newQuery'] as $carga) {
            $this->actingAs($this->admin)->getJson('/api/users?relations='.urlencode($carga))
                ->assertStatus(201)
                ->assertJsonMissingPath('data.0.delete');
        }

        $this->assertSame($antes, User::count());

        // A relação de verdade continua funcionando.
        $this->actingAs($this->admin)->getJson('/api/users?relations=unit')
            ->assertStatus(201)
            ->assertJsonStructure(['data' => [['unit']]]);

        $this->actingAs($this->admin)->getJson('/api/units?relations=delete')->assertStatus(201);
        $this->actingAs($this->admin)->getJson('/api/unit-occupancies?relations=user.delete')->assertStatus(201);
    }

    // --- XSS armazenado ---------------------------------------------------

    public function test_html_e_script_sao_guardados_como_dado_e_devolvidos_em_json(): void
    {
        $sindico = User::factory()->syndic()->create();
        $titulo = '<script>alert("xss")</script>';
        $conteudo = '<img src=x onerror=alert(document.cookie)>';

        $id = $this->actingAs($sindico)->postJson('/api/notices', ['title' => $titulo, 'content' => $conteudo])
            ->assertStatus(201)
            ->json('data.id');

        $resposta = $this->actingAs(User::factory()->resident()->create())->getJson("/api/notices/{$id}")
            ->assertStatus(201)
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('data.title', $titulo)
            ->assertJsonPath('data.content', $conteudo);

        // O texto volta como dado JSON, nunca como página HTML: quem desenha é
        // o frontend, que escapa a interpolação.
        $this->assertStringNotContainsString('<html', strtolower($resposta->getContent()));
        $this->assertSame($titulo, Notice::find($id)->title);
    }

    // --- Autenticação, sessão e controle de acesso -------------------------

    public function test_rotas_protegidas_exigem_sessao(): void
    {
        foreach (['/api/users', '/api/units', '/api/occurrences', '/api/reservations', '/api/audit-logs?from=2026-11-01&to=2026-11-30', '/api/dashboard'] as $rota) {
            $this->getJson($rota)->assertStatus(401);
        }
    }

    public function test_morador_nao_alcanca_rotas_administrativas(): void
    {
        $morador = User::factory()->resident()->create();

        $this->actingAs($morador)->getJson('/api/users')->assertStatus(403);
        $this->actingAs($morador)->postJson('/api/users', ['name' => 'Invasor', 'email' => 'x@y.z', 'role' => 'admin'])->assertStatus(403);
        $this->actingAs($morador)->postJson('/api/units', ['code' => 'Z-1', 'number' => '1'])->assertStatus(403);
        $this->actingAs($morador)->getJson('/api/audit-logs?from=2026-11-01&to=2026-11-30')->assertStatus(403);
        $this->actingAs($morador)->getJson('/api/reservations')->assertStatus(403);

        $this->assertSame(0, User::where('email', 'x@y.z')->count());
    }

    public function test_o_proprio_cadastro_nao_promove_o_perfil(): void
    {
        $morador = User::factory()->resident()->create(['email' => 'morador@condovale.test']);

        $this->actingAs($morador)->patchJson('/api/users/me', [
            'name' => 'Morador',
            'email' => 'morador@condovale.test',
            'role' => 'admin',
            'status' => 'active',
        ])->assertStatus(201);

        $this->assertSame('resident', $morador->refresh()->role->value);
    }
}
