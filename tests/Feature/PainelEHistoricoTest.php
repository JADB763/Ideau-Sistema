<?php

use App\Enums\AcaoTcc;
use App\Models\Estagio;
use App\Models\Tcc;
use App\Models\Usuario;
use App\Services\TccWorkflow;

beforeEach(function () {
    $this->coordenacao = Usuario::factory()->coordenacao()->create();
    $this->fluxo = app(TccWorkflow::class);
    $this->tcc = $this->fluxo->criarProposta($aluno = Usuario::factory()->create(), [
        'id_professor_orientador' => Usuario::factory()->professor()->create()->id,
        'titulo' => 'TCC do painel',
        'resumo' => 'Resumo',
    ]);
    $this->aluno = $aluno;
    $this->orientador = $this->tcc->orientador;
});

it('mostra em "Aguardando sua ação" só o que cabe a cada um', function () {
    // Proposta: cabe ao aluno solicitar a orientação.
    $this->actingAs($this->aluno)->get('/')->assertSeeInOrder(['Aguardando sua ação', 'TCC do painel', 'Processos em acompanhamento']);
    $this->actingAs($this->orientador)->get('/')->assertSeeInOrder(['Aguardando sua ação', 'Nenhum processo aguardando sua ação', 'Processos em acompanhamento', 'TCC do painel']);

    $this->fluxo->executar($this->tcc, AcaoTcc::Solicitar, $this->aluno, ['revisao' => $this->tcc->revisao]);

    $this->actingAs($this->orientador)->get('/')->assertSeeInOrder(['Aguardando sua ação', 'TCC do painel', 'Processos em acompanhamento']);
    $this->actingAs($this->aluno)->get('/')->assertSeeInOrder(['Aguardando sua ação', 'Nenhum processo aguardando sua ação']);
});

it('conta só os registros visíveis ao usuário', function () {
    Estagio::factory()->count(2)->create();
    $meu = Estagio::factory()->create(['id_aluno' => $this->aluno->id]);

    $this->actingAs($this->aluno)->get('/')->assertSeeInOrder(['Estágios', '1', 'Documentos', '0', 'TCCs', '1']);
    $this->actingAs($this->coordenacao)->get('/')->assertSeeInOrder(['Estágios', '3']);
});

it('o histórico mostra a cada um só os seus processos, com link para o registro', function () {
    $outro = Tcc::factory()->create(['titulo' => 'TCC de outra pessoa']);
    $outro->registrarEvento($outro->aluno, 'Proposta criada');

    $this->actingAs($this->aluno)->get('/historico')
        ->assertOk()
        ->assertSee('TCC: TCC do painel')
        ->assertSee(route('tccs.show', $this->tcc))
        ->assertDontSee('TCC de outra pessoa');

    $this->actingAs($this->coordenacao)->get('/historico')
        ->assertSee('TCC do painel')
        ->assertSee('TCC de outra pessoa');
});

it('mostra os menus de TCC, documentos, histórico e modelos', function () {
    $this->actingAs($this->aluno)->get('/')
        ->assertSee(route('tccs.index'))
        ->assertSee(route('documentos.index'))
        ->assertSee(route('historico'))
        ->assertSee(route('modelos.index'));
});
