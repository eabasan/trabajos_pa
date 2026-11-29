<!DOCTYPE html>
<!--
Click nbfs://nbhost/SystemFileSystem/Templates/Licenses/license-default.txt to change this license
Click nbfs://nbhost/SystemFileSystem/Templates/Project/PHP/PHPProject.php to edit this template
-->
<?php
$actividades = array("Spinning", "Yoga", "Natación", "Tenis", "Pilates", "Aeróbicos");
$instructores = array("Ana López", "Miguel Torres", "Carmen Ruiz", "David García", "Laura Martín");

$numReservas = 0;
$errorNum = "";

if (isset($_GET['num_reservas'])) {
    $valor = trim($_GET['num_reservas']);
    if (is_numeric($valor) && intval($valor) >= 1 && intval($valor) <= 20) {
        $numReservas = intval($valor);
    } else {
        $errorNum = "Introduce un número válido de reservas (mínimo 1).";
    }
}

$reservas = array();
$errores = array();
$valido = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reservas'])) {
    $datos = $_POST['reservas'];
    $numReservas = count($datos);
    $hayErrores = false;
    $hoy = date('Y-m-d');

    for ($i = 0; $i < $numReservas; $i++) {
        $fecha = isset($datos[$i]['fecha']) ? trim($datos[$i]['fecha']) : '';
        $act = isset($datos[$i]['actividad']) ? trim($datos[$i]['actividad']) : '';
        $inst = isset($datos[$i]['instructor']) ? trim($datos[$i]['instructor']) : '';
        $duracion = isset($datos[$i]['duracion']) ? trim($datos[$i]['duracion']) : '';
        $obs = isset($datos[$i]['observaciones']) ? trim($datos[$i]['observaciones']) : '';
        $part = isset($datos[$i]['participantes']) ? trim($datos[$i]['participantes']) : '';

        $reservas[$i] = array(
            'fecha' => $fecha,
            'actividad' => $act,
            'instructor' => $inst,
            'duracion' => $duracion,
            'observaciones' => $obs,
            'participantes' => $part
        );
        $errores[$i] = array();

        if ($fecha === '') {
            $errores[$i]['fecha'] = "La fecha es obligatoria.";
            $hayErrores = true;
        } else {
            $partes = explode('-', $fecha);
            if (count($partes) !== 3 || !checkdate(intval($partes[1]), intval($partes[2]), intval($partes[0]))) {
                $errores[$i]['fecha'] = "El formato de fecha no es válido.";
                $hayErrores = true;
            } elseif ($fecha < $hoy) {
                $errores[$i]['fecha'] = "La fecha no puede ser anterior a hoy (" . date('d/m/Y') . ").";
                $hayErrores = true;
            }
        }

        if ($act === '' || !in_array($act, $actividades)) {
            $errores[$i]['actividad'] = "Debes seleccionar una actividad válida.";
            $hayErrores = true;
        }

        if ($inst === '' || !in_array($inst, $instructores)) {
            $errores[$i]['instructor'] = "Debes seleccionar un instructor válido.";
            $hayErrores = true;
        }

        if ($duracion === '' || !preg_match('/^\d+$/', $duracion) || intval($duracion) < 30 || intval($duracion) > 180) {
            $errores[$i]['duracion'] = "La duración tiene que estar entre 30 y 180 minutos.";
            $hayErrores = true;
        }

        if (mb_strlen($obs, 'UTF-8') > 300) {
            $errores[$i]['observaciones'] = "Las observaciones no pueden superar los 300 caracteres.";
            $hayErrores = true;
        }

        if ($part === '' || !preg_match('/^\d+$/', $part) || intval($part) < 1 || intval($part) > 25) {
            $errores[$i]['participantes'] = "Los participantes deben estar entre 1 y 25.";
            $hayErrores = true;
        }
    }

    if (!$hayErrores) {
        $valido = true;

        // Ordenar por fecha e instructor ascendente
        usort($reservas, function($a, $b) {
            if ($a['fecha'] === $b['fecha']) {
                return strcmp($a['instructor'], $b['instructor']);
            }
            return strcmp($a['fecha'], $b['fecha']);
        });
    }
}
?>
<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="UTF-8">
        <title>EPD 7 - Ejercicio 1</title>
        <link rel="stylesheet" href="estilos.css">
    </head>
    <body>
        <h1>Coordinación de Instalaciones Deportivas</h1>

        <form method="GET" action="index.php">
            <label for="num_reservas">Número de reservas:</label>
            <input type="number" id="num_reservas" name="num_reservas" min="1" max="20" 
                   value="<?php echo $numReservas > 0 ? $numReservas : ''; ?>"
                   class="<?php echo $errorNum !== '' ? 'campo-invalido' : ''; ?>">
            <button type="submit">Configurar formulario</button>
            <?php if ($errorNum !== ''): ?>
                <span class="error-msg"><?php echo $errorNum; ?></span>
            <?php endif; ?>
        </form>

        <?php if ($numReservas > 0 && !$valido): ?>
            <form method="POST" action="index.php?num_reservas=<?php echo $numReservas; ?>">
                <?php for ($i = 0; $i < $numReservas; $i++): 
                    $r = isset($reservas[$i]) ? $reservas[$i] : array('fecha'=>'','actividad'=>'','instructor'=>'','duracion'=>'','observaciones'=>'','participantes'=>'');
                    $err = isset($errores[$i]) ? $errores[$i] : array();
                ?>
                    <fieldset>
                        <legend>Reserva #<?php echo ($i + 1); ?></legend>

                        <label for="fecha_<?php echo $i; ?>">Fecha de la actividad:</label>
                        <input type="date" id="fecha_<?php echo $i; ?>" name="reservas[<?php echo $i; ?>][fecha]" 
                               value="<?php echo htmlspecialchars($r['fecha']); ?>"
                               class="<?php echo isset($err['fecha']) ? 'campo-invalido' : ''; ?>"><br>
                        <?php if (isset($err['fecha'])): ?>
                            <span class="error-msg"><?php echo $err['fecha']; ?></span>
                        <?php endif; ?>

                        <label for="actividad_<?php echo $i; ?>">Actividad:</label>
                        <select id="actividad_<?php echo $i; ?>" name="reservas[<?php echo $i; ?>][actividad]"
                                class="<?php echo isset($err['actividad']) ? 'campo-invalido' : ''; ?>">
                            <option value="">Sin valor</option>
                            <?php foreach ($actividades as $act): ?>
                                <option value="<?php echo $act; ?>" <?php echo ($r['actividad'] === $act) ? 'selected' : ''; ?>>
                                    <?php echo $act; ?>
                                </option>
                            <?php endforeach; ?>
                        </select><br>
                        <?php if (isset($err['actividad'])): ?>
                            <span class="error-msg"><?php echo $err['actividad']; ?></span>
                        <?php endif; ?>

                        <label for="instructor_<?php echo $i; ?>">Instructor:</label>
                        <select id="instructor_<?php echo $i; ?>" name="reservas[<?php echo $i; ?>][instructor]"
                                class="<?php echo isset($err['instructor']) ? 'campo-invalido' : ''; ?>">
                            <option value="">Sin valor</option>
                            <?php foreach ($instructores as $inst): ?>
                                <option value="<?php echo $inst; ?>" <?php echo ($r['instructor'] === $inst) ? 'selected' : ''; ?>>
                                    <?php echo $inst; ?>
                                </option>
                            <?php endforeach; ?>
                        </select><br>
                        <?php if (isset($err['instructor'])): ?>
                            <span class="error-msg"><?php echo $err['instructor']; ?></span>
                        <?php endif; ?>

                        <label for="duracion_<?php echo $i; ?>">Duración estimada (min):</label>
                        <input type="number" id="duracion_<?php echo $i; ?>" name="reservas[<?php echo $i; ?>][duracion]" 
                               value="<?php echo htmlspecialchars($r['duracion']); ?>"
                               class="<?php echo isset($err['duracion']) ? 'campo-invalido' : ''; ?>"><br>
                        <?php if (isset($err['duracion'])): ?>
                            <span class="error-msg"><?php echo $err['duracion']; ?></span>
                        <?php endif; ?>

                        <label for="obs_<?php echo $i; ?>">Observaciones:</label>
                        <textarea id="obs_<?php echo $i; ?>" name="reservas[<?php echo $i; ?>][observaciones]" rows="3"
                                  class="<?php echo isset($err['observaciones']) ? 'campo-invalido' : ''; ?>"><?php echo htmlspecialchars($r['observaciones']); ?></textarea><br>
                        <?php if (isset($err['observaciones'])): ?>
                            <span class="error-msg"><?php echo $err['observaciones']; ?></span>
                        <?php endif; ?>

                        <label for="part_<?php echo $i; ?>">Número de participantes:</label>
                        <input type="number" id="part_<?php echo $i; ?>" name="reservas[<?php echo $i; ?>][participantes]" 
                               value="<?php echo htmlspecialchars($r['participantes']); ?>"
                               class="<?php echo isset($err['participantes']) ? 'campo-invalido' : ''; ?>"><br>
                        <?php if (isset($err['participantes'])): ?>
                            <span class="error-msg"><?php echo $err['participantes']; ?></span>
                        <?php endif; ?>
                    </fieldset>
                <?php endfor; ?>

                <button type="submit">Generar planning</button>
            </form>
        <?php endif; ?>

        <?php if ($valido): 
            $totalFilas = count($reservas);
            
            $rowspanFecha = array_fill(0, $totalFilas, 1);
            $rowspanInst = array_fill(0, $totalFilas, 1);

            for ($i = $totalFilas - 2; $i >= 0; $i--) {
                if ($reservas[$i]['fecha'] === $reservas[$i + 1]['fecha']) {
                    $rowspanFecha[$i] = $rowspanFecha[$i + 1] + 1;
                    $rowspanFecha[$i + 1] = 0;

                    if ($reservas[$i]['instructor'] === $reservas[$i + 1]['instructor']) {
                        $rowspanInst[$i] = $rowspanInst[$i + 1] + 1;
                        $rowspanInst[$i + 1] = 0;
                    }
                }
            }

            $instUnicos = array();
            $actUnicas = array();
            $tiempoTotal = 0;
            $partTotal = 0;
        ?>
            <h2>Planning de Actividades</h2>
            <table>
                <thead>
                    <tr>
                        <th colspan="5">Fecha del informe</th>
                        <th><?php echo date('d-m-Y'); ?></th>
                    </tr>
                    <tr>
                        <th>Fecha</th>
                        <th>Instructor</th>
                        <th>Actividad</th>
                        <th>Duración (min)</th>
                        <th>Participantes</th>
                        <th>Observaciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php for ($i = 0; $i < $totalFilas; $i++): 
                        $fila = $reservas[$i];
                        
                        if (!in_array($fila['instructor'], $instUnicos)) {
                            $instUnicos[] = $fila['instructor'];
                        }
                        if (!in_array($fila['actividad'], $actUnicas)) {
                            $actUnicas[] = $fila['actividad'];
                        }
                        $tiempoTotal += intval($fila['duracion']);
                        $partTotal += intval($fila['participantes']);

                        $fechaFmt = date('d/m/Y', strtotime($fila['fecha']));
                        $obsFmt = mb_convert_case($fila['observaciones'], MB_CASE_TITLE, 'UTF-8');
                    ?>
                        <tr>
                            <?php if ($rowspanFecha[$i] > 0): ?>
                                <td rowspan="<?php echo $rowspanFecha[$i]; ?>"><?php echo $fechaFmt; ?></td>
                            <?php endif; ?>

                            <?php if ($rowspanInst[$i] > 0): ?>
                                <td rowspan="<?php echo $rowspanInst[$i]; ?>"><?php echo htmlspecialchars($fila['instructor']); ?></td>
                            <?php endif; ?>

                            <td><?php echo htmlspecialchars($fila['actividad']); ?></td>
                            <td><?php echo intval($fila['duracion']); ?></td>
                            <td><?php echo intval($fila['participantes']); ?></td>
                            <td><?php echo htmlspecialchars($obsFmt); ?></td>
                        </tr>
                    <?php endfor; ?>

                    <tr class="fila-totales">
                        <td>TOTALES</td>
                        <td><?php echo count($instUnicos); ?></td>
                        <td><?php echo count($actUnicas); ?></td>
                        <td><?php echo $tiempoTotal; ?></td>
                        <td><?php echo $partTotal; ?></td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        <?php endif; ?>
    </body>
</html>