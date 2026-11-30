<?php

namespace Tests\Feature;

use App\Models\OccurrenceType;
use App\Models\UnitOccupancy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * DEF-20 — toda resposta que muda um chamado devolve as mesmas relações da
 * listagem.
 *
 * A interface troca a linha da lista pela resposta. "Iniciar análise" vinha sem
 * relação nenhuma, e a ocorrência perdia a categoria na tela; criar, encaminhar
 * e finalizar traziam só parte delas.
 */
class OccurrenceMutationResponseTest extends TestCase
{
    use RefreshDatabase;

    private function assertMesmasRelacoesDaListagem(TestResponse $response, User $morador): void
    {
        $response->assertStatus(201)
            ->assertJsonPath('data.occurrence_type.name', 'Manutenção predial')
            ->assertJsonPath('data.resident.name', $morador->name)
            ->assertJsonPath('data.unit.code', $morador->unit->code)
            // Das pessoas sai só id e nome, como na listagem.
            ->assertJsonMissingPath('data.resident.email');
    }

    public function test_cada_etapa_do_chamado_devolve_tipo_morador_unidade_e_responsavel(): void
    {
        $tipo = OccurrenceType::factory()->create(['name' => 'Manutenção predial', 'employee_can_close' => true]);
        $morador = User::factory()->resident()->create(['name' => 'Ana Silva']);
        UnitOccupancy::factory()->owner()->create(['user_id' => $morador->id]);
        $morador = $morador->fresh();
        $sindico = User::factory()->syndic()->create();
        $funcionario = User::factory()->employee()->create(['name' => 'Pedro Manutenção']);

        $aberta = $this->actingAs($morador)->postJson('/api/occurrences', [
            'title' => 'Vazamento no corredor',
            'description' => 'Há água escorrendo do teto perto do elevador.',
            'occurrence_type_id' => $tipo->id,
        ]);
        $this->assertMesmasRelacoesDaListagem($aberta, $morador);
        $id = $aberta->json('data.id');

        $analise = $this->actingAs($sindico)->patchJson("/api/occurrences/{$id}/status", ['status' => 'analysis']);
        $this->assertMesmasRelacoesDaListagem($analise, $morador);

        $encaminhada = $this->actingAs($sindico)->patchJson("/api/occurrences/{$id}/assign", ['employee_id' => $funcionario->id]);
        $this->assertMesmasRelacoesDaListagem($encaminhada, $morador);
        $encaminhada->assertJsonPath('data.assigned_employee.name', 'Pedro Manutenção');

        $andamento = $this->actingAs($funcionario)->patchJson("/api/occurrences/{$id}", ['status' => 'in_progress']);
        $this->assertMesmasRelacoesDaListagem($andamento, $morador);
        $andamento->assertJsonPath('data.assigned_employee.name', 'Pedro Manutenção');

        $concluida = $this->actingAs($funcionario)->postJson("/api/occurrences/{$id}/finish", ['conclusion' => 'Registro trocado.']);
        $this->assertMesmasRelacoesDaListagem($concluida, $morador);
        $concluida->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.assigned_employee.name', 'Pedro Manutenção');
    }
}
