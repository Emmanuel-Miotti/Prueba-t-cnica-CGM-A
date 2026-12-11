<?php

namespace App\Support;

class Monto
{
    public static function formatear(int $centavos): string
    {
        $pesos = number_format(intdiv($centavos, 100), 0, ',', '.');
        $decimales = str_pad((string) ($centavos % 100), 2, '0', STR_PAD_LEFT);

        return "$ {$pesos},{$decimales}";
    }
}
