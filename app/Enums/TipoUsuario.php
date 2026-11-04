<?php

namespace App\Enums;

enum TipoUsuario: string
{
    case Aluno = 'Aluno';
    case Professor = 'Professor';
    case Coordenacao = 'Biblioteca/Coordenação';

    public function plural(): string
    {
        return match ($this) {
            self::Aluno => 'Alunos',
            self::Professor => 'Professores',
            self::Coordenacao => 'Coordenação',
        };
    }
}
