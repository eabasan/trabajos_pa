<?php
$email = '';
$tecnico = '';
$errores = [];
$resumen = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    if (filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL) === false) {
        $errores[] = 'Email: "' . htmlspecialchars($email) . '" no es un email válido';
    }

    $tecnico = trim($_POST['tecnico'] ?? '');
    if ($tecnico === '' || mb_strlen($tecnico, 'UTF-8') > 120 || !preg_match('/^[a-zA-ZáéíóúÁÉÍÓÚñÑüÜ\s]+$/u', $tecnico)) {
        $errores[] = 'Nombre: "' . htmlspecialchars($tecnico) . '" solo puede contener letras y espacios (máx. 120 caracteres)';
    }

    $archivoOk = false;
    if (!isset($_FILES['archivo']) || $_FILES['archivo']['error'] !== UPLOAD_ERR_OK) {
        $errores[] = 'Archivo: Error al subir el fichero.';
    } else {
        $tmpName = $_FILES['archivo']['tmp_name'];
        $ext = strtolower(pathinfo($_FILES['archivo']['name'], PATHINFO_EXTENSION));
        $mime = mime_content_type($tmpName);

        if ($ext !== 'txt') {
            $errores[] = 'Archivo: El fichero subido no tiene la extensión esperada (.txt).';
        }
        if ($mime !== 'text/plain') {
            $errores[] = 'Archivo: El fichero subido no presenta el formato esperado.';
        }
        if ($ext === 'txt' && $mime === 'text/plain') {
            $archivoOk = true;
        }
    }

    $totalLineas = 0;
    if ($archivoOk) {
        $lineas = file($tmpName, FILE_IGNORE_NEW_LINES);

        if (count($lineas) > 50) {
            $errores[] = 'Archivo: El fichero supera las 50 líneas.';
        } else {
            $diasValidos = ['LUNES', 'MARTES', 'MIERCOLES', 'MIÉRCOLES', 'JUEVES', 'VIERNES', 'SABADO', 'SÁBADO'];

            foreach ($lineas as $i => $linea) {
                $numLinea = $i + 1;
                $lineaHtml = htmlspecialchars($linea);

                if (trim($linea) === '') {
                    $errores[] = "Línea $numLinea: Línea vacía no permitida";
                    continue;
                }

                $len = mb_strlen($linea, 'UTF-8');
                if ($len > 200) {
                    $errores[] = "Línea $numLinea: Excede 200 caracteres (tiene $len caracteres)";
                    continue;
                }

                if (!preg_match('/^[^#]*#[^#]*#[^#]*#[^#]*#[^#]*$/', $linea)) {
                    $errores[] = "Línea $numLinea: \"$lineaHtml\" Formato incorrecto";
                    continue;
                }

                list($dia, $hInicio, $hFin, $actividad, $lab) = explode('#', $linea);
                $dia = mb_strtoupper(trim($dia), 'UTF-8');
                $hInicio = trim($hInicio);
                $hFin = trim($hFin);
                $actividad = trim($actividad);
                $lab = trim($lab);

                if ($dia === 'DOMINGO') {
                    $errores[] = "Línea $numLinea: \"DOMINGO\" no es un día válido, es festivo";
                } elseif (!in_array($dia, $diasValidos, true)) {
                    $errores[] = "Línea $numLinea: Día no válido";
                }

                $regexHora = '/^([01][0-9]|2[0-3]):[0-5][0-9]$/';
                if (!preg_match($regexHora, $hInicio) || !preg_match($regexHora, $hFin)) {
                    $errores[] = "Línea $numLinea: \"$lineaHtml\" Hora inválida ($hInicio, $hFin)";
                } elseif (strtotime($hFin) <= strtotime($hInicio)) {
                    $errores[] = "Línea $numLinea: \"$lineaHtml\" Hora fin ($hFin) anterior a hora inicio ($hInicio)";
                }

                if ($actividad === '') {
                    $errores[] = "Línea $numLinea: \"$lineaHtml\" Tipo de Actuación vacía";
                }

                if ($lab === '') {
                    $errores[] = "Línea $numLinea: \"$lineaHtml\" Laboratorio vacío";
                } elseif (!preg_match('/^LAB[0-9]{2}$/', $lab)) {
                    $errores[] = "Línea $numLinea: \"$lineaHtml\" Formato incorrecto para el laboratorio";
                }

                $totalLineas++;
            }
        }
    }

    if (empty($errores) && $archivoOk) {
        if (!file_exists('ok')) {
            mkdir('ok', 0777, true);
        }

        $tecnicoLimpio = str_replace(
            ['Á', 'É', 'Í', 'Ó', 'Ú', 'Ü', 'Ñ', 'á', 'é', 'í', 'ó', 'ú', 'ü', 'ñ', ' '],
            ['A', 'E', 'I', 'O', 'U', 'U', 'N', 'a', 'e', 'i', 'o', 'u', 'u', 'n', ''],
            $tecnico
        );
        $rutaDestino = 'ok/horarios_' . $tecnicoLimpio . '_' . time() . '.txt';

        if (move_uploaded_file($tmpName, $rutaDestino)) {
            $resumen = [
                'tecnico' => $tecnico,
                'horarios' => $totalLineas,
                'email' => $email,
                'ruta' => $rutaDestino
            ];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>EPD 8 - Ejercicio 1</title>
</head>
<body>
    <form action="" method="POST" enctype="multipart/form-data">
        <label for="email">Email del coordinador:</label>
        <input type="text" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>"><br><br>

        <label for="tecnico">Nombre del técnico:</label>
        <input type="text" id="tecnico" name="tecnico" value="<?php echo htmlspecialchars($tecnico); ?>"><br><br>

        <label for="archivo">Fichero de horarios:</label>
        <input type="file" id="archivo" name="archivo"><br><br>

        <button type="submit">Enviar</button>
    </form>

    <?php if (!empty($errores)): ?>
        <h3>Errores encontrados:</h3>
        <ul>
            <?php foreach ($errores as $err): ?>
                <li><?php echo $err; ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php if ($resumen !== null): ?>
        <h3>Archivo procesado correctamente</h3>
        <p>Técnico: <?php echo htmlspecialchars($resumen['tecnico']); ?></p>
        <p>Horarios procesados: <?php echo $resumen['horarios']; ?></p>
        <p>Enviado por: <?php echo htmlspecialchars($resumen['email']); ?></p>
        <p>Guardado en: <?php echo htmlspecialchars($resumen['ruta']); ?></p>
    <?php endif; ?>
</body>
</html>