<?php

namespace Tests\Feature;

use App\Models\Produto;
use App\Services\EstoqueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Excluir produto: só o cadastrado por engano (sem histórico). O resto é desativado, para não quebrar a rastreabilidade. */
class ExcluirProdutoTest extends TestCase
{
    use RefreshDatabase;

    public function test_exclui_produto_sem_historico_e_apaga_a_foto(): void
    {
        $disco = Storage::fake(config('gestoque.disco_imagens'));
        $disco->put('produtos/engano.webp', 'foto');
        $produto = Produto::factory()->create(['nome' => 'Cadastrado por engano', 'foto_path' => 'produtos/engano.webp']);

        $this->delete("/produtos/{$produto->id}")
            ->assertRedirect('/produtos')
            ->assertSessionHas('success', 'Produto "Cadastrado por engano" excluído.');

        $this->assertModelMissing($produto);
        $disco->assertMissing('produtos/engano.webp');
    }

    public function test_produto_com_historico_nao_e_excluido(): void
    {
        $produto = Produto::factory()->create();
        app(EstoqueService::class)->entrar($produto, 2); // já movimentou estoque

        $this->delete("/produtos/{$produto->id}")->assertSessionHas('error');

        $this->assertModelExists($produto);
        $this->assertSame(1, $produto->movimentacoes()->count()); // histórico intacto
    }

    public function test_lista_diz_quais_produtos_podem_ser_excluidos(): void
    {
        $this->withoutVite();
        $usado = Produto::factory()->create(['nome' => 'A usado']);
        app(EstoqueService::class)->entrar($usado, 1);
        Produto::factory()->create(['nome' => 'B novo']);

        $this->get('/produtos')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Produtos/Index', false)
            ->where('produtos.0.nome', 'A usado')
            ->where('produtos.0.excluivel', false)
            ->where('produtos.1.nome', 'B novo')
            ->where('produtos.1.excluivel', true));
    }

    public function test_visitante_nao_exclui(): void
    {
        $produto = Produto::factory()->create();
        auth()->logout();

        $this->delete("/produtos/{$produto->id}")->assertRedirect('/login');
        $this->assertModelExists($produto);
    }
}
