<?php

use App\Enums\AcaoTcc;
use App\Enums\TccStatus;
use App\Models\Tcc;
use App\Models\Usuario;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->coordenacao = Usuario::factory()->coordenacao()->create();
    $this->aluno = Usuario::factory()->create();
    $this->orientador = Usuario::factory()->professor()->create();
    [$this->avaliador1, $this->avaliador2] = Usuario::factory()->professor()->count(2)->create()->all();
});

function pdfTela(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('meu-tcc.pdf', "%PDF-1.4\n%%EOF\n");
}

/**
 * Envia a ação pela tela, com a revisão atual.
 */
function postarAcao(Usuario $autor, AcaoTcc $acao, array $dados = [])
{
    $tcc = Tcc::sole();

    return test()->actingAs($autor)->post(route('tccs.acoes.store', [$tcc, $acao]), $dados + ['revisao' => $tcc->revisao]);
}

function propostaPelaTela(): Tcc
{
    test()->actingAs(test()->aluno)->post('/tccs', [
        'id_professor_orientador' => test()->orientador->id,
        'titulo' => 'Gestão de estágios',
        'resumo' => 'Resumo da proposta',
    ]);

    return Tcc::sole();
}

it('o aluno cria a proposta pela tela e vê a próxima ação', function () {
    $tcc = propostaPelaTela();

    $this->get(route('tccs.show', $tcc))
        ->assertOk()
        ->assertSee('Gestão de estágios')
        ->assertSee('Solicitar orientação')
        ->assertSee('Editar proposta');
});

it('percorre o fluxo pela tela, do pedido de orientação à homologação', function () {
    propostaPelaTela();

    postarAcao($this->aluno, AcaoTcc::Solicitar)->assertRedirect()->assertSessionHasNoErrors();
    postarAcao($this->orientador, AcaoTcc::Aceitar)->assertSessionHasNoErrors();
    postarAcao($this->coordenacao, AcaoTcc::AprovarOrientacao)->assertSessionHasNoErrors();
    postarAcao($this->orientador, AcaoTcc::Reuniao, ['data' => '2026-03-10', 'nota' => 'Primeira reunião'])->assertSessionHasNoErrors();
    postarAcao($this->aluno, AcaoTcc::Versao, ['titulo' => 'Gestão de estágios v1', 'pdf' => pdfTela()])->assertSessionHasNoErrors();
    postarAcao($this->orientador, AcaoTcc::Liberar)->assertSessionHasNoErrors();
    postarAcao($this->aluno, AcaoTcc::SolicitarDefesa)->assertSessionHasNoErrors();
    postarAcao($this->coordenacao, AcaoTcc::AutorizarDefesa)->assertSessionHasNoErrors();
    postarAcao($this->coordenacao, AcaoTcc::Agendar, [
        'data' => '2026-12-10', 'hora' => '19:30', 'local' => 'Auditório', 'avaliador1' => $this->avaliador1->id, 'avaliador2' => $this->avaliador2->id,
    ])->assertSessionHasNoErrors();
    foreach ([[$this->orientador, 9], [$this->avaliador1, 8], [$this->avaliador2, 7]] as [$professor, $nota]) {
        postarAcao($professor, AcaoTcc::Avaliar, ['nota_banca' => $nota])->assertSessionHasNoErrors();
    }
    postarAcao($this->coordenacao, AcaoTcc::RegistrarAta, ['nota_minima' => 7])->assertSessionHasNoErrors();
    postarAcao($this->coordenacao, AcaoTcc::Concluir)->assertSessionHasNoErrors();

    $tcc = Tcc::sole();
    expect($tcc->status)->toBe(TccStatus::Concluido);

    $this->actingAs($this->aluno)->get(route('tccs.show', $tcc))
        ->assertOk()
        ->assertSee('10/12/2026')->assertSee('19:30')->assertSee('Auditório')
        ->assertSee('8,00')->assertSee('Aprovado')
        ->assertSee('Primeira reunião')
        ->assertSee('Baixar PDF')
        ->assertSee('Resultado homologado');
});

it('mostra o formulário de cada etapa só para quem pode fazê-la', function () {
    $tcc = propostaPelaTela();
    postarAcao($this->aluno, AcaoTcc::Solicitar);

    $this->actingAs($this->orientador)->get(route('tccs.acoes.create', [$tcc, AcaoTcc::Aceitar]))
        ->assertOk()->assertSee('Aceitar orientação')->assertDontSee('Confirmo que estou registrando');

    $this->actingAs($this->coordenacao)->get(route('tccs.acoes.create', [$tcc, AcaoTcc::Aceitar]))
        ->assertOk()->assertSee('Confirmo que estou registrando');

    $this->actingAs($this->aluno)->get(route('tccs.acoes.create', [$tcc, AcaoTcc::Aceitar]))
        ->assertRedirect(route('tccs.show', $tcc))->assertSessionHasErrors('acao');
});

it('recusa pela tela a ação de quem não é responsável', function () {
    propostaPelaTela();
    postarAcao($this->aluno, AcaoTcc::Solicitar);

    postarAcao($this->avaliador1, AcaoTcc::Aceitar)->assertForbidden();
});

it('responde 404 para uma ação que não existe', function () {
    $tcc = propostaPelaTela();

    $this->get("/tccs/{$tcc->id}/acoes/inventada")->assertNotFound();
});

it('esconde o TCC de quem não participa', function () {
    $tcc = propostaPelaTela();

    $this->actingAs(Usuario::factory()->create())->get(route('tccs.show', $tcc))->assertForbidden();
    // Confere pelo link do TCC: o título coincide com o rodapé ("Gestão de estágios e TCC").
    $this->actingAs($this->avaliador1)->get('/tccs')->assertDontSee(route('tccs.show', $tcc));
    $this->actingAs($this->orientador)->get('/tccs')->assertSee(route('tccs.show', $tcc));
});

it('baixa o PDF enviado, conferindo a integridade e a permissão', function () {
    $tcc = propostaPelaTela();
    foreach ([[$this->aluno, AcaoTcc::Solicitar], [$this->orientador, AcaoTcc::Aceitar], [$this->coordenacao, AcaoTcc::AprovarOrientacao]] as [$autor, $acao]) {
        postarAcao($autor, $acao);
    }
    postarAcao($this->aluno, AcaoTcc::Versao, ['titulo' => 'Final', 'pdf' => pdfTela()]);
    $versao = $tcc->versoes()->sole();

    $this->actingAs($this->orientador)->get(route('tccs.versoes.pdf', [$tcc, $versao]))
        ->assertOk()->assertDownload("TCC-{$tcc->id}-versao-1.pdf");

    $this->actingAs(Usuario::factory()->create())->get(route('tccs.versoes.pdf', [$tcc, $versao]))->assertForbidden();

    Storage::disk('local')->put($versao->anexo->caminho, 'arquivo adulterado');
    $this->actingAs($this->orientador)->get(route('tccs.versoes.pdf', [$tcc, $versao]))->assertNotFound();
});

it('não baixa versão de outro TCC pela URL', function () {
    $tcc = propostaPelaTela();
    $outro = Tcc::factory()->create();
    $versaoDoOutro = $outro->logs()->create(['tipo' => 'Versão', 'id_usuario' => $outro->id_aluno, 'titulo' => 'x', 'comentario' => '']);

    $this->actingAs($this->aluno)->get(route('tccs.versoes.pdf', [$tcc, $versaoDoOutro]))->assertNotFound();
});

it('mostra as notas ao aluno só depois da ata', function () {
    $tcc = propostaPelaTela();
    foreach ([[$this->aluno, AcaoTcc::Solicitar], [$this->orientador, AcaoTcc::Aceitar], [$this->coordenacao, AcaoTcc::AprovarOrientacao]] as [$autor, $acao]) {
        postarAcao($autor, $acao);
    }
    postarAcao($this->aluno, AcaoTcc::Versao, ['titulo' => 'Final', 'pdf' => pdfTela()]);
    postarAcao($this->orientador, AcaoTcc::Liberar);
    postarAcao($this->aluno, AcaoTcc::SolicitarDefesa);
    postarAcao($this->coordenacao, AcaoTcc::AutorizarDefesa);
    postarAcao($this->coordenacao, AcaoTcc::Agendar, ['data' => '2026-12-10', 'hora' => '14:00', 'local' => 'Sala 1', 'avaliador1' => $this->avaliador1->id, 'avaliador2' => $this->avaliador2->id]);
    postarAcao($this->avaliador1, AcaoTcc::Avaliar, ['nota_banca' => 6.5]);

    $this->actingAs($this->aluno)->get(route('tccs.show', $tcc))->assertDontSee('6,50');
    $this->actingAs($this->avaliador2)->get(route('tccs.show', $tcc))->assertSee('6,50')->assertSee('Registrar nota');
});

it('devolve com mensagem quando a tela está desatualizada', function () {
    $tcc = propostaPelaTela();
    $revisaoAntiga = $tcc->revisao;
    postarAcao($this->aluno, AcaoTcc::Solicitar);

    $this->actingAs($this->orientador)
        ->from(route('tccs.show', $tcc))
        ->post(route('tccs.acoes.store', [$tcc, AcaoTcc::Aceitar]), ['revisao' => $revisaoAntiga])
        ->assertRedirect(route('tccs.show', $tcc))
        ->assertSessionHasErrors(['acao' => 'Este TCC mudou em outra aba. Atualize a página antes de continuar.']);
});

it('mostra a versão com link para abrir em nova aba, sem botão de PDF', function () {
    $tcc = propostaPelaTela();
    foreach ([[$this->aluno, AcaoTcc::Solicitar], [$this->orientador, AcaoTcc::Aceitar], [$this->coordenacao, AcaoTcc::AprovarOrientacao]] as [$autor, $acao]) {
        postarAcao($autor, $acao);
    }

    $this->actingAs($this->aluno)->get(route('tccs.acoes.create', [$tcc, AcaoTcc::Versao]))
        ->assertSee('name="link"', false)
        ->assertSee('Envie o PDF, informe um link ou os dois.');

    postarAcao($this->aluno, AcaoTcc::Versao, ['titulo' => 'Final', 'link' => 'https://docs.google.com/document/d/abc/edit'])->assertSessionHasNoErrors();
    $versao = $tcc->versoes()->sole();

    $this->actingAs($this->orientador)->get(route('tccs.show', $tcc))
        ->assertSee('href="https://docs.google.com/document/d/abc/edit" target="_blank" rel="noopener noreferrer"', false)
        ->assertSee('Abrir link')
        ->assertDontSee(route('tccs.versoes.pdf', [$tcc, $versao]));

    $this->get(route('tccs.versoes.pdf', [$tcc, $versao]))->assertNotFound();
});

it('pela tela, sem PDF nem link, mostra o erro', function () {
    $tcc = propostaPelaTela();
    foreach ([[$this->aluno, AcaoTcc::Solicitar], [$this->orientador, AcaoTcc::Aceitar], [$this->coordenacao, AcaoTcc::AprovarOrientacao]] as [$autor, $acao]) {
        postarAcao($autor, $acao);
    }

    postarAcao($this->aluno, AcaoTcc::Versao, ['titulo' => 'Final'])
        ->assertSessionHasErrors(['pdf' => 'Envie o PDF do TCC ou informe um link (ex.: Google Docs).']);
});

it('o aluno vê e baixa as correções enviadas pelo orientador', function () {
    $tcc = propostaPelaTela();
    foreach ([[$this->aluno, AcaoTcc::Solicitar], [$this->orientador, AcaoTcc::Aceitar], [$this->coordenacao, AcaoTcc::AprovarOrientacao]] as [$autor, $acao]) {
        postarAcao($autor, $acao);
    }
    postarAcao($this->aluno, AcaoTcc::Versao, ['titulo' => 'Final', 'pdf' => pdfTela()]);

    $this->actingAs($this->orientador)->get(route('tccs.acoes.create', [$tcc, AcaoTcc::Recusar]))
        ->assertSee('PDF com as correções')->assertSee('Link com as correções');

    postarAcao($this->orientador, AcaoTcc::Recusar, [
        'nota' => 'Rever a conclusão.',
        'pdf' => UploadedFile::fake()->createWithContent('comentarios.pdf', "%PDF-1.4\n%%EOF\n"),
        'link' => 'https://docs.google.com/document/d/coment/edit',
    ])->assertSessionHasNoErrors();
    $correcao = $tcc->logs()->where('tipo', 'Correção')->sole();

    $this->actingAs($this->aluno)->get(route('tccs.show', $tcc))
        ->assertSee('Orientação e correções')
        ->assertSee('Correções do orientador')
        ->assertSee('Rever a conclusão.')
        ->assertSee('href="https://docs.google.com/document/d/coment/edit"', false)
        ->assertSee(route('tccs.versoes.pdf', [$tcc, $correcao]));

    $this->get(route('tccs.versoes.pdf', [$tcc, $correcao]))->assertOk()->assertDownload("TCC-{$tcc->id}-correcao-{$correcao->id}.pdf");
});

it('só mostra campos de anexo na devolução de versão, não na recusa da orientação', function () {
    $tcc = propostaPelaTela();
    postarAcao($this->aluno, AcaoTcc::Solicitar);

    $this->actingAs($this->orientador)->get(route('tccs.acoes.create', [$tcc, AcaoTcc::Recusar]))
        ->assertOk()
        ->assertDontSee('PDF com as correções');
});
