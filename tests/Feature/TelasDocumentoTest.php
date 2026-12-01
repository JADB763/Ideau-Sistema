<?php

use App\Enums\AcaoDocumento;
use App\Enums\DocumentoStatus;
use App\Enums\DocumentoTipo;
use App\Models\DocumentoEstagio;
use App\Models\Estagio;
use App\Models\Usuario;

beforeEach(function () {
    $this->coordenacao = Usuario::factory()->coordenacao()->create();
    $this->estagio = Estagio::factory()->create();
    $this->aluno = $this->estagio->aluno;
    $this->orientador = $this->estagio->orientador;
});

function criarDocumentoPelaTela(): DocumentoEstagio
{
    test()->actingAs(test()->aluno)->post('/documentos', [
        'tipo' => DocumentoTipo::RelatorioDeEstagio->value,
        'id_estagio' => test()->estagio->id,
        'observacoes' => 'Relato do primeiro mês',
    ])->assertSessionHasNoErrors();

    return DocumentoEstagio::sole();
}

function postarAcaoDoc(Usuario $autor, AcaoDocumento $acao, array $dados = [])
{
    $doc = DocumentoEstagio::sole();

    return test()->actingAs($autor)->post(route('documentos.acoes.store', [$doc, $acao]), $dados + ['revisao' => $doc->revisao]);
}

it('a requisição lista só os estágios do aluno e pré-seleciona o modelo', function () {
    $outro = Estagio::factory()->create();

    $this->actingAs($this->aluno)->get('/documentos/create?tipo='.urlencode(DocumentoTipo::FichaDeAvaliacao->value))
        ->assertOk()
        ->assertSee($this->estagio->titulo)
        ->assertDontSee($outro->titulo)
        ->assertSee('<option value="'.DocumentoTipo::FichaDeAvaliacao->value.'" selected', false);
});

it('mostra a prévia sem salvar e mantém o que foi digitado', function () {
    $this->actingAs($this->aluno)->post('/documentos/previa', [
        'tipo' => DocumentoTipo::PlanoDeAtividades->value,
        'id_estagio' => $this->estagio->id,
        'observacoes' => 'Entregas quinzenais',
    ])->assertOk()
        ->assertSee('Prévia preenchida')
        ->assertSee('PLANO DE ATIVIDADES DE ESTÁGIO')
        ->assertSee($this->aluno->nome_completo)
        ->assertSee('Entregas quinzenais');

    expect(DocumentoEstagio::count())->toBe(0);
});

it('cria o documento e mostra a versão, as ações e o envio por e-mail', function () {
    $doc = criarDocumentoPelaTela();

    $this->get(route('documentos.show', $doc))
        ->assertOk()
        ->assertSee('RELATÓRIO DE ESTÁGIO')
        ->assertSee('Relato do primeiro mês')
        ->assertSee('Encaminhar para análise')
        ->assertSee('Preparar envio por e-mail')
        ->assertSee('mailto:'.rawurlencode($this->orientador->email), false);
});

it('percorre as aprovações pela tela', function () {
    criarDocumentoPelaTela();

    postarAcaoDoc($this->aluno, AcaoDocumento::Enviar)->assertSessionHasNoErrors();
    postarAcaoDoc($this->orientador, AcaoDocumento::Aprovar)->assertSessionHasNoErrors();
    postarAcaoDoc($this->orientador, AcaoDocumento::Aprovar)->assertSessionHasErrors('confirmado');
    postarAcaoDoc($this->orientador, AcaoDocumento::Aprovar, ['confirmado' => '1', 'nota' => 'E-mail do supervisor'])->assertSessionHasNoErrors();
    postarAcaoDoc($this->coordenacao, AcaoDocumento::Aprovar)->assertSessionHasNoErrors();

    expect(DocumentoEstagio::sole()->status)->toBe(DocumentoStatus::Aprovado);
});

it('o formulário da etapa da empresa pede a confirmação da empresa', function () {
    $doc = criarDocumentoPelaTela();
    postarAcaoDoc($this->aluno, AcaoDocumento::Enviar);
    postarAcaoDoc($this->orientador, AcaoDocumento::Aprovar);

    $this->actingAs($this->orientador)->get(route('documentos.acoes.create', [$doc, AcaoDocumento::Aprovar]))
        ->assertOk()
        ->assertSee('A empresa não tem acesso ao sistema')
        ->assertSee('Confirmo que a empresa aprovou este documento.');
});

it('nova versão pela tela preserva a anterior', function () {
    $doc = criarDocumentoPelaTela();

    $this->actingAs($this->aluno)->get(route('documentos.acoes.create', [$doc, AcaoDocumento::Revisar]))->assertSee('Relato do primeiro mês');
    postarAcaoDoc($this->aluno, AcaoDocumento::Revisar, ['observacoes' => 'Relato do segundo mês'])->assertSessionHasNoErrors();

    $this->get(route('documentos.show', $doc))->assertSee('Versão 2')->assertSee('Versão 1')->assertSee('Relato do segundo mês');
});

it('professor não gera documentos e outro aluno não vê o documento', function () {
    $doc = criarDocumentoPelaTela();

    $this->actingAs($this->orientador)->get('/documentos/create')->assertForbidden();
    $this->actingAs($this->orientador)->get(route('documentos.show', $doc))->assertOk();
    $this->actingAs(Usuario::factory()->create())->get(route('documentos.show', $doc))->assertForbidden();
});

it('o estágio mostra seus documentos e o atalho para gerar', function () {
    $doc = criarDocumentoPelaTela();

    $this->actingAs($this->aluno)->get(route('estagios.show', $this->estagio))
        ->assertSee(route('documentos.show', $doc))
        ->assertSee('Gerar documento deste estágio');
    $this->actingAs($this->orientador)->get(route('estagios.show', $this->estagio))
        ->assertDontSee('Gerar documento deste estágio');
});

it('mostra os quatro modelos com o texto', function () {
    $this->actingAs($this->aluno)->get('/modelos')
        ->assertOk()
        ->assertSee(DocumentoTipo::cases()[0]->value)
        ->assertSee('SOLICITAÇÃO DE ENCERRAMENTO')
        ->assertSee('Solicitar documento');
});
