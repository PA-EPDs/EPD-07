<?php
$entrada = '';
$errores = array();
$datos = array();
$mostrarResultado = false;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $entrada = isset($_POST['registros']) && is_string($_POST['registros']) ? $_POST['registros'] : '';
    $lineas = explode("\n", $entrada);
    $registros = array();

    foreach ($lineas as $indice => $lineaOriginal) {
        $numeroLinea = $indice + 1;
        $linea = rtrim($lineaOriginal, "\r");

        if (trim($linea) == '') {
            continue;
        }
        $longitud = function_exists('mb_strlen') ? mb_strlen($linea, 'UTF-8') : iconv_strlen($linea, 'UTF-8');
        if ($longitud > 150) {
            $errores[] = 'Linea ' . $numeroLinea . ': supera los 150 caracteres.';
            continue;
        }

        $linea = trim($linea);
        if (!preg_match('/^[^#]+#\d+#\d+#\d+$/', $linea)) {
            $errores[] = 'Linea ' . $numeroLinea . ': formato incorrecto (' . $linea . ').';
            continue;
        }

        $partes = explode('#', $linea);
        $producto = trim($partes[0]);
        $pasillo = (int) $partes[1];
        $estanteria = (int) $partes[2];
        $cantidad = (int) $partes[3];

        if ($producto == '' || $pasillo <= 0 || $estanteria <= 0) {
            $errores[] = 'Linea ' . $numeroLinea . ': el producto no puede estar vacio y el pasillo y la estanteria deben ser positivos.';
            continue;
        }

        $registros[] = array($producto, $pasillo, $estanteria, $cantidad);
    }

    if (count($registros) == 0 && count($errores) == 0) {
        $errores[] = 'Introduce al menos un registro.';
    }

    if (count($errores) == 0) {
        foreach ($registros as $registro) {
            $producto = $registro[0];
            $pasillo = $registro[1];
            $estanteria = $registro[2];
            $cantidad = $registro[3];

            if (!isset($datos[$producto][$pasillo][$estanteria])) {
                $datos[$producto][$pasillo][$estanteria] = 0;
            }
            $datos[$producto][$pasillo][$estanteria] += $cantidad;
        }
        $mostrarResultado = true;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>EPD7 - Ejercicio 2</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        textarea { display: block; margin: 10px 0; max-width: 100%; }
        .campo-invalido { border: 2px solid red; }
        .errores { color: darkred; }
    </style>
</head>
<body>
    <h1>Procesamiento de logs de inventario</h1>
    <p>Introduce un registro por linea con este formato:</p>
    <p><strong>Producto#Num_pasillo#Num_estanteria#Cantidad</strong></p>

    <form action="" method="post">
        <label for="registros">Registros de inventario:</label>
        <textarea id="registros" name="registros" rows="10" cols="75" class="<?php echo count($errores) > 0 ? 'campo-invalido' : ''; ?>"><?php echo htmlspecialchars($entrada, ENT_QUOTES, 'UTF-8'); ?></textarea>
        <button type="submit">Procesar registros</button>
    </form>

    <?php if (count($errores) > 0) { ?>
        <div class="errores">
            <h2>La informacion no esta bien formateada</h2>
            <p>Hay errores en las siguientes lineas:</p>
            <ul>
                <?php foreach ($errores as $error) { ?>
                    <li><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li>
                <?php } ?>
            </ul>
            <p>Revisa la informacion y vuelve a enviarla.</p>
        </div>
    <?php } ?>

    <?php if ($mostrarResultado) { ?>
        <h2>Resumen de inventario</h2>
        <?php foreach ($datos as $producto => $pasillos) { ?>
            <?php
            $totalProducto = 0;
            foreach ($pasillos as $estanterias) {
                $totalProducto += array_sum($estanterias);
            }
            ksort($pasillos, SORT_NUMERIC);
            ?>
            <h3>Producto: <?php echo htmlspecialchars($producto, ENT_QUOTES, 'UTF-8'); ?></h3>
            <p>Total: <?php echo $totalProducto; ?> <?php echo $totalProducto == 1 ? 'unidad' : 'unidades'; ?></p>
            <ul>
                <?php foreach ($pasillos as $pasillo => $estanterias) { ?>
                    <?php
                    $totalPasillo = array_sum($estanterias);
                    $listaEstanterias = array_keys($estanterias);
                    sort($listaEstanterias, SORT_NUMERIC);
                    $palabra = count($listaEstanterias) == 1 ? 'estanteria' : 'estanterias';
                    $textoEstanterias = implode(', ', $listaEstanterias);
                    if (count($listaEstanterias) > 1) {
                        $ultima = array_pop($listaEstanterias);
                        $textoEstanterias = implode(', ', $listaEstanterias) . ' y ' . $ultima;
                    }
                    ?>
                    <li>
                        <?php echo $totalPasillo; ?> <?php echo $totalPasillo == 1 ? 'unidad' : 'unidades'; ?> en el pasillo
                        <?php echo $pasillo; ?>,
                        <?php echo $palabra . ' ' . $textoEstanterias; ?>.
                    </li>
                <?php } ?>
            </ul>
        <?php } ?>
    <?php } ?>
</body>
</html>
