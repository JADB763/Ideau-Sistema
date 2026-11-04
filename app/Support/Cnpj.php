<?php

namespace App\Support;

class Cnpj
{
    /**
     * Remove pontos, barra, traço e espaços.
     */
    public static function normalizar(?string $cnpj): string
    {
        return preg_replace('/\D/', '', (string) $cnpj);
    }

    /**
     * "11222333000181" -> "11.222.333/0001-81".
     */
    public static function formatar(?string $cnpj): string
    {
        $cnpj = self::normalizar($cnpj);

        return strlen($cnpj) === 14
            ? substr($cnpj, 0, 2).'.'.substr($cnpj, 2, 3).'.'.substr($cnpj, 5, 3).'/'.substr($cnpj, 8, 4).'-'.substr($cnpj, 12, 2)
            : $cnpj;
    }
}
