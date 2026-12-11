<?php

return [

    /*
    | Email que recibe el resumen de cada importación de pagos.
    | Se puede reemplazar en cada ejecución con la opción --email del comando.
    */

    'email_notificacion' => env('PAGOS_EMAIL_NOTIFICACION'),

];
