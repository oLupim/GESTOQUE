<?php

use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\EntradaController;
use App\Http\Controllers\EstoqueController;
use App\Http\Controllers\IconeController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\ProdutoController;
use App\Http\Controllers\VendaController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\MotocicletaController;
use App\Http\Controllers\OrdemServicoController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ConfiguracaoController;
use App\Http\Controllers\FiscalController;
use App\Http\Controllers\RelatorioController;
use App\Http\Controllers\UsuarioController;


// Pública: clientes veem as peças disponíveis sem login.
Route::get('/catalogo', [CatalogoController::class, 'index'])->name('catalogo');

// Pública: ícone da tela inicial do celular (logo da oficina ou "G" do Gestoque).
Route::get('/icone/{tamanho}.png', [IconeController::class, 'show'])->whereNumber('tamanho')->name('icone');

   Route::middleware('guest')->group(function () {
       Route::get('/login', [LoginController::class, 'create'])->name('login');
       Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1');
   });

   

   Route::middleware('auth')->group(function () {
       Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

        Route::redirect('/', '/dashboard');
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/produtos', [ProdutoController::class, 'index'])->name('produtos.index');

        Route::post('/produtos', [ProdutoController::class, 'store'])->name('produtos.store');
        // Texto lido na foto da embalagem (no celular) → sugestões de nome, marca e categoria.
        Route::post('/produtos/interpretar-embalagem', [ProdutoController::class, 'interpretarEmbalagem'])->middleware('throttle:30,1')->name('produtos.embalagem');
        // POST (e não PUT) porque o PHP não lê arquivo enviado por PUT.
        Route::post('/produtos/{produto}/foto', [ProdutoController::class, 'foto'])->name('produtos.foto');
        Route::put('/produtos/{produto}', [ProdutoController::class, 'update'])->name('produtos.update');
        // Só exclui produto sem histórico (cadastrado por engano); os outros são desativados.
        Route::delete('/produtos/{produto}', [ProdutoController::class, 'destroy'])->name('produtos.destroy');

        Route::get('/estoque', [EstoqueController::class, 'index'])->name('estoque.index');

        Route::post('/estoque/movimentacoes', [EstoqueController::class, 'store'])->name('estoque.movimentar');

        Route::get('/entradas', [EntradaController::class, 'index'])->name('entradas.index');

        Route::post('/entradas', [EntradaController::class, 'store'])->name('entradas.store');

        Route::post('/vendas', [VendaController::class, 'store'])->name('vendas.store');

        Route::post('/vendas/{venda}/cancelar', [VendaController::class, 'cancelar'])->name('vendas.cancelar');

        Route::get('/vendas', [VendaController::class, 'index'])->name('vendas.index');

        Route::get('/vendas/nova', [VendaController::class, 'create'])->name('vendas.create');

        Route::get('/clientes', [ClienteController::class, 'index'])->name('clientes.index');
        Route::post('/clientes', [ClienteController::class, 'store'])->name('clientes.store');
        Route::put('/clientes/{cliente}', [ClienteController::class, 'update'])->name('clientes.update');

        Route::get('/motocicletas', [MotocicletaController::class, 'index'])->name('motocicletas.index');
        Route::post('/motocicletas', [MotocicletaController::class, 'store'])->name('motocicletas.store');
        Route::put('/motocicletas/{motocicleta}', [MotocicletaController::class, 'update'])->name('motocicletas.update');


        Route::get('/servicos', [OrdemServicoController::class, 'index'])->name('servicos.index');
        Route::post('/servicos', [OrdemServicoController::class, 'store'])->name('servicos.store');
        Route::get('/servicos/{os}', [OrdemServicoController::class, 'show'])->name('servicos.show');
        Route::put('/servicos/{os}', [OrdemServicoController::class, 'update'])->name('servicos.update');
        Route::post('/servicos/{os}/status', [OrdemServicoController::class, 'status'])->name('servicos.status');
        Route::post('/servicos/{os}/cancelar', [OrdemServicoController::class, 'cancelar'])->name('servicos.cancelar');
        Route::post('/servicos/{os}/pecas', [OrdemServicoController::class, 'adicionarPeca'])->name('servicos.pecas.store');
        Route::delete('/servicos/{os}/pecas/{item}', [OrdemServicoController::class, 'removerPeca'])->name('servicos.pecas.destroy');

        Route::get('/configuracoes', [ConfiguracaoController::class, 'edit']);
        Route::put('/configuracoes/perfil', [ConfiguracaoController::class, 'perfil']);
        Route::put('/configuracoes/senha', [ConfiguracaoController::class, 'senha']);
        Route::put('/configuracoes/fiscal', [ConfiguracaoController::class, 'fiscal']);
        // Só administrador: dados da oficina e contas de acesso.
        Route::middleware('can:administrar')->group(function () {
            Route::post('/configuracoes/empresa', [ConfiguracaoController::class, 'empresa']);

            Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
            Route::post('/usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
            Route::put('/usuarios/{usuario}', [UsuarioController::class, 'update'])->name('usuarios.update');
        });
        
        Route::get('/fiscal', [FiscalController::class, 'index']);
        Route::get('/fiscal/{documento}/{tipo}', [FiscalController::class, 'arquivo'])->whereIn('tipo', ['xml', 'pdf']);
        Route::post('/vendas/{venda}/nfce', [FiscalController::class, 'emitir'])->middleware('throttle:10,1');

        Route::get('/relatorios', [RelatorioController::class, 'index']);
   });