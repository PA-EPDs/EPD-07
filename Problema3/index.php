<?php
// =========================================================================
// ZONA COMPARTIDA (Listas permitidas y variables de estado)
// =========================================================================
$actividadesPermitidas = ["Spinning", "Yoga", "Natación", "Tenis", "Pilates", "Aeróbicos"];
$instructoresPermitidos = ["Ana López", "Miguel Torres", "Carmen Ruiz", "David García", "Laura Martín"];

$numReservas = 0;
$reservas = [];      // Datos enviados por el usuario: $reservas[$i]['fecha'], etc.
$errores = [];       // Errores detectados por Dani: $errores[$i]['X'] = "Mensaje";
$mostrarTabla = false;

// =========================================================================
// PARTE DE JONATHAN (Paso 1: Recoger número de reservas por GET)
// =========================================================================
if (isset($_GET['num_reservas'])) {
    // TODO Jonathan: Validar que $_GET['num_reservas'] sea un entero positivo (> 0)
    // y guardarlo en $numReservas. Si no es válido, preparar mensaje de error.
    $valorEntrada = $_GET['num_reservas'];

    if (!is_numeric($valorEntrada) || intval($valorEntrada) != $valorEntrada || intval($valorEntrada) <= 0) {
        $numReservas = 1; // Por defecto si es inválido, mostrar el formulario de nuevo
        $getErrors = array("El número de reservas debe ser un entero positivo mayor que 0.");
    } else {
        $numReservas = intval($valorEntrada);
        $getErrors = array();
    }
}

// =========================================================================
// PARTE DE DANI (Paso 2: Validar y procesar el envío por POST)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generar_planning'])) {
    $reservas = $_POST['reservas'] ?? [];
    $numReservas = count($reservas);

    // TODO Dani:
    // 1. Recorrer $reservas, aplicar trim() y validar cada campo.
    //    Si hay error en la fila $i y campo 'X', guardar en: $errores[$i]['X'] = "Descripción del error";
    // 2. Si empty($errores):
    //    - Aplicar mb_convert_case(..., MB_CASE_TITLE, 'UTF-8') a 'observaciones'.
    //    - Ordenar $reservas con usort() (fecha ascendente, luego instructor ascendente).
    //    - Poner $mostrarTabla = true;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Reservas - EPD 7</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 30px;
            max-width: 900px;
        }
        fieldset {
            border: 1px solid #ccc;
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 5px;
        }
        legend {
            font-weight: bold;
            color: #333;
        }
        label {
            display: block;
            margin-top: 10px;
            font-weight: bold;
        }
        input[type="date"],
        select,
        textarea,
        input[type="number"] {
            padding: 6px 8px;
            margin-top: 4px;
            width: 100%;
            box-sizing: border-box;
            max-width: 300px;
        }
        input[type="submit"],
        button {
            padding: 10px 20px;
            margin-top: 10px;
            cursor: pointer;
            background-color: #4CAF50;
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 1em;
        }
        input[type="submit"]:hover,
        button:hover {
            background-color: #45a049;
        }
        .campo-invalido {
            border: 2px solid red;
            background-color: #ffe6e6;
        }
        .mensaje-error {
            color: red;
            font-size: 0.9em;
            display: block;
            margin-top: 2px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        th, td {
            border: 1px solid #333;
            padding: 8px 10px;
            text-align: left;
        }
        th {
            background-color: #4CAF50;
            color: white;
        }
        tr:nth-child(even) {
            background-color: #f2f2f2;
        }
        h1 {
            color: #333;
        }
        h2 {
            color: #555;
        }
    </style>
</head>
<body>

<h1>Gestión de Reservas - EPD 7</h1>

<?php if ($mostrarTabla): ?>
    <!-- ===================================================================== -->
    <!-- PARTE DE DANI: Renderizado de la tabla resumen con rowspan y colspan  -->
    <!-- ===================================================================== -->
    <?php
        // TODO Dani:
        // 1. Calcular totales (instructores únicos, actividades únicas, suma duración, suma participantes).
        // 2. Pintar la tabla con date('d-m-Y') en cabecera, rowspan en fecha/instructor y colspan en TOTALES.
    ?>

<?php elseif ($numReservas > 0): ?>
    <!-- ===================================================================== -->
    <!-- PARTE DE JONATHAN: Formulario dinámico (prerrellenado + errores)      -->
    <!-- ===================================================================== -->
    <form method="POST" action="">
        <?php for ($i = 0; $i < $numReservas; $i++): ?>
            <fieldset>
                <legend>Reserva #<?= $i + 1 ?></legend>

                <label for="fecha_<?= $i ?>">Fecha:</label>
                <input type="date"
                       id="fecha_<?= $i ?>"
                       name="reservas[<?= $i ?>][fecha]"
                       value="<?= htmlspecialchars($reservas[$i]['fecha'] ?? '') ?>"
                       class="<?= isset($errores[$i]['fecha']) ? 'campo-invalido' : '' ?>">
                <?php if (isset($errores[$i]['fecha'])): ?>
                    <span class="mensaje-error"><?= htmlspecialchars($errores[$i]['fecha']) ?></span>
                <?php endif; ?>

                <label for="actividad_<?= $i ?>">Actividad:</label>
                <select id="actividad_<?= $i ?>"
                        name="reservas[<?= $i ?>][actividad]"
                        class="<?= isset($errores[$i]['actividad']) ? 'campo-invalido' : '' ?>">
                    <option value="">-- Seleccionar --</option>
                    <?php foreach ($actividadesPermitidas as $actividad): ?>
                        <option value="<?= htmlspecialchars($actividad) ?>"
                            <?= ($reservas[$i]['actividad'] ?? '') == $actividad ? 'selected' : '' ?>>
                            <?= htmlspecialchars($actividad) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errores[$i]['actividad'])): ?>
                    <span class="mensaje-error"><?= htmlspecialchars($errores[$i]['actividad']) ?></span>
                <?php endif; ?>

                <label for="instructor_<?= $i ?>">Instructor:</label>
                <select id="instructor_<?= $i ?>"
                        name="reservas[<?= $i ?>][instructor]"
                        class="<?= isset($errores[$i]['instructor']) ? 'campo-invalido' : '' ?>">
                    <option value="">-- Seleccionar --</option>
                    <?php foreach ($instructoresPermitidos as $instructor): ?>
                        <option value="<?= htmlspecialchars($instructor) ?>"
                            <?= ($reservas[$i]['instructor'] ?? '') == $instructor ? 'selected' : '' ?>>
                            <?= htmlspecialchars($instructor) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errores[$i]['instructor'])): ?>
                    <span class="mensaje-error"><?= htmlspecialchars($errores[$i]['instructor']) ?></span>
                <?php endif; ?>

                <label for="duracion_<?= $i ?>">Duración (minutos):</label>
                <input type="number"
                       id="duracion_<?= $i ?>"
                       name="reservas[<?= $i ?>][duracion]"
                       min="1"
                       value="<?= htmlspecialchars($reservas[$i]['duracion'] ?? '') ?>"
                       class="<?= isset($errores[$i]['duracion']) ? 'campo-invalido' : '' ?>">
                <?php if (isset($errores[$i]['duracion'])): ?>
                    <span class="mensaje-error"><?= htmlspecialchars($errores[$i]['duracion']) ?></span>
                <?php endif; ?>

                <label for="participantes_<?= $i ?>">Número de participantes:</label>
                <input type="number"
                       id="participantes_<?= $i ?>"
                       name="reservas[<?= $i ?>][participantes]"
                       min="1"
                       value="<?= htmlspecialchars($reservas[$i]['participantes'] ?? '') ?>"
                       class="<?= isset($errores[$i]['participantes']) ? 'campo-invalido' : '' ?>">
                <?php if (isset($errores[$i]['participantes'])): ?>
                    <span class="mensaje-error"><?= htmlspecialchars($errores[$i]['participantes']) ?></span>
                <?php endif; ?>

                <label for="observaciones_<?= $i ?>">Observaciones:</label>
                <textarea id="observaciones_<?= $i ?>"
                          name="reservas[<?= $i ?>][observaciones]"
                          rows="3"
                          cols="40"
                          class="<?= isset($errores[$i]['observaciones']) ? 'campo-invalido' : '' ?>"><?= htmlspecialchars($reservas[$i]['observaciones'] ?? '') ?></textarea>
                <?php if (isset($errores[$i]['observaciones'])): ?>
                    <span class="mensaje-error"><?= htmlspecialchars($errores[$i]['observaciones']) ?></span>
                <?php endif; ?>
            </fieldset>
        <?php endfor; ?>
        <button type="submit" name="generar_planning">Generar planning</button>
    </form>

<?php else: ?>
    <!-- ===================================================================== -->
    <!-- PARTE DE JONATHAN: Formulario inicial (Método GET)                    -->
    <!-- ===================================================================== -->
    <form method="GET" action="">
        <label for="num_reservas">Número de reservas:</label>
        <input type="number"
               id="num_reservas"
               name="num_reservas"
               min="1"
               step="1"
               placeholder="Introduce un número entero positivo"
               class="<?= (isset($getErrors) && !empty($getErrors)) ? 'campo-invalido' : '' ?>">
        <?php if (isset($getErrors) && !empty($getErrors)): ?>
            <span class="mensaje-error"><?= htmlspecialchars($getErrors[0]) ?></span>
        <?php endif; ?>
        <br>
        <button type="submit">Siguiente</button>
    </form>
<?php endif; ?>

</body>
</html>
