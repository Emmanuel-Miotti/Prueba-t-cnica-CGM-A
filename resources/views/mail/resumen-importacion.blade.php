@use('App\Support\Monto')
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Resumen de la importación de pagos</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; color: #1f2937;">
    <h2>Resumen de la importación de pagos #{{ $importacion->id }}</h2>

    <p>
        Archivo: <strong>{{ $importacion->nombre_archivo }}</strong><br>
        Procesado el {{ $importacion->created_at->format('d/m/Y H:i') }}
    </p>

    <table cellpadding="6" style="border-collapse: collapse;">
        <tr><td>Filas leídas</td><td align="right"><strong>{{ $importacion->total_filas }}</strong></td></tr>
        <tr><td>Pagos guardados</td><td align="right"><strong>{{ $importacion->total_guardadas }}</strong></td></tr>
        <tr><td>Filas rechazadas</td><td align="right"><strong>{{ $importacion->total_rechazadas }}</strong></td></tr>
        <tr><td>Posibles duplicados</td><td align="right"><strong>{{ $importacion->total_duplicadas }}</strong></td></tr>
        <tr><td>Monto guardado</td><td align="right"><strong>{{ Monto::formatear($importacion->monto_total_centavos) }}</strong></td></tr>
    </table>

    <h3>Por medio de pago</h3>

    <table cellpadding="6" style="border-collapse: collapse;">
        <tr>
            <th align="left">Medio de pago</th>
            <th align="right">Pagos</th>
            <th align="right">Monto</th>
        </tr>
        @foreach ($porMedioDePago as $medio => $totales)
            <tr>
                <td>{{ ucfirst($medio) }}</td>
                <td align="right">{{ $totales['cantidad'] }}</td>
                <td align="right">{{ Monto::formatear($totales['monto_centavos']) }}</td>
            </tr>
        @endforeach
    </table>

    @if ($cantidadRechazadas > 0)
        <h3>Filas rechazadas</h3>

        <table cellpadding="6" style="border-collapse: collapse;">
            <tr>
                <th align="left">Línea</th>
                <th align="left">Motivo del rechazo</th>
            </tr>
            @foreach ($filasRechazadas as $fila)
                <tr>
                    <td>{{ $fila->numero_linea }}</td>
                    <td>{{ implode(' ', $fila->motivos) }}</td>
                </tr>
            @endforeach
        </table>

        @if ($cantidadRechazadas > $filasRechazadas->count())
            <p>
                ... y {{ $cantidadRechazadas - $filasRechazadas->count() }} filas rechazadas más.
                El detalle completo está en la tabla filas_rechazadas.
            </p>
        @endif
    @endif
</body>
</html>
