<?php

use App\Http\Controllers\Admin\AdministrativoController;
use App\Http\Controllers\AgenteController;
use App\Http\Controllers\AuthController; // <--- Adicione esta linha
use App\Http\Controllers\ChecklistController;
use App\Http\Controllers\ChecklistItemController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\ConcedenteController;
use App\Http\Controllers\ContaBancariaController;
use App\Http\Controllers\ContratoAditivoController;
use App\Http\Controllers\ContratoController;
use App\Http\Controllers\ConvenioAditivoController;
use App\Http\Controllers\ConvenioController;
use App\Http\Controllers\ConvenioCronogramaController;
use App\Http\Controllers\ConvenioFinanceiroController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemandaController;
use App\Http\Controllers\FonteRecursoController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LicitacaoController;
use App\Http\Controllers\LicitacaoParticipanteController;
use App\Http\Controllers\MedicaoController;
use App\Http\Controllers\MunicipioController;
use App\Http\Controllers\ObrasController;
use App\Http\Controllers\OcupacaoController;
use App\Http\Controllers\PagamentoMedicaoController;
use App\Http\Controllers\ProjetoArquivoController;
use App\Http\Controllers\ProjetoController;
use App\Http\Controllers\RelatorioController;
use App\Http\Controllers\SecretariaController;
use App\Http\Controllers\TimelineController;
use App\Http\Controllers\TipoResponsabilidadeController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Login
Route::get('login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('login', [AuthController::class, 'login'])->name('login.store');

/*
|--------------------------------------------------------------------------
| Área administrativa (só Master, com a senha do administrativo)
|--------------------------------------------------------------------------
| Link "Administrativo" no rodapé da tela de escolher a base: bases dos municípios com as obras,
| Central de Atualizações e Cobranças. A senha é só do administrativo (não é a do login):
| fica em sgo_configuracoes (database/sql/2026-11-26-administrativo.sql) e é definida no
| servidor com "php artisan sgo:senha-administrativo". Vale 30 minutos sem uso.
*/
Route::middleware(['auth', 'master'])->prefix('administrativo')->name('administrativo.')->group(function () {
    Route::get('/', [AdministrativoController::class, 'index'])->name('index'); // bloqueada: pede a senha
    Route::post('/entrar', [AdministrativoController::class, 'entrar'])->name('entrar');
    Route::post('/bloquear', [AdministrativoController::class, 'bloquear'])->name('bloquear');
    Route::post('/trocar-senha', [AdministrativoController::class, 'trocarSenha'])->middleware('administrativo')->name('trocar-senha');
});

// Bases dos municípios (gestão): antes ficavam abertas, sem login. Agora só na área administrativa.
Route::middleware(['auth', 'master', 'administrativo'])->group(function () {
    Route::resource('clientes', ClienteController::class)->except(['show', 'destroy']);
    Route::post('clientes/{cliente}/vincular', [ClienteController::class, 'vincularUsuario'])->name('clientes.vincular');
    Route::post('clientes/{cliente}/usuarios/{user}/update-permissao', [ClienteController::class, 'updatePermissao'])->name('clientes.usuarios.update');
    Route::delete('clientes/{cliente}/usuarios/{user}/desvincular', [ClienteController::class, 'desvincularUsuario'])->name('clientes.usuarios.desvincular');
});

Route::get('register', [AuthController::class, 'showRegisterForm'])->name('register.create');
Route::post('register', [AuthController::class, 'register'])->name('register.store');
Route::middleware(['auth'])->group(function () {
    Route::get('/escolher-municipio', [AuthController::class, 'showEscolherMunicipio'])->name('municipio.escolher');
    Route::get('/selecionar-municipio/{id}', [AuthController::class, 'selecionarMunicipio'])->name('municipio.selecionar');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::middleware(['auth', 'check.municipio'])->group(function () {

    Route::post('contratos/upload-arquivo', [ContratoController::class, 'uploadArquivo'])->name('contratos.upload_arquivo');
    Route::delete('contratos/delete-arquivo/{id}', [ContratoController::class, 'deleteArquivo'])->name('contratos.delete_arquivo');
    Route::post('/obras/arquivo-upload', [ObrasController::class, 'uploadTradicional'])->name('obras.upload_tradicional');
    Route::post('/convenios/arquivo-upload', [ConvenioController::class, 'uploadArquivo'])->name('convenios.upload_arquivo');
    Route::delete('/obras/arquivo/{id}', [ObrasController::class, 'deleteArquivo'])->name('obras.delete_arquivo');
    Route::delete('/convenios/arquivo/{id}', [ConvenioController::class, 'deleteArquivo'])->name('convenios.delete_arquivo');
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('aditivos/{aditivo}/detalhes', [ContratoAditivoController::class, 'show'])->name('contratos.aditivos.show');
    // Users
    Route::resource('users', UserController::class)->except(['show']);
    Route::get('users/logados', [UserController::class, 'logados'])->name('users.logados');

    // Ocupação
    Route::resource('ocupacao', OcupacaoController::class)->parameters(['ocupacao' => 'ocupacao']);
    Route::patch('ocupacao/{ocupacao}/toggle-status', [OcupacaoController::class, 'toggleStatus'])->name('ocupacao.toggleStatus');

    // Agentes
    Route::resource('agentes', AgenteController::class);
    Route::patch('agentes/{agente}/toggle-status', [AgenteController::class, 'toggleStatus'])->name('agentes.toggleStatus');

    // Fontes
    Route::resource('fontes', FonteRecursoController::class);

    // Projetos
    Route::resource('projetos', ProjetoController::class);
    Route::patch('/projetos/{projeto}/status', [ProjetoController::class, 'updateStatus'])->name('projetos.updateStatus');

    Route::get('obras/relatorio', [ObrasController::class, 'relatorio'])->name('obras.relatorio');
    // Obras
    Route::resource('obras', ObrasController::class);
    Route::post('obras/{obra}/iniciar-projeto', [ObrasController::class, 'iniciarProjeto'])->name('obras.iniciarProjeto');

    // Demandas
    Route::resource('demandas', DemandaController::class);

    // Checklists vinculados à demanda
    Route::post('/demandas/{demanda}/checklists', [ChecklistController::class, 'store'])->name('checklists.store');
    Route::put('/checklists/{checklist}', [ChecklistController::class, 'update'])->name('checklists.update');
    Route::delete('/checklists/{checklist}', [ChecklistController::class, 'destroy'])->name('checklists.destroy');

    // Itens do checklist
    Route::post('/checklists/{checklist}/itens', [ChecklistItemController::class, 'store'])->name('checklist-itens.store');
    Route::put('/itens/{item}/toggle', [ChecklistItemController::class, 'toggle'])->name('checklist-itens.toggle');
    Route::put('/itens/{item}', [ChecklistItemController::class, 'update'])->name('checklist-itens.update');
    Route::delete('/itens/{item}', [ChecklistItemController::class, 'destroy'])->name('checklist-itens.destroy');

    // Contratos
    Route::resource('contratos', ContratoController::class);
    // Arquivos do Contrato
    Route::post('/contratos/arquivo/upload', [ContratoController::class, 'uploadArquivo'])->name('contratos.uploadArquivo');
    Route::delete('/contratos/arquivo/{id}', [ContratoController::class, 'deleteArquivo'])->name('contratos.deleteArquivo');
    Route::prefix('contratos/{contrato}')->name('contratos.')->group(function () {
        Route::get('aditivos', [ContratoAditivoController::class, 'index'])->name('aditivos.index');
        Route::get('aditivos/create', [ContratoAditivoController::class, 'create'])->name('aditivos.create');
        Route::post('aditivos', [ContratoAditivoController::class, 'store'])->name('aditivos.store');
    });
    Route::get('aditivos/{aditivo}/edit', [ContratoAditivoController::class, 'edit'])->name('contratos.aditivos.edit');
    Route::put('aditivos/{aditivo}', [ContratoAditivoController::class, 'update'])->name('contratos.aditivos.update');
    Route::delete('aditivos/{aditivo}', [ContratoAditivoController::class, 'destroy'])->name('contratos.aditivos.destroy');

    // Mude de download_massa para downloadMassa
    Route::post('arquivos/download-massa', [ProjetoArquivoController::class, 'downloadMassa'])
        ->name('arquivos.downloadMassa');
    // ASSINAR CONTRATO (nome: contratos.assinar)
    Route::get('contratos/{contrato}/assinar', [ContratoController::class, 'assinar'])
        ->name('contratos.assinar');
    Route::get('arquivos/buscar-objetos', [ProjetoArquivoController::class, 'buscarObjetos'])
        ->name('arquivos.buscar_objetos');
    // ===== Convênios =====
    // Portal / integrações
    Route::get('/convenios/portal/estadual', [ConvenioController::class, 'portalEstadual'])->name('convenios.portal.estadual');
    Route::get('/convenios/portal/estadual/fetch', [ConvenioController::class, 'portalEstadualFetch'])->name('convenios.portal.estadual.fetch');

    Route::get('/convenios/portal/processo', [ConvenioController::class, 'portalProcForm'])->name('convenios.portal.processo');
    Route::get('/convenios/portal/processo/fetch', [ConvenioController::class, 'portalProcFetch'])->name('convenios.portal.processo.fetch');
    Route::post('/convenios/portal/import', [ConvenioController::class, 'portalImport'])->name('convenios.portal.import');

    // Resource principal dos convênios
    Route::resource('convenios', ConvenioController::class);
    Route::get('convenios/{convenio}/download', [ConvenioController::class, 'download'])->name('convenios.download');
    Route::post('/demandas/upload-arquivo', [DemandaController::class, 'uploadArquivo'])->name('demandas.upload_arquivo');
    // Vínculos do Convênio (ANINHADOS) — nomeados com prefixo 'convenios.'
    Route::prefix('convenios/{convenio}')
        ->name('convenios.')
        ->group(function () {
            // Financeiro: convenios.financeiro.*
            Route::resource('financeiro', ConvenioFinanceiroController::class)->except(['show']);

            // Aditivos: convenios.aditivos.*
            Route::get('aditivos', [ConvenioAditivoController::class, 'index'])->name('aditivos.index');
            Route::get('aditivos/create', [ConvenioAditivoController::class, 'create'])->name('aditivos.create');
            Route::post('aditivos', [ConvenioAditivoController::class, 'store'])->name('aditivos.store');
            Route::get('aditivos/{aditivo}/edit', [ConvenioAditivoController::class, 'edit'])->name('aditivos.edit');
            Route::put('aditivos/{aditivo}', [ConvenioAditivoController::class, 'update'])->name('aditivos.update');
            Route::delete('aditivos/{aditivo}', [ConvenioAditivoController::class, 'destroy'])->name('aditivos.destroy');
            Route::resource('contas', ContaBancariaController::class)->shallow();

            Route::patch('cronograma/{cronograma}/executar',
                [ConvenioCronogramaController::class, 'executar']
            )->name('cronograma.executar');
            Route::resource('cronograma', ConvenioCronogramaController::class)->except(['show']);
        });
    Route::resource('tipos-responsabilidade', TipoResponsabilidadeController::class)
        ->parameters(['tipos-responsabilidade' => 'tipo'])
        ->names('tipos-responsabilidade');
    // Concedentes
    Route::resource('concedentes', ConcedenteController::class);

    Route::resource('arquivos', ProjetoArquivoController::class)->except(['show']);

    Route::get('arquivos/relatorio',
        [ProjetoArquivoController::class, 'relatorio']
    )->name('arquivos.relatorio');

    Route::get('arquivos/relatorio-pdf',
        [ProjetoArquivoController::class, 'relatorioArquivosPdf']
    )->name('arquivos.relatorio.pdf');
    Route::get('licitacoes/relatorio', [LicitacaoController::class, 'relatorio'])->name('licitacoes.relatorio');

    Route::resource('licitacoes', LicitacaoController::class)->parameters([
        'licitacoes' => 'licitacao',
    ]);
    Route::get('/projetos/{projeto}/relatorio', [ProjetoController::class, 'relatorio'])
        ->name('projetos.relatorio');

    Route::post('/licitacoes/upload', [LicitacaoController::class, 'uploadLicitacao'])->name('licitacoes.upload');
    // (opcional) exportar PDF
    Route::get('/projetos/{projeto}/relatorio.pdf', [ProjetoController::class, 'relatorioPdf'])
        ->name('projetos.relatorio.pdf');

    Route::prefix('licitacoes/{licitacao}')
        ->name('licitacoes.')
        ->group(function () {

            Route::post('gerar-contrato', [ContratoController::class, 'gerarDaLicitacao'])
                ->name('gerarContrato'); // nome final: licitacoes.gerarContrato
            Route::get('participantes', [LicitacaoParticipanteController::class, 'index'])
                ->name('participantes.index');

            Route::get('participantes/create', [LicitacaoParticipanteController::class, 'create'])
                ->name('participantes.create');

            Route::post('participantes', [LicitacaoParticipanteController::class, 'store'])
                ->name('participantes.store');

            Route::get('participantes/{participante}/edit', [LicitacaoParticipanteController::class, 'edit'])
                ->name('participantes.edit');

            Route::put('participantes/{participante}', [LicitacaoParticipanteController::class, 'update'])
                ->name('participantes.update');

            Route::delete('participantes/{participante}', [LicitacaoParticipanteController::class, 'destroy'])
                ->name('participantes.destroy');

            Route::post('participantes/{participante}/vencedora', [LicitacaoParticipanteController::class, 'definirVencedora'])
                ->name('participantes.vencedora');

        });
    Route::post('/projetos/executar', [ProjetoController::class, 'executar'])
        ->name('projetos.executar');

    Route::prefix('municipios')->name('municipios.')->group(function () {
        Route::get('/', [MunicipioController::class, 'index'])->name('index');
        Route::get('/create', [MunicipioController::class, 'create'])->name('create');
        Route::post('/', [MunicipioController::class, 'store'])->name('store');
        Route::get('/{municipio}/edit', [MunicipioController::class, 'edit'])->name('edit');
        Route::put('/{municipio}', [MunicipioController::class, 'update'])->name('update');
        Route::delete('/{municipio}', [MunicipioController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('relatorios')->group(function () {
        // Tela principal onde o usuário escolhe o que quer no relatório
        Route::get('/', [RelatorioController::class, 'index'])->name('relatorios.index');
        Route::get('/obra/{id}/individual', [RelatorioController::class, 'fichaIndividual'])->name('relatorios.obra.individual');
        // Relatório Geral de Obras (Visualização e Excel no mesmo método via 'acao')
        // Rota para o Dossiê Individual do Convênio
        Route::get('/convenio/{id}/individual', [App\Http\Controllers\RelatorioController::class, 'fichaIndividualConvenio'])
            ->name('relatorios.convenio.individual');
        Route::match(['get', 'post'], '/geral-obras', [RelatorioController::class, 'relatorioGeral'])->name('relatorios.geral');
        Route::get('/geral-obras/pdf', [RelatorioController::class, 'relatorioGeralPdf'])->name('relatorios.geral.pdf');
        Route::match(['get', 'post'], '/demandas', [RelatorioController::class, 'relatorioDemandas'])->name('relatorios.demandas');
        Route::get('/demanda/{id}/individual', [RelatorioController::class, 'fichaIndividualDemanda'])->name('relatorios.demanda.individual');
        // NOVO: Relatório de Convênios (Visualização e Excel)
        Route::match(['get', 'post'], '/agentes', [RelatorioController::class, 'relatorioAgentes'])->name('relatorios.agentes');
        Route::get('/agente/{id}/individual', [RelatorioController::class, 'fichaIndividualAgente'])->name('relatorios.agente.individual');
        Route::match(['get', 'post'], '/medicoes', [RelatorioController::class, 'relatorioMedicoes'])->name('relatorios.medicoes');
        Route::match(['get', 'post'], '/convenios', [RelatorioController::class, 'relatorioConvenios'])->name('relatorios.convenios');
        Route::get('/convenios/pdf', [RelatorioController::class, 'relatorioConveniosPdf'])->name('relatorios.convenios.pdf');

        Route::match(['get', 'post'], '/contratos', [RelatorioController::class, 'relatorioContratos'])->name('relatorios.contratos');

        Route::get('/medicao-individual/{id}', [App\Http\Controllers\RelatorioController::class, 'fichaIndividualMedicao'])
            ->name('relatorios.medicao.individual');
        Route::get('/contrato-individual/{id}', [RelatorioController::class, 'fichaIndividualContrato'])->name('relatorios.contrato.individual');
        Route::match(['get', 'post'], '/licitacoes', [RelatorioController::class, 'relatorioLicitacoes'])->name('relatorios.licitacoes');
        Route::get('/licitacao/{id}/individual', [RelatorioController::class, 'fichaIndividualLicitacao'])->name('relatorios.licitacao.individual');
    });
    Route::get('convenios/relatorio', [ConvenioController::class, 'relatorio'])->name('convenios.relatorio');
    Route::get('convenios/relatorio/geral', [\App\Http\Controllers\ConvenioController::class, 'geral'])
        ->name('convenios.relatorios.geral');
    Route::post('/obras/importar-url', [ObrasController::class, 'importarPorUrl'])->name('obras.importar-url');
    Route::get('convenios/relatorio/individual', [\App\Http\Controllers\ConvenioController::class, 'individual'])
        ->name('convenios.relatorios.individual');

    Route::get('convenios/relatorio/individual/{convenio}', [\App\Http\Controllers\ConvenioController::class, 'individualView'])
        ->name('convenios.relatorios.individual.show');

    Route::get('demandas/relatorio/geral', [DemandaController::class, 'relatorioGeral'])
        ->name('demandas.relatorios.geral');

    Route::resource('secretaria', SecretariaController::class);

    Route::get('/timeline', [\App\Http\Controllers\TimelineController::class, 'index'])->name('timeline.index');
    Route::get('/timeline/relatorio', [TimelineController::class, 'relatorio'])
        ->name('timeline.relatorio');

    Route::get('/obras/relatorios/geral', [ObrasController::class, 'geral'])
        ->name('obras.relatorios.geral');

    // Relatório individual (seleção ou visualização)
    Route::get('/obras/relatorios/individual', [ObrasController::class, 'individual'])
        ->name('obras.relatorios.individual');
    Route::resource('medicoes', \App\Http\Controllers\MedicaoController::class)
        ->parameters(['medicoes' => 'medicao']);
    Route::post('medicoes/{medicao}/upload', [MedicaoController::class, 'upload'])
    ->name('medicoes.upload');

    // remover arquivo (opcional)
    Route::delete('medicoes/{medicao}/arquivo', [\App\Http\Controllers\MedicaoController::class, 'removerArquivo'])
        ->name('medicoes.arquivo.remover');

    Route::prefix('medicoes/{medicao}')->group(function () {
        Route::get('pagamentos', [\App\Http\Controllers\PagamentoMedicaoController::class, 'index'])
            ->name('medicoes.pagamentos.index');

        Route::get('pagamentos/create', [PagamentoMedicaoController::class, 'create'])
            ->name('medicoes.pagamentos.create');

        Route::post('pagamentos', [PagamentoMedicaoController::class, 'store'])
            ->name('medicoes.pagamentos.store');

        Route::get('pagamentos/{pagamento}/edit', [PagamentoMedicaoController::class, 'edit'])
            ->name('medicoes.pagamentos.edit');

        Route::put('pagamentos/{pagamento}', [PagamentoMedicaoController::class, 'update'])
            ->name('medicoes.pagamentos.update');

        Route::delete('pagamentos/{pagamento}', [PagamentoMedicaoController::class, 'destroy'])
            ->name('medicoes.pagamentos.destroy');

        // remover 1 comprovante
        Route::delete('pagamentos/{pagamento}/arquivos/{arquivo}', [PagamentoMedicaoController::class, 'destroyComprovante'])
            ->name('medicoes.pagamentos.arquivos.destroy');
    });
    Route::prefix('licitacoes')->name('licitacoes.')->group(function () {
        // Rota para abrir a tela de lances
        Route::get('{licitacao}/lances', [LicitacaoController::class, 'lances'])->name('lances');

        Route::get('{licitacao}/lances/create', [LicitacaoController::class, 'createLance'])->name('lances.create');
        // Rota para salvar um lance (POST)
        Route::post('{licitacao}/lances', [LicitacaoController::class, 'storeLance'])->name('lances.store');

        Route::get('{licitacao}/lances/{lance}/edit', [LicitacaoController::class, 'editLance'])->name('lances.edit');
        Route::put('{licitacao}/lances/{lance}', [LicitacaoController::class, 'updateLance'])->name('lances.update');
        // Rota para excluir um lance (opcional, mas recomendado)
        Route::delete('lances/{lance}', [LicitacaoController::class, 'destroyLance'])->name('lances.destroy');
    });
    Route::get('/obras/licitacoes-sem-obra', [ObrasController::class, 'licitacoesSemObra'])
        ->name('obras.licitacoes-sem-obra');

    Route::post('/obras/{obra}/vincular-licitacao', [ObrasController::class, 'vincularLicitacao'])
        ->name('obras.vincular-licitacao');

    Route::get('/obras/licitacoes-disponiveis', [ObrasController::class, 'licitacoesDisponiveis'])
        ->name('obras.licitacoes-disponiveis');
    Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard.index');

    // Se decidires usar o carregamento de gráficos via JSON futuramente (como no exemplo anterior)
    Route::get('/dashboard/data', [DashboardController::class, 'data'])->name('dashboard.data');
    Route::get('/mapa-obras', [\App\Http\Controllers\MapaObrasController::class, 'index'])->name('obras.mapa');

    // Consulta geral: tudo do sistema e os vinculos de cada item, mais o relatorio geral das obras
    Route::get('/consulta-geral', [\App\Http\Controllers\ConsultaGeralController::class, 'index'])->name('consulta-geral.index');
    Route::get('/consulta-geral/relatorio', [\App\Http\Controllers\ConsultaGeralController::class, 'relatorio'])->name('consulta-geral.relatorio');
    Route::get('/consulta-geral/{tipo}/{id}', [\App\Http\Controllers\ConsultaGeralController::class, 'ficha'])
        ->whereIn('tipo', ['obra', 'projeto', 'convenio', 'licitacao', 'contrato', 'medicao'])->whereNumber('id')
        ->name('consulta-geral.ficha');
    Route::post('/agentes/ajax', [AgenteController::class, 'storeAjax'])->name('agentes.store.ajax');
    Route::delete('/obras/{obra}/desvincular-licitacao/{licitacao}', [ObrasController::class, 'desvincularLicitacao'])
        ->name('obras.desvincular-licitacao');
    // Rotas para salvar via AJAX de dentro do create da Obra
    Route::post('convenios/store-ajax', [App\Http\Controllers\ConvenioController::class, 'storeAjax'])->name('convenios.store_ajax');
    Route::post('licitacoes/store-ajax', [App\Http\Controllers\LicitacaoController::class, 'storeAjax'])->name('licitacoes.store_ajax');
}

);
