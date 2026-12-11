<?php

namespace App\Enums;

enum MedioPago: string
{
    case Transferencia = 'transferencia';
    case Tarjeta = 'tarjeta';
    case Efectivo = 'efectivo';
}
