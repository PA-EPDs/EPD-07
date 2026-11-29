<!DOCTYPE html>
<!--
Click nbfs://nbhost/SystemFileSystem/Templates/Licenses/license-default.txt to change this license
Click nbfs://nbhost/SystemFileSystem/Templates/Project/PHP/PHPProject.php to edit this template
-->

<?php
// LISTAS DE OPCIONES
$tipos = ["Profesor/a", "Técnico"];

$equipos = [
    "Ordenador profesor",
    "Ordenador alumno",
    "Red",
    "Proyector",
    "Pantalla",
    "Iluminación",
    "Climatización",
    "Otros"
];

// DATOS DEL FORMULARIO
$datos = [
    "nombre" => "",
    "tipo" => "",
    "identificacion" => "",
    "laboratorio" => "",
    "fecha" => "",
    "hora" => "",
    "equipo" => "",
    "numero_equipos" => "",
    "coste" => "",
    "dias" => "",
    "descripcion" => ""
];

$errores = [];
$resultado = false;

// FUNCIÓN PARA EVITAR PROBLEMAS CON HTML
function limpiar($valor) {
    return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
}

// FUNCIÓN PARA AVANZAR AL SIGUIENTE DÍA LABORABLE
function siguienteDiaLaborable($fecha, &$finDeSemana) {

    $fecha = $fecha->modify('+1 day');

    while ($fecha->format('N') >= 6) {
        $finDeSemana = true;
        $fecha = $fecha->modify('+1 day');
    }

    return $fecha->setTime(9, 0);
}

// FUNCIÓN PARA CALCULAR LA FECHA LÍMITE
function calcularFechaLimite($fecha, $dias, &$finDeSemana) {

    // Convertimos los días en minutos laborables
    $minutos = (int) round($dias * 480);

    while ($fecha->format('N') >= 6) {
        $finDeSemana = true;
        $fecha = $fecha->modify('+1 day')->setTime(9, 0);
    }

    // Si es antes de las 9, comenzamos a las 9
    if ($fecha->format('H:i') < '09:00') {
        $fecha = $fecha->setTime(9, 0);
    }

    // Si son las 17 o más, pasamos al siguiente día
    if ($fecha->format('H:i') >= '17:00') {
        $fecha = siguienteDiaLaborable($fecha, $finDeSemana);
    }

    while ($minutos > 0) {

        $finJornada = $fecha->setTime(17, 0);

        $disponibles = ($finJornada->getTimestamp() - $fecha->getTimestamp()) / 60;

        if ($minutos <= $disponibles) {

            $fecha = $fecha->modify("+$minutos minutes");
            $minutos = 0;
        } else {

            $minutos -= $disponibles;

            $fecha = siguienteDiaLaborable(
                    $fecha,
                    $finDeSemana
            );
        }
    }

    return $fecha;
}

// PROCESAMIENTO DEL FORMULARIO
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // RECOGER Y LIMPIAR DATOS
    foreach ($datos as $campo => $valor) {
        $datos[$campo] = trim($_POST[$campo] ?? "");
    }

    // 1. NOMBRE
    if ($datos["nombre"] == "") {
        $errores["nombre"] = "El nombre es obligatorio.";
    } elseif (mb_strlen($datos["nombre"], 'UTF-8') > 120) {
        $errores["nombre"] = "Máximo 120 caracteres.";
    }

    // 2. TIPO DE INFORMANTE
    if (!in_array($datos["tipo"], $tipos)) {
        $errores["tipo"] = "Seleccione un tipo válido.";
    }

    // 3. IDENTIFICACIÓN
    if ($datos["tipo"] == "Profesor/a") {
        $patron = "/^PRO\d{6}$/";
    } elseif ($datos["tipo"] == "Técnico") {
        $patron = "/^TEC\d{6}$/";
    } else {
        $patron = "";
    }

    if ($patron == "" ||
            !preg_match($patron, $datos["identificacion"])) {

        $errores["identificacion"] = "Identificación incorrecta o no corresponde al tipo.";
    }

    // 4. LABORATORIO
    if (!preg_match(
                    "/^(LAB|AUL)-\d{3}$/",
                    $datos["laboratorio"]
            )) {
        $errores["laboratorio"] = "Debe tener formato LAB-001 o AUL-001.";
    }

    // 5. FECHA
    $fechaDeteccion = false;

    if ($datos["fecha"] == "") {

        $errores["fecha"] = "La fecha es obligatoria.";
    } else {

        $fechaDeteccion = date_create_from_format(
                '!Y-m-d',
                $datos["fecha"]
        );

        $partes = explode("-", $datos["fecha"]);

        if (
                !$fechaDeteccion ||
                count($partes) != 3 ||
                !checkdate(
                        (int) $partes[1],
                        (int) $partes[2],
                        (int) $partes[0]
                ) ||
                $fechaDeteccion->format('Y-m-d') != $datos["fecha"]
        ) {

            $errores["fecha"] = "La fecha no es válida.";
        } else {

            $hoy = new DateTimeImmutable(date("Y-m-d"));

            if ($fechaDeteccion > $hoy) {

                $errores["fecha"] = "La fecha no puede ser posterior a hoy.";
            } else {

                $diferencia = $fechaDeteccion->diff($hoy)->days;

                if ($diferencia > 15) {
                    $errores["fecha"] = "La fecha no puede ser anterior a 15 días.";
                }
            }
        }
    }

    // 6. HORA
    if (!preg_match(
                    "/^([01][0-9]|2[0-3]):[0-5][0-9]$/",
                    $datos["hora"]
            )) {
        $errores["hora"] = "Introduzca una hora válida (HH:MM).";
    }

    // 7. EQUIPO AFECTADO
    if (!in_array($datos["equipo"], $equipos)) {
        $errores["equipo"] = "Seleccione un equipo válido.";
    }

    // 8. NÚMERO DE EQUIPOS
    if (!preg_match("/^\d+$/", $datos["numero_equipos"])) {

        $errores["numero_equipos"] = "Debe introducir un número entero.";
    } else {

        $numero = intval($datos["numero_equipos"]);

        if ($numero < 1 || $numero > 40) {
            $errores["numero_equipos"] = "El número debe estar entre 1 y 40.";
        }
    }

    // 9. COSTE (OPCIONAL)
    if ($datos["coste"] != "") {

        if (
                !is_numeric($datos["coste"]) ||
                !preg_match(
                        "/^\d+(\.\d{1,2})?$/",
                        $datos["coste"]
                )
        ) {

            $errores["coste"] = "Introduzca un importe con máximo 2 decimales.";
        } else {

            $coste = floatval($datos["coste"]);

            if ($coste < 10 || $coste > 5000) {
                $errores["coste"] = "El coste debe estar entre 10 y 5000 euros.";
            }
        }
    }

    // 10. DÍAS DE RESOLUCIÓN
    if (!preg_match("/^\d+(\.\d)?$/", $datos["dias"])) {

        $errores["dias"] = "Introduzca un número con máximo un decimal.";
    } else {

        $dias = floatval($datos["dias"]);

        if ($dias < 0.5 || $dias > 10.0) {
            $errores["dias"] = "Debe estar entre 0.5 y 10.0 días.";
        }
    }

    // 11. DESCRIPCIÓN
    if ($datos["descripcion"] == "") {

        $errores["descripcion"] = "La descripción es obligatoria.";
    } elseif (
            mb_strlen($datos["descripcion"], 'UTF-8') > 500
    ) {

        $errores["descripcion"] = "Máximo 500 caracteres.";
    }


    // SI NO HAY ERRORES, PROCESAMOS LOS DATOS
    if (empty($errores)) {

        $fechaCompleta = DateTimeImmutable::createFromFormat(
                '!Y-m-d H:i',
                $datos["fecha"] . ' ' . $datos["hora"]
        );

        $finDeSemana = false;

        $fueraHorario = (
                $fechaCompleta->format('N') >= 6 ||
                $datos["hora"] < '09:00' ||
                $datos["hora"] >= '17:00'
                );

        $fechaLimite = calcularFechaLimite(
                $fechaCompleta,
                floatval($datos["dias"]),
                $finDeSemana
        );

        $resultado = true;
    }
}
?>

<!DOCTYPE html>
<html lang="es">

    <head>
        <meta charset="UTF-8">
        <title>Gestión de incidencias</title>

        <style>
            body {
                font-family: Arial, sans-serif;
                margin: 30px;
            }

            label {
                display: block;
                margin-top: 12px;
            }

            input, select, textarea {
                padding: 7px;
                margin-top: 5px;
                width: 300px;
            }

            input[type="radio"] {
                width: auto;
            }

            input[type="submit"] {
                margin-top: 20px;
                cursor: pointer;
                width: auto;
            }

            .campo-invalido {
                border: 2px solid red;
            }

            .error {
                color: red;
                font-size: 14px;
            }

            .resultado {
                margin-top: 30px;
                padding: 20px;
                border: 1px solid #ccc;
            }
        </style>

    </head>

    <body>

        <h1>Gestión de incidencias de laboratorio</h1>

<?php if (!$resultado): ?>

            <form method="POST" action="">

                <label>Nombre del informante:</label>

                <input type="text" name="nombre"
                       value="<?= limpiar($datos['nombre']) ?>"
                       class="<?= isset($errores['nombre']) ? 'campo-invalido' : '' ?>">

    <?php if (isset($errores['nombre'])): ?>
                    <p class="error"><?= $errores['nombre'] ?></p>
    <?php endif; ?>


                <label>Tipo de informante:</label>

    <?php foreach ($tipos as $tipo): ?>

                    <input type="radio" name="tipo"
                           value="<?= limpiar($tipo) ?>"
        <?= $datos['tipo'] == $tipo ? 'checked' : '' ?>>

                <?= limpiar($tipo) ?>

    <?php endforeach; ?>

    <?php if (isset($errores['tipo'])): ?>
                    <p class="error"><?= $errores['tipo'] ?></p>
    <?php endif; ?>


                <label>Número de identificación:</label>

                <input type="text" name="identificacion"
                       value="<?= limpiar($datos['identificacion']) ?>"
                       class="<?= isset($errores['identificacion']) ? 'campo-invalido' : '' ?>">

    <?php if (isset($errores['identificacion'])): ?>
                    <p class="error"><?= $errores['identificacion'] ?></p>
                <?php endif; ?>


                <label>Laboratorio:</label>

                <input type="text" name="laboratorio"
                       value="<?= limpiar($datos['laboratorio']) ?>"
                       class="<?= isset($errores['laboratorio']) ? 'campo-invalido' : '' ?>">

                <?php if (isset($errores['laboratorio'])): ?>
                    <p class="error"><?= $errores['laboratorio'] ?></p>
                <?php endif; ?>


                <label>Fecha de detección:</label>

                <input type="date" name="fecha"
                       value="<?= limpiar($datos['fecha']) ?>"
                       class="<?= isset($errores['fecha']) ? 'campo-invalido' : '' ?>">

    <?php if (isset($errores['fecha'])): ?>
                    <p class="error"><?= $errores['fecha'] ?></p>
                <?php endif; ?>


                <label>Hora de detección:</label>

                <input type="text" name="hora"
                       placeholder="HH:MM"
                       value="<?= limpiar($datos['hora']) ?>"
                       class="<?= isset($errores['hora']) ? 'campo-invalido' : '' ?>">

                <?php if (isset($errores['hora'])): ?>
                    <p class="error"><?= $errores['hora'] ?></p>
                <?php endif; ?>


                <label>Equipo afectado:</label>

                <select name="equipo"
                        class="<?= isset($errores['equipo']) ? 'campo-invalido' : '' ?>">

                    <option value="">Sin valor</option>

                <?php foreach ($equipos as $equipo): ?>

                        <option value="<?= limpiar($equipo) ?>"
        <?= $datos['equipo'] == $equipo ? 'selected' : '' ?>>

        <?= limpiar($equipo) ?>

                        </option>

    <?php endforeach; ?>

                </select>

                <?php if (isset($errores['equipo'])): ?>
                    <p class="error"><?= $errores['equipo'] ?></p>
    <?php endif; ?>


                <label>Número de equipos afectados:</label>

                <input type="number" name="numero_equipos"
                       value="<?= limpiar($datos['numero_equipos']) ?>"
                       class="<?= isset($errores['numero_equipos']) ? 'campo-invalido' : '' ?>">

                    <?php if (isset($errores['numero_equipos'])): ?>
                    <p class="error"><?= $errores['numero_equipos'] ?></p>
                            <?php endif; ?>


                <label>Coste estimado de reparación:</label>

                <input type="number" name="coste" step="0.01"
                       value="<?= limpiar($datos['coste']) ?>"
                       class="<?= isset($errores['coste']) ? 'campo-invalido' : '' ?>">

    <?php if (isset($errores['coste'])): ?>
                    <p class="error"><?= $errores['coste'] ?></p>
                <?php endif; ?>


                <label>Días laborables para resolución:</label>

                <input type="number" name="dias" step="0.1"
                       value="<?= limpiar($datos['dias']) ?>"
                       class="<?= isset($errores['dias']) ? 'campo-invalido' : '' ?>">

    <?php if (isset($errores['dias'])): ?>
                    <p class="error"><?= $errores['dias'] ?></p>
                <?php endif; ?>


                <label>Descripción de la incidencia:</label>

                <textarea name="descripcion"
                          class="<?= isset($errores['descripcion']) ? 'campo-invalido' : '' ?>"><?= limpiar($datos['descripcion']) ?></textarea>

    <?php if (isset($errores['descripcion'])): ?>
                    <p class="error"><?= $errores['descripcion'] ?></p>
                <?php endif; ?>


                <br>

                <input type="submit" value="Enviar">

            </form>


<?php else: ?>

            <div class="resultado">

                <h2>Resumen de la incidencia</h2>

                <p>
                    <strong>Informante:</strong>

    <?= $datos['tipo'] == 'Profesor/a' ? 'Profesora' : 'Técnico' ?>

                <?= limpiar($datos['nombre']) ?>

                    (<?= limpiar($datos['identificacion']) ?>)
                </p>

                <p>
                    <strong>Laboratorio:</strong>
    <?= limpiar($datos['laboratorio']) ?>
                </p>

                <p>
                    <strong>Detección:</strong>

            <?= $fechaCompleta->format('d/m/Y') ?>

                    a las <?= limpiar($datos['hora']) ?>
                </p>

                <p>
                    <strong>Equipo afectado:</strong>

                    <?= limpiar($datos['equipo']) ?>

                    (<?= intval($datos['numero_equipos']) ?> equipos)
                </p>

                <p>
                    <strong>Coste estimado de reparación:</strong>

    <?php if ($datos['coste'] != ""): ?>

                        <?= number_format(floatval($datos['coste']), 2, ',', '.') ?> €

    <?php else: ?>

                        No estimado

                    <?php endif; ?>
                </p>

                <p>
                    <strong>Días laborables de resolución:</strong>
    <?= limpiar($datos['dias']) ?> días
                </p>

                <p>
                    <strong>Fecha límite de resolución:</strong>

    <?= $fechaLimite->format('d/m/Y - H:i') ?>
                </p>

    <?php if ($fueraHorario): ?>

                    <p>
                        <em>
                            Detección fuera del horario de atención:
                            el cómputo comienza en el siguiente momento
                            laborable a las 9:00.
                        </em>
                    </p>

                    <?php endif; ?>

    <?php if ($finDeSemana): ?>

                    <p>
                        <em>Fin de semana excluido del cálculo.</em>
                    </p>

    <?php endif; ?>

                <p>
                    <strong>Descripción:</strong>

                <?=
                mb_convert_case(
                        $datos['descripcion'],
                        MB_CASE_UPPER,
                        'UTF-8'
                )
                ?>
                </p>

                <br>

                <a href="index.php">Registrar otra incidencia</a>

            </div>

<?php endif; ?>

    </body>
</html>
