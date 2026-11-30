<?php

namespace Tests\Feature;

use App\Console\Commands\PrepareBenchmark;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * O comando que monta a base dos testes de carga só roda contra o MySQL
 * descartável do benchmark, então a suíte não o executa de ponta a ponta. O
 * que dá para prender aqui é o que o quebrou: contar uma tabela que não existe.
 */
class PrepareBenchmarkTest extends TestCase
{
    use RefreshDatabase;

    public function test_toda_tabela_contada_existe_no_schema(): void
    {
        foreach (PrepareBenchmark::TABLES as $key => $table) {
            $this->assertTrue(Schema::hasTable($table), "A contagem {$key} aponta para a tabela {$table}, que não existe.");
        }
    }

    public function test_recusa_qualquer_banco_que_nao_seja_o_do_benchmark(): void
    {
        $this->artisan('benchmark:prepare', ['profile' => 'small'])
            ->expectsOutput('Only the isolated MySQL database condovale_benchmark is accepted.')
            ->assertExitCode(1);

        $this->assertSame(0, DB::table('users')->count());
    }
}
