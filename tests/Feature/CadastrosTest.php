<?php

use App\Enums\EstagioStatus;
use App\Enums\TipoUsuario;
use App\Models\Empresa;
use App\Models\Estagio;
use App\Models\Usuario;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->coordenacao = Usuario::factory()->coordenacao()->create();
});

function dadosAluno(array $extra = []): array
{
    return array_merge([
        'tipo_usuario' => TipoUsuario::Aluno->value,
        'nome_completo' => 'Carla Mendes',
        'cpf' => '529.982.247-25',
        'data_nascimento' => '2002-04-15',
        'email' => 'Carla@Exemplo.com',
        'matricula' => '20231234',
        'curso' => 'Sistemas de Informação',
        'instituicao' => 'IDEAU',
        'senha' => 'senha-inicial-1',
        'senha_confirmation' => 'senha-inicial-1',
    ], $extra);
}

function dadosEstagio(array $extra = []): array
{
    return array_merge([
        'id_aluno' => Usuario::factory()->create()->id,
        'id_empresa' => Empresa::factory()->create()->id,
        'id_professor_orientador' => Usuario::factory()->professor()->create()->id,
        'supervisor' => 'Paulo Lima',
        'supervisor_email' => 'paulo@empresa.com',
        'data_inicio' => '2026-03-01',
        'data_termino' => '2026-08-31',
        'horas_semanais' => '30',
        'atividades' => 'Desenvolvimento de sistemas',
    ], $extra);
}

describe('acesso', function () {
    it('bloqueia cadastros para alunos e professores', function (string $estado, string $rota) {
        $this->actingAs(Usuario::factory()->{$estado}()->create())->get($rota)->assertForbidden();
    })->with(['aluno', 'professor'])->with(['/cadastros', '/usuarios', '/usuarios/create', '/empresas', '/empresas/create', '/estagios/create']);

    it('abre as páginas de cadastro para a coordenação', function () {
        $estagio = Estagio::factory()->create();
        $this->actingAs($this->coordenacao);

        foreach ([
            '/cadastros' => 'Cadastros',
            '/usuarios' => 'Usuários',
            '/usuarios/create' => 'Que tipo de conta',
            '/usuarios/create?tipo=Aluno' => 'Matrícula',
            "/usuarios/{$estagio->id_aluno}" => $estagio->aluno->nome_completo,
            "/usuarios/{$estagio->id_aluno}/edit" => 'Redefinir senha',
            '/empresas' => $estagio->empresa->nome,
            "/empresas/{$estagio->id_empresa}" => $estagio->aluno->nome_completo,
            '/estagios' => $estagio->aluno->nome_completo,
            '/estagios/create' => 'Novo estágio',
            "/estagios/{$estagio->id}" => 'Situação do estágio',
            "/estagios/{$estagio->id}/edit" => 'Editar estágio',
        ] as $rota => $texto) {
            $this->get($rota)->assertOk()->assertSee($texto);
        }
    });

    it('mostra o menu Cadastros só para a coordenação', function () {
        $this->actingAs($this->coordenacao)->get('/')->assertSee(route('cadastros'));
        $this->actingAs(Usuario::factory()->create())->get('/')->assertDontSee(route('cadastros'))->assertSee(route('estagios.index'));
    });
});

describe('contas', function () {
    it('cria a conta do aluno com CPF normalizado e senha', function () {
        $this->actingAs($this->coordenacao)->post('/usuarios', dadosAluno())->assertRedirect();

        $aluno = Usuario::firstWhere('cpf', '52998224725');
        expect($aluno->tipo_usuario)->toBe(TipoUsuario::Aluno)
            ->and($aluno->email)->toBe('carla@exemplo.com')
            ->and(Hash::check('senha-inicial-1', $aluno->senha))->toBeTrue()
            ->and($aluno->eventos()->first()->acao)->toBe('Cadastro criado');

        $this->post('/logout');
        $this->post('/login', ['cpf' => '529.982.247-25', 'senha' => 'senha-inicial-1'])->assertRedirect(route('inicio'));
    });

    it('exige matrícula, curso e instituição do aluno', function () {
        $this->actingAs($this->coordenacao)
            ->post('/usuarios', dadosAluno(['matricula' => '', 'curso' => '', 'instituicao' => '']))
            ->assertSessionHasErrors(['matricula', 'curso', 'instituicao']);
    });

    it('não aceita campos de aluno em conta de professor', function () {
        $this->actingAs($this->coordenacao)
            ->post('/usuarios', dadosAluno(['tipo_usuario' => TipoUsuario::Professor->value]))
            ->assertSessionHasErrors(['matricula', 'curso', 'instituicao']);
    });

    it('recusa CPF inválido, CPF repetido e matrícula repetida', function () {
        Usuario::factory()->create(['cpf' => '11144477735', 'matricula' => '999']);
        $this->actingAs($this->coordenacao);

        $this->post('/usuarios', dadosAluno(['cpf' => '529.982.247-24']))->assertSessionHasErrors(['cpf' => 'O CPF informado não é válido.']);
        $this->post('/usuarios', dadosAluno(['cpf' => '111.444.777-35']))->assertSessionHasErrors(['cpf' => 'Já existe um cadastro com este CPF.']);
        $this->post('/usuarios', dadosAluno(['matricula' => '999']))->assertSessionHasErrors('matricula');
    });

    it('edita sem mudar a senha quando ela fica em branco', function () {
        $aluno = Usuario::factory()->create();

        $this->actingAs($this->coordenacao)->put("/usuarios/{$aluno->id}", [
            ...dadosAluno(['cpf' => $aluno->cpf, 'email' => $aluno->email, 'matricula' => $aluno->matricula, 'senha' => '', 'senha_confirmation' => '']),
            'tipo_usuario' => null,
            'nome_completo' => 'Nome Corrigido',
        ])->assertRedirect(route('usuarios.show', $aluno))->assertSessionHasNoErrors();

        expect($aluno->fresh()->nome_completo)->toBe('Nome Corrigido')
            ->and(Hash::check('password', $aluno->fresh()->senha))->toBeTrue();
    });

    it('redefine a senha e registra no histórico', function () {
        $aluno = Usuario::factory()->create();

        $this->actingAs($this->coordenacao)->put("/usuarios/{$aluno->id}", [
            ...dadosAluno(['cpf' => $aluno->cpf, 'email' => $aluno->email, 'matricula' => $aluno->matricula, 'senha' => 'nova-senha-123', 'senha_confirmation' => 'nova-senha-123']),
            'tipo_usuario' => null,
        ])->assertSessionHasNoErrors();

        expect(Hash::check('nova-senha-123', $aluno->fresh()->senha))->toBeTrue()
            ->and($aluno->eventos()->pluck('acao'))->toContain('Senha redefinida pela coordenação');
    });

    it('não deixa mudar o tipo da conta', function () {
        $aluno = Usuario::factory()->create();

        $this->actingAs($this->coordenacao)->put("/usuarios/{$aluno->id}", dadosAluno([
            'cpf' => $aluno->cpf, 'email' => $aluno->email, 'matricula' => $aluno->matricula,
            'tipo_usuario' => TipoUsuario::Coordenacao->value,
        ]))->assertSessionHasErrors('tipo_usuario');

        expect($aluno->fresh()->isAluno())->toBeTrue();
    });

    it('desativa e reativa contas, mas não a própria', function () {
        $aluno = Usuario::factory()->create();
        $this->actingAs($this->coordenacao);

        $this->patch("/usuarios/{$aluno->id}/ativo");
        expect($aluno->fresh()->ativo)->toBeFalse();

        $this->patch("/usuarios/{$aluno->id}/ativo");
        expect($aluno->fresh()->ativo)->toBeTrue()
            ->and($aluno->eventos()->pluck('acao')->all())->toBe(['Conta reativada', 'Conta desativada']);

        $this->patch("/usuarios/{$this->coordenacao->id}/ativo")->assertSessionHasErrors('ativo');
        expect($this->coordenacao->fresh()->ativo)->toBeTrue();
    });

    it('busca por CPF com máscara, nome e tipo', function () {
        $alvo = Usuario::factory()->create(['cpf' => '52998224725', 'nome_completo' => 'Beatriz Alvo']);
        $outro = Usuario::factory()->professor()->create(['nome_completo' => 'Outro Professor']);
        $this->actingAs($this->coordenacao);

        $this->get('/usuarios?q=529.982')->assertSee('Beatriz Alvo')->assertDontSee('Outro Professor');
        $this->get('/usuarios?tipo=Professor')->assertSee('Outro Professor')->assertDontSee('Beatriz Alvo');
    });
});

describe('empresas', function () {
    it('cadastra com CNPJ normalizado e exige 14 dígitos', function () {
        $dados = ['nome' => 'Acme Ltda', 'cnpj' => '11.222.333/0001-81', 'email' => 'contato@acme.com', 'representante' => 'Rita', 'endereco' => 'Rua A, 1'];
        $this->actingAs($this->coordenacao);

        $this->post('/empresas', $dados)->assertRedirect();
        expect(Empresa::sole()->cnpj)->toBe('11222333000181');

        $this->post('/empresas', [...$dados, 'cnpj' => '123'])->assertSessionHasErrors('cnpj');
        $this->post('/empresas', $dados)->assertSessionHasErrors(['cnpj' => 'Já existe um cadastro com este CNPJ.']);
    });

    it('atualiza a empresa e registra no histórico', function () {
        $empresa = Empresa::factory()->create();

        $this->actingAs($this->coordenacao)->put("/empresas/{$empresa->id}", [
            'nome' => 'Nova Razão', 'cnpj' => $empresa->cnpj, 'email' => $empresa->email,
            'representante' => $empresa->representante, 'endereco' => $empresa->endereco,
        ])->assertSessionHasNoErrors();

        expect($empresa->fresh()->nome)->toBe('Nova Razão')
            ->and($empresa->eventos()->first()->acao)->toBe('Cadastro atualizado');
    });
});

describe('estágios', function () {
    it('cadastra o estágio como documentos incompletos', function () {
        $this->actingAs($this->coordenacao)->post('/estagios', dadosEstagio())->assertRedirect();

        $estagio = Estagio::sole();
        expect($estagio->status)->toBe(EstagioStatus::DocumentosIncompletos)
            ->and($estagio->eventos()->first()->usuario->is($this->coordenacao))->toBeTrue();
    });

    it('valida o período e os papéis de aluno e orientador', function () {
        $professor = Usuario::factory()->professor()->create();
        $this->actingAs($this->coordenacao);

        $this->post('/estagios', dadosEstagio(['data_termino' => '2026-01-01']))
            ->assertSessionHasErrors(['data_termino' => 'O término do estágio não pode ser anterior ao início.']);
        $this->post('/estagios', dadosEstagio(['id_aluno' => $professor->id, 'id_professor_orientador' => $this->coordenacao->id]))
            ->assertSessionHasErrors(['id_aluno', 'id_professor_orientador']);
        $this->post('/estagios', dadosEstagio(['horas_semanais' => '61']))->assertSessionHasErrors('horas_semanais');
    });

    it('lista para cada perfil só os estágios dele', function () {
        $meu = Estagio::factory()->create();
        $outro = Estagio::factory()->create();

        $this->actingAs($meu->aluno)->get('/estagios')->assertSee($meu->titulo)->assertDontSee($outro->titulo)->assertDontSee('+ Novo estágio');
        $this->actingAs($meu->orientador)->get('/estagios')->assertSee($meu->titulo)->assertDontSee($outro->titulo);
        $this->actingAs($meu->aluno)->get("/estagios/{$outro->id}")->assertForbidden();
        $this->actingAs($meu->aluno)->get("/estagios/{$meu->id}")->assertOk()->assertDontSee('Situação do estágio');
    });

    it('altera a situação à mão e registra no histórico', function () {
        $estagio = Estagio::factory()->create();
        $this->actingAs($this->coordenacao);

        $this->patch("/estagios/{$estagio->id}/status", ['status' => EstagioStatus::DocumentosEntregues->value, 'nota' => 'Todos os documentos conferidos'])
            ->assertSessionHasNoErrors();

        $evento = $estagio->eventos()->first();
        expect($estagio->fresh()->status)->toBe(EstagioStatus::DocumentosEntregues)
            ->and($evento->acao)->toBe('Situação alterada: Documentos Incompletos → Documentos Entregues')
            ->and($evento->nota)->toBe('Todos os documentos conferidos');

        $this->patch("/estagios/{$estagio->id}/status", ['status' => EstagioStatus::DocumentosEntregues->value])
            ->assertSessionHasErrors(['status' => 'O estágio já está nesta situação.']);
    });

    it('só a coordenação altera a situação', function () {
        $estagio = Estagio::factory()->create();

        $this->actingAs($estagio->orientador)
            ->patch("/estagios/{$estagio->id}/status", ['status' => EstagioStatus::Finalizado->value])
            ->assertForbidden();
    });

    it('mantém o aluno desativado como opção ao editar o estágio dele', function () {
        $estagio = Estagio::factory()->create();
        $estagio->aluno->update(['ativo' => false]);

        $this->actingAs($this->coordenacao)->get("/estagios/{$estagio->id}/edit")->assertSee($estagio->aluno->nome_completo);
        $this->get('/estagios/create')->assertDontSee($estagio->aluno->nome_completo);
    });

    it('pré-seleciona a empresa vinda da página da empresa', function () {
        $empresa = Empresa::factory()->create();

        $this->actingAs($this->coordenacao)->get("/estagios/create?empresa={$empresa->id}")
            ->assertSee('<option value="'.$empresa->id.'" selected', false);
    });
});
