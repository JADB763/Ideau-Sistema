@php
    use App\Enums\TipoUsuario;
    $editando = $usuario->exists;
    $titulo = $editando ? 'Editar cadastro' : 'Nova conta'.($tipo ? ': '.$tipo->value : '');
@endphp
<x-layouts.app :titulo="$titulo" pagina="cadastros">
<a class="back-link" href="{{ $editando ? route('usuarios.show', $usuario) : route('cadastros') }}">← Voltar</a>
<div class="page-heading"><div><div class="eyebrow">{{ mb_strtoupper($tipo?->value ?? 'CONTA DE ACESSO') }}</div><h1>{{ $titulo }}</h1><p>{{ $editando ? $usuario->nome_completo : 'O usuário entra com o CPF e a senha inicial definidos aqui.' }}</p></div></div>

@if (! $tipo)
    <section class="panel form-panel">
        <h2>Que tipo de conta você quer criar?</h2>
        <div class="actions">
            @foreach (TipoUsuario::cases() as $opcao)
                <a class="button secondary" href="{{ route('usuarios.create', ['tipo' => $opcao->name]) }}">{{ $opcao->value }}</a>
            @endforeach
        </div>
    </section>
@else
    <x-erros />
    <section class="panel form-panel">
        <form method="post" action="{{ $editando ? route('usuarios.update', $usuario) : route('usuarios.store') }}" class="form-grid">
            @csrf
            @if ($editando)
                @method('put')
            @else
                <input type="hidden" name="tipo_usuario" value="{{ $tipo->value }}">
            @endif

            <x-campo name="nome_completo" label="Nome completo" :value="$usuario->nome_completo" full />
            <x-campo name="cpf" label="CPF" :value="$usuario->cpf ? \App\Support\Cpf::formatar($usuario->cpf) : null" inputmode="numeric" maxlength="14" placeholder="000.000.000-00" />
            <x-campo name="data_nascimento" label="Data de nascimento" type="date" :value="$usuario->data_nascimento" />
            <x-campo name="email" label="E-mail" type="email" :value="$usuario->email" maxlength="254" full />

            @if ($tipo === TipoUsuario::Aluno)
                <x-campo name="matricula" label="Matrícula" :value="$usuario->matricula" maxlength="30" />
                <x-campo name="curso" label="Curso" :value="$usuario->curso" />
                <x-campo name="instituicao" label="Instituição" :value="$usuario->instituicao" full />
            @elseif ($tipo === TipoUsuario::Professor)
                <x-campo name="area" label="Área de atuação" :value="$usuario->area" :required="false" full />
            @endif

            <h2 class="full">{{ $editando ? 'Redefinir senha' : 'Senha inicial' }}</h2>
            @if ($editando)
                <p class="full muted small">Deixe em branco para manter a senha atual. Ao redefinir, as sessões abertas desse usuário são encerradas.</p>
            @endif
            <x-campo name="senha" :label="$editando ? 'Nova senha' : 'Senha'" type="password" :required="! $editando" minlength="10" maxlength="72" autocomplete="new-password" />
            <x-campo name="senha_confirmation" label="Repetir senha" type="password" :required="! $editando" minlength="10" maxlength="72" autocomplete="new-password" />

            <div class="form-actions full">
                <button type="submit">Salvar cadastro →</button>
                <a class="button secondary" href="{{ $editando ? route('usuarios.show', $usuario) : route('cadastros') }}">Cancelar</a>
            </div>
        </form>
    </section>
@endif
</x-layouts.app>
