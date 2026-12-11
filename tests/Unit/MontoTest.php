<?php

namespace Tests\Unit;

use App\Support\Monto;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MontoTest extends TestCase
{
    #[DataProvider('montos')]
    public function test_formatea_centavos_como_pesos_uruguayos(int $centavos, string $esperado): void
    {
        $this->assertSame($esperado, Monto::formatear($centavos));
    }

    public static function montos(): array
    {
        return [
            'cero' => [0, '$ 0,00'],
            'solo centavos' => [5, '$ 0,05'],
            'con decimales' => [150050, '$ 1.500,50'],
            'total de la consigna' => [1245000, '$ 12.450,00'],
            'millones' => [123456789, '$ 1.234.567,89'],
        ];
    }
}
