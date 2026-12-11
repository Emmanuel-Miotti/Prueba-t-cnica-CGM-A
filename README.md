# Importador de pagos

Prueba técnica para CGM & Asociados.

Es un comando de Laravel que lee un CSV de pagos, valida cada fila, guarda los pagos correctos en la base de datos, anota las filas con errores y manda un email con el resumen.

## Cómo ejecutarlo

Se necesita PHP 8.3 o superior (con `pdo_sqlite`) y Composer.

```bash
git clone https://github.com/Emmanuel-Miotti/Prueba-t-cnica-CGM-A.git
cd Prueba-t-cnica-CGM-A
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
```

Para importar el archivo de ejemplo de la consigna (está en `tests/Fixtures/pagos.csv`, sin cambios):

```bash
php artisan pagos:importar tests/Fixtures/pagos.csv
```

Muestra el resumen en pantalla y manda el email a la dirección de `PAGOS_EMAIL_NOTIFICACION` del `.env`. Para mandarlo a otra dirección: `--email=alguien@example.com`.

Con el archivo de ejemplo da 10 filas leídas, 5 pagos guardados, 5 filas rechazadas (de la línea 4 a la 8) y $ 12.450,00 guardados.

El email no sale a internet: queda escrito en `storage/logs/laravel.log`. Para verlo con formato se puede usar Mailpit:

```bash
docker run -d --name mailpit -p 8025:8025 -p 1025:1025 axllent/mailpit
MAIL_MAILER=smtp MAIL_HOST=127.0.0.1 MAIL_PORT=1025 php artisan pagos:importar tests/Fixtures/pagos.csv
```

y entrar a http://localhost:8025.

Tests:

```bash
php artisan test
```

## Cómo funciona

![Flujo de la importación de pagos](docs/diagrama-flujo.png)

Todo lo que está dentro del recuadro punteado pasa en una transacción: si el archivo tiene un problema, se deshace todo y no se guarda nada. El email se manda después, cuando los datos ya están guardados.

- `LectorCsvPagos` lee el archivo fila por fila y revisa el encabezado.
- `ValidadorFilaPago` limpia y valida cada fila.
- `ImportadorDePagos` guarda todo dentro de una transacción.
- `NotificadorDeImportacion` manda el email.
- `ImportarPagosCommand` es el comando que une todo.

Se usan tres tablas: `importaciones` (una por cada vez que se corre el comando, con los totales), `pagos` y `filas_rechazadas` (la fila tal como vino y el motivo del rechazo).

![Tablas de la base de datos](docs/diagrama-tablas.png)

Si el archivo no se puede procesar, el comando termina con error (código 1) y no guarda nada. Si solo hay filas con errores, termina bien (código 0).

## Decisiones

- Usé Laravel porque es lo que más uso y ya trae casi todo lo que pide la consigna. Usé SQLite porque no hay que instalar nada para probarlo.
- Una fila con errores no frena el archivo: se guarda en `filas_rechazadas` con el motivo y se sigue con la siguiente. Si el problema es del archivo entero (no existe, tiene otro encabezado, no está en UTF-8 o tiene una comilla sin cerrar), se rechaza todo.
- Todo se guarda dentro de una transacción. Si algo falla a la mitad, no queda nada guardado a medias.
- El email se manda al final, cuando los datos ya están guardados. Si el envío falla, la importación no se pierde y el error queda anotado.
- El CSV no trae un id de pago, así que tomo como el mismo pago a los que tienen igual documento, fecha, monto y medio de pago. Hay un índice único en la base y además se consulta antes de guardar, para marcar la fila como "posible duplicado" en vez de cortar todo. Si se corre dos veces el mismo archivo, la segunda vez no se guarda nada nuevo.
- Los montos se guardan en centavos (números enteros), porque los números con decimales no son exactos.
- Si un dato es dudoso, se rechaza en vez de adivinar. Por ejemplo, "1.500" o "1e3".
- Las tablas y las clases tienen nombres en español, igual que las columnas del CSV.

## Supuestos

- El archivo viene en UTF-8, separado por comas, con las 5 columnas de la consigna en ese orden.
- Documento: cédula uruguaya de 7 u 8 dígitos (se le sacan los puntos y el guion).
- Fecha: formato AAAA-MM-DD y no puede ser futura (hora de Uruguay).
- Monto: mayor a 0, con punto decimal y hasta 2 decimales. Todos en la misma moneda.
- Medio de pago: transferencia, tarjeta o efectivo.
- Observaciones: opcionales.
- Las filas vacías se ignoran.
- Si el archivo se rechaza entero no se manda email. El error sale en pantalla y en el log.

## Qué mejoraría para producción

- Pedir que el archivo traiga un id de pago. Hoy, dos pagos iguales el mismo día (mismo cliente, monto y medio de pago) se toman como duplicado.
- Usar PostgreSQL en vez de SQLite.
- Para archivos grandes, guardar por lotes y procesar en una cola.
- Mandar el email con reintentos y poder reenviarlo si falló.
- Avisar también cuando un archivo se rechaza entero.
- Agregar una pantalla para subir el archivo, que use el mismo importador.
