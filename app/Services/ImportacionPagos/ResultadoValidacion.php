<?php

namespace App\Services\ImportacionPagos;

final readonly class ResultadoValidacion
{
    private function __construct(
        public array $datos,
        public array $motivos,
    ) {
    }

    public static function valida(array $datos): self
    {
        return new self($datos, []);
    }

    public static function invalida(array $motivos): self
    {
        return new self([], $motivos);
    }

    public function esValida(): bool
    {
        return $this->motivos === [];
    }
}
