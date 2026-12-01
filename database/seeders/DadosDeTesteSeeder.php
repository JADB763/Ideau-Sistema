<?php

namespace Database\Seeders;

use App\Enums\AcaoDocumento;
use App\Enums\AcaoTcc;
use App\Enums\DocumentoTipo;
use App\Enums\EstagioStatus;
use App\Enums\TccStatus;
use App\Models\DocumentoEstagio;
use App\Models\Empresa;
use App\Models\Estagio;
use App\Models\Tcc;
use App\Models\Usuario;
use App\Services\DocumentoWorkflow;
use App\Services\TccWorkflow;
use App\Support\Cpf;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Dados fictícios para testar o sistema no navegador: contas de todos os perfis, empresas,
 * estágios, documentos e TCCs em várias etapas. Tudo é criado pelos serviços de fluxo, então
 * o histórico e as solicitações ficam coerentes. Só acrescenta dados e não roda duas vezes.
 *
 * php artisan db:seed --class=DadosDeTesteSeeder
 */
class DadosDeTesteSeeder extends Seeder
{
    public const SENHA = 'teste12345';

    /**
     * E-mail da conta da coordenação fictícia; indica que os dados já foram criados.
     */
    private const MARCADOR = 'coordenacao.demo@exemplo.test';

    private Usuario $coordenacao;

    public function __construct(private TccWorkflow $tccs, private DocumentoWorkflow $documentos) {}

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command->error('Dados de teste não são criados em produção.');

            return;
        }
        if (Usuario::where('email', self::MARCADOR)->exists()) {
            $this->command->warn('Os dados de teste já existem neste banco. Nada foi alterado.');

            return;
        }

        fake()->seed(2026);

        DB::transaction(function () {
            [$professores, $alunos] = $this->contas();
            $empresas = Empresa::factory()->count(4)->create()
                ->each(fn (Empresa $e) => $e->registrarEvento($this->coordenacao, 'Cadastro criado'));
            $estagios = $this->estagios($alunos, $professores, $empresas);
            $this->documentosDeEstagio($estagios);
            $this->tccsEmCadaEtapa($alunos, $professores);
        });

        $this->resumo();
    }

    /**
     * @return array{0: Collection<int, Usuario>, 1: Collection<int, Usuario>}
     */
    private function contas(): array
    {
        $senha = Hash::make(self::SENHA);

        $this->coordenacao = Usuario::factory()->coordenacao()->create([
            'nome_completo' => 'Coordenação Demonstração',
            'email' => self::MARCADOR,
            'senha' => $senha,
        ]);
        $professores = Usuario::factory()->professor()->count(5)->create(['senha' => $senha]);
        $alunos = Usuario::factory()->aluno()->count(8)->create(['senha' => $senha]);
        $inativo = Usuario::factory()->aluno()->inativo()->create(['senha' => $senha]);

        foreach ([$this->coordenacao, ...$professores, ...$alunos, $inativo] as $usuario) {
            $usuario->registrarEvento($this->coordenacao, 'Cadastro criado');
        }
        $inativo->registrarEvento($this->coordenacao, 'Conta desativada');

        return [$professores, $alunos];
    }

    /**
     * Seis estágios (alunos 0 a 5), alguns já com a situação alterada pela coordenação.
     *
     * @return Collection<int, Estagio>
     */
    private function estagios(Collection $alunos, Collection $professores, Collection $empresas): Collection
    {
        $estagios = $alunos->take(6)->values()->map(fn (Usuario $aluno, int $i) => Estagio::factory()->create([
            'id_aluno' => $aluno->id,
            'id_empresa' => $empresas[$i % 4]->id,
            'id_professor_orientador' => $professores[$i % 5]->id,
        ]));
        $estagios->each(fn (Estagio $e) => $e->registrarEvento($this->coordenacao, 'Cadastro criado'));

        foreach ([4 => EstagioStatus::DocumentosEntregues, 5 => EstagioStatus::Finalizado] as $i => $status) {
            $anterior = $estagios[$i]->status;
            $estagios[$i]->update(['status' => $status]);
            $estagios[$i]->registrarEvento($this->coordenacao, "Situação alterada: {$anterior->value} → {$status->value}", 'Conferido pela coordenação.');
        }

        return $estagios;
    }

    /**
     * Documentos em cada etapa: rascunho, análise do orientador/empresa/coordenação, aprovado e com nova versão.
     */
    private function documentosDeEstagio(Collection $estagios): void
    {
        $roteiro = [
            [0, DocumentoTipo::PlanoDeAtividades, 'aprovado'],
            [0, DocumentoTipo::RelatorioDeEstagio, 'empresa'],
            [1, DocumentoTipo::PlanoDeAtividades, 'rascunho'],
            [2, DocumentoTipo::PlanoDeAtividades, 'nova versão'],
            [3, DocumentoTipo::FichaDeAvaliacao, 'coordenação'],
            [4, DocumentoTipo::RelatorioDeEstagio, 'orientador'],
            [5, DocumentoTipo::SolicitacaoDeEncerramento, 'aprovado'],
        ];

        foreach ($roteiro as [$i, $tipo, $ate]) {
            $estagio = $estagios[$i];
            $aluno = $estagio->aluno;
            $orientador = $estagio->orientador;
            $documento = $this->documentos->criar($aluno, ['id_estagio' => $estagio->id, 'tipo' => $tipo->value, 'observacoes' => fake()->sentence(12)]);
            $passo = fn (AcaoDocumento $acao, Usuario $autor, array $dados = []) => $documento = $this->documentos->executar(
                $documento->fresh(), $acao, $autor, $dados + ['revisao' => $documento->fresh()->revisao],
            );

            if ($ate === 'rascunho') {
                continue;
            }
            if ($ate === 'nova versão') {
                $passo(AcaoDocumento::Enviar, $aluno);
                $passo(AcaoDocumento::Devolver, $orientador, ['nota' => 'Detalhar as entregas de cada mês.']);
                $passo(AcaoDocumento::Revisar, $aluno, ['observacoes' => 'Entregas detalhadas mês a mês, conforme pedido do orientador.']);

                continue;
            }

            $passo(AcaoDocumento::Enviar, $aluno);
            if ($ate === 'orientador') {
                continue;
            }
            $passo(AcaoDocumento::Aprovar, $orientador, ['nota' => 'De acordo.']);
            if ($ate === 'empresa') {
                continue;
            }
            $passo(AcaoDocumento::Aprovar, $orientador, ['confirmado' => '1', 'nota' => 'Supervisor aprovou por e-mail.']);
            if ($ate === 'coordenação') {
                continue;
            }
            $passo(AcaoDocumento::Aprovar, $this->coordenacao, ['nota' => 'Documento conferido.']);
        }
    }

    /**
     * Um TCC em cada etapa principal (alunos 0 a 7), cada passo feito pelo responsável.
     */
    private function tccsEmCadaEtapa(Collection $alunos, Collection $professores): void
    {
        $etapas = [
            TccStatus::Proposta, TccStatus::AguardandoOrientador, TccStatus::AguardandoCoordenacao, TccStatus::EmOrientacao,
            TccStatus::VersaoEmAnalise, TccStatus::DefesaAgendada, TccStatus::Avaliado, TccStatus::Concluido,
        ];

        foreach ($etapas as $i => $etapa) {
            $orientador = $professores[$i % 5];
            [$avaliador1, $avaliador2] = $professores->reject(fn (Usuario $p) => $p->is($orientador))->values()->all();
            $aluno = $alunos[$i];

            $tcc = $this->tccs->criarProposta($aluno, [
                'id_professor_orientador' => $orientador->id,
                'titulo' => fake()->randomElement(['Sistema', 'Estudo', 'Análise', 'Aplicação']).' '.fake()->words(5, true),
                'resumo' => fake()->paragraph(4),
            ]);

            // Defesas já ocorridas ficam no passado; a agendada, no futuro.
            $defesa = $etapa === TccStatus::DefesaAgendada ? now()->addDays(20) : now()->subDays(10);
            $passos = [
                [AcaoTcc::Solicitar, $aluno, ['nota' => 'Gostaria da sua orientação neste tema.']],
                [AcaoTcc::Aceitar, $orientador, []],
                [AcaoTcc::AprovarOrientacao, $this->coordenacao, []],
                [AcaoTcc::Reuniao, $orientador, ['data' => now()->subDays(60)->format('Y-m-d'), 'nota' => 'Definição do escopo e do cronograma.']],
                [AcaoTcc::Reuniao, $orientador, ['data' => now()->subDays(30)->format('Y-m-d'), 'nota' => 'Revisão da fundamentação teórica.']],
                [AcaoTcc::Versao, $aluno, ['titulo' => $tcc->titulo, 'pdf' => $this->pdf($tcc)]],
                [AcaoTcc::Liberar, $orientador, []],
                [AcaoTcc::SolicitarDefesa, $aluno, []],
                [AcaoTcc::AutorizarDefesa, $this->coordenacao, []],
                [AcaoTcc::Agendar, $this->coordenacao, ['data' => $defesa->format('Y-m-d'), 'hora' => '19:00', 'local' => 'Sala '.(101 + $i), 'avaliador1' => $avaliador1->id, 'avaliador2' => $avaliador2->id]],
                [AcaoTcc::Avaliar, $orientador, ['nota_banca' => fake()->randomFloat(1, 6, 10)]],
                [AcaoTcc::Avaliar, $avaliador1, ['nota_banca' => fake()->randomFloat(1, 6, 10)]],
                [AcaoTcc::Avaliar, $avaliador2, ['nota_banca' => fake()->randomFloat(1, 6, 10)]],
                [AcaoTcc::RegistrarAta, $this->coordenacao, ['nota_minima' => 7]],
                [AcaoTcc::Concluir, $this->coordenacao, []],
            ];

            foreach ($passos as [$acao, $autor, $dados]) {
                // Na defesa agendada, só duas notas: o terceiro professor ainda não avaliou.
                $parar = $tcc->status === $etapa
                    && ! ($etapa === TccStatus::EmOrientacao && $acao === AcaoTcc::Reuniao)
                    && ! ($etapa === TccStatus::DefesaAgendada && $acao === AcaoTcc::Avaliar && $autor !== $avaliador2);
                if ($parar) {
                    break;
                }
                $tcc = $this->tccs->executar($tcc->fresh(), $acao, $autor, $dados + ['revisao' => $tcc->fresh()->revisao]);
            }
        }
    }

    private function pdf(Tcc $tcc): UploadedFile
    {
        return UploadedFile::fake()->createWithContent("tcc-{$tcc->id}.pdf", "%PDF-1.4\n% TCC de demonstração: {$tcc->titulo}\n%%EOF\n");
    }

    /**
     * Mostra as contas para entrar no sistema.
     */
    private function resumo(): void
    {
        $linhas = Usuario::query()
            ->whereIn('id', [$this->coordenacao->id, ...Usuario::professores()->where('id', '>', $this->coordenacao->id)->limit(2)->pluck('id'), ...Usuario::alunos()->ativos()->where('id', '>', $this->coordenacao->id)->limit(3)->pluck('id')])
            ->orderBy('id')
            ->get()
            ->map(fn (Usuario $u) => [$u->tipo_usuario->value, $u->nome_completo, Cpf::formatar($u->cpf)]);

        $this->command->info('Dados de teste criados. Todas as contas fictícias usam a senha: '.self::SENHA);
        $this->command->table(['Tipo', 'Nome', 'CPF (login)'], $linhas);
        $this->command->line(sprintf(
            '%d contas, %d empresas, %d estágios, %d documentos, %d TCCs.',
            Usuario::where('id', '>=', $this->coordenacao->id)->count(), Empresa::count(), Estagio::count(), DocumentoEstagio::count(), Tcc::count(),
        ));
    }
}
