<?php

namespace Tests\Feature;

use App\Enums\UseCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * As respostas que devolvem o próprio usuário levam as permissões efetivas.
 *
 * Sem elas a interface usava a própria cópia da matriz de papéis, que diverge
 * da API no síndico (FrontendPermissionParityTest): ele não via "Iniciar
 * análise" nem o encaminhamento de ocorrência, que a API aceita. O teste E2E
 * do fluxo de ocorrência encontrou o botão ausente.
 */
class SessionPermissionsTest extends TestCase
{
    use RefreshDatabase;

    private function permissions(TestResponse $response, string $path = 'data.user.permissions'): array
    {
        $permissions = $response->assertStatus(201)->json($path);
        $this->assertIsArray($permissions);

        return $permissions;
    }

    public function test_login_do_sindico_traz_analise_e_encaminhamento(): void
    {
        User::factory()->syndic()->create(['email' => 'sindico@condovale.test']);

        $permissions = $this->permissions($this->postJson('/api/auth/login', [
            'email' => 'sindico@condovale.test',
            'password' => 'condovale',
        ]));

        $this->assertContains(UseCase::AnalyzeOccurrences->value, $permissions);
        $this->assertContains(UseCase::AssignOccurrence->value, $permissions);
        $this->assertNotContains(UseCase::CreateOccurrence->value, $permissions);
    }

    public function test_a_lista_e_exatamente_o_que_as_rotas_autorizam(): void
    {
        foreach (['resident', 'employee', 'syndic', 'admin'] as $role) {
            $user = User::factory()->{$role}()->create();

            $expected = array_values(array_map(
                fn (UseCase $useCase) => $useCase->value,
                array_filter(UseCase::cases(), fn (UseCase $useCase) => $user->hasUseCase($useCase)),
            ));

            $this->assertSame($expected, $this->permissions($this->actingAs($user)->getJson('/api/auth/session')), $role);
            $this->assertSame($expected, $this->permissions($this->actingAs($user)->getJson('/api/users/me'), 'data.permissions'), $role);
        }
    }

    public function test_permissao_concedida_so_a_pessoa_aparece_na_sessao(): void
    {
        $morador = User::factory()->resident()->create();
        $this->assertNotContains(UseCase::GenerateReports->value, $this->permissions($this->actingAs($morador)->getJson('/api/auth/session')));

        $morador->givePermissionTo(UseCase::GenerateReports->value);

        $this->assertContains(UseCase::GenerateReports->value, $this->permissions($this->actingAs($morador->refresh())->getJson('/api/auth/session')));
    }

    public function test_salvar_o_proprio_cadastro_nao_perde_as_permissoes(): void
    {
        $sindico = User::factory()->syndic()->create(['email' => 'sindico@condovale.test']);

        $permissions = $this->permissions($this->actingAs($sindico)->patchJson('/api/users/me', [
            'name' => 'Síndica Nova',
            'email' => 'sindico@condovale.test',
        ]), 'data.permissions');

        $this->assertContains(UseCase::AnalyzeOccurrences->value, $permissions);
    }
}
