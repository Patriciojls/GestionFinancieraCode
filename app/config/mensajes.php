<?php
// Guarda un mensaje en la sesión y regresa a la página indicada.
// $tipo puede ser 'exito' o 'error'. La vista lo muestra una sola vez.
function avisar($tipo, $mensaje, $destino)
{
    $_SESSION['tipo'] = $tipo;
    $_SESSION['mensaje'] = $mensaje;
    header('Location: ' . $destino);
    exit;
}
