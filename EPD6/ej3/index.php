<?php
declare(strict_types=1);

date_default_timezone_set('Europe/Madrid');
header('Content-Type: text/html; charset=ISO-8859-1');

const TIPOS_INFORMANTE = [
    'profesor' => ['etiqueta' => 'Profesor/a', 'prefijo' => 'PRO', 'titulo' => 'Profesora'],
    'tecnico'  => ['etiqueta' => 'Técnico',    'prefijo' => 'TEC', 'titulo' => 'Técnico'],
];

const EQUIPOS = [
    'Ordenador profesor', 'Ordenador alumno', 'Red', 'Proyector',
    'Pantalla', 'Iluminación', 'Climatización', 'Otros',
];

const CAMPOS = [
    'nombre', 'tipo', 'identificador', 'laboratorio', 'fecha', 'hora',
    'equipo', 'num_equipos', 'coste', 'dias', 'descripcion',
];

const HORA_APERTURA = 9;
const HORA_CIERRE = 17;
const HORAS_JORNADA = HORA_CIERRE - HORA_APERTURA;
const DIAS_MAX_ANTIGUEDAD = 15;

function recogerDatos(): array
{
    $datos = [];
    foreach (CAMPOS as $campo) {
        $valor = $_POST[$campo] ?? '';
        $datos[$campo] = is_string($valor)
            ? trim(mb_convert_encoding($valor, 'UTF-8', 'ISO-8859-1'))
            : '';
    }
    return $datos;
}

function validar(array $d): array
{
    $errores = [];

    foreach (array_diff(CAMPOS, ['coste']) as $campo) {
        if ($d[$campo] === '') {
            $errores[$campo] = 'Este campo es obligatorio.';
        }
    }

    if (!isset($errores['nombre']) && mb_strlen($d['nombre'], 'UTF-8') > 120) {
        $errores['nombre'] = 'El nombre no puede superar los 120 caracteres.';
    }

    if (!isset($errores['tipo']) && !isset(TIPOS_INFORMANTE[$d['tipo']])) {
        $errores['tipo'] = 'Seleccione "Profesor/a" o "Técnico".';
    }

    if (!isset($errores['identificador'])) {
        if (!preg_match('/^(PRO|TEC)\d{6}$/', $d['identificador'])) {
            $errores['identificador'] = 'Formato inválido: "PRO" o "TEC" seguido de 6 dígitos (ej.: PRO123456).';
        } elseif (isset(TIPOS_INFORMANTE[$d['tipo']])) {
            $prefijo = TIPOS_INFORMANTE[$d['tipo']]['prefijo'];
            if (!preg_match("/^{$prefijo}\d{6}$/", $d['identificador'])) {
                $errores['identificador'] = 'El identificador de un informante de tipo '
                    . TIPOS_INFORMANTE[$d['tipo']]['etiqueta'] . " debe empezar por $prefijo.";
            }
        }
    }

    if (!isset($errores['laboratorio']) && !preg_match('/^(LAB|AUL)-\d{3}$/', $d['laboratorio'])) {
        $errores['laboratorio'] = 'Formato inválido: "LAB-" o "AUL-" seguido de 3 dígitos (ej.: LAB-001).';
    }

    if (!isset($errores['fecha'])) {
        $errorFecha = validarFecha($d['fecha']);
        if ($errorFecha !== null) {
            $errores['fecha'] = $errorFecha;
        }
    }

    if (!isset($errores['hora']) && !preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $d['hora'])) {
        $errores['hora'] = 'Formato inválido: use HH:MM en 24 horas, de 00:00 a 23:59 (ej.: 08:59).';
    }

    if (!isset($errores['equipo']) && !in_array($d['equipo'], EQUIPOS, true)) {
        $errores['equipo'] = 'Seleccione un equipo de la lista.';
    }

    if (!isset($errores['num_equipos'])) {
        if (!preg_match('/^\d+$/', $d['num_equipos'])) {
            $errores['num_equipos'] = 'Debe ser un número entero positivo.';
        } elseif (intval($d['num_equipos']) < 1 || intval($d['num_equipos']) > 40) {
            $errores['num_equipos'] = 'Debe estar entre 1 y 40 equipos.';
        }
    }

    if ($d['coste'] !== '') {
        if (!is_numeric($d['coste']) || !preg_match('/^\d+(\.\d{1,2})?$/', $d['coste'])) {
            $errores['coste'] = 'Importe inválido: use un número con un máximo de 2 decimales (ej.: 500.00).';
        } elseif (floatval($d['coste']) < 10.00 || floatval($d['coste']) > 5000.00) {
            $errores['coste'] = 'El coste debe estar entre 10.00 y 5000.00 euros.';
        }
    }

    if (!isset($errores['dias'])) {
        if (!preg_match('/^\d+(\.\d)?$/', $d['dias'])) {
            $errores['dias'] = 'Valor inválido: use un número con un máximo de 1 decimal (ej.: 1.5).';
        } elseif (floatval($d['dias']) < 0.5 || floatval($d['dias']) > 10.0) {
            $errores['dias'] = 'Los días laborables deben estar entre 0.5 y 10.0.';
        }
    }

    if (!isset($errores['descripcion']) && mb_strlen($d['descripcion'], 'UTF-8') > 500) {
        $errores['descripcion'] = 'La descripción no puede superar los 500 caracteres.';
    }

    return $errores;
}

function validarFecha(string $texto): ?string
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $texto, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
        return 'La fecha no es válida.';
    }

    $fecha = date_create_from_format('!Y-m-d', $texto);
    $hoy = date_create('today');
    $diferencia = date_diff($fecha, $hoy);

    if ($diferencia->invert === 1) {
        return 'La fecha no puede ser posterior al día de hoy.';
    }
    if ($diferencia->days > DIAS_MAX_ANTIGUEDAD) {
        return 'La fecha no puede ser anterior a ' . DIAS_MAX_ANTIGUEDAD . ' días desde hoy.';
    }
    return null;
}

function esLaborable(DateTimeImmutable $f): bool
{
    return (int)$f->format('N') <= 5;
}

function siguienteLaborable(DateTimeImmutable $f): DateTimeImmutable
{
    do {
        $f = $f->modify('+1 day');
    } while (!esLaborable($f));
    return $f->setTime(HORA_APERTURA, 0);
}

function calcularFechaLimite(DateTimeImmutable $deteccion, float $dias): array
{
    $notas = [];
    $minutos = (int)round($dias * HORAS_JORNADA * 60);
    $actual = $deteccion;

    if (!esLaborable($actual) || $actual >= $actual->setTime(HORA_CIERRE, 0)) {
        $actual = siguienteLaborable($actual);
        $notas[] = 'Detección fuera del horario de atención: el cómputo comienza el siguiente día laborable a las 9:00';
    } elseif ($actual < $actual->setTime(HORA_APERTURA, 0)) {
        $actual = $actual->setTime(HORA_APERTURA, 0);
        $notas[] = 'Detección fuera del horario de atención: el cómputo comienza a las 9:00 de ese mismo día';
    }

    $finSemanaExcluido = false;
    while (true) {
        $disponible = intdiv($actual->setTime(HORA_CIERRE, 0)->getTimestamp() - $actual->getTimestamp(), 60);
        if ($minutos <= $disponible) {
            $limite = $actual->modify("+$minutos minutes");
            break;
        }
        $minutos -= $disponible;
        $siguiente = siguienteLaborable($actual);
        if ($siguiente->setTime(0, 0)->diff($actual->setTime(0, 0))->days > 1) {
            $finSemanaExcluido = true;
        }
        $actual = $siguiente;
    }

    if ($finSemanaExcluido) {
        array_unshift($notas, 'Fin de semana excluido del cálculo');
    }

    return ['limite' => $limite, 'notas' => $notas];
}

function e(string $texto): string
{
    return htmlentities($texto, ENT_QUOTES, 'UTF-8');
}

function clase(array $errores, string $campo): string
{
    return isset($errores[$campo]) ? ' class="campo-invalido"' : '';
}

function mensajeError(array $errores, string $campo): string
{
    return isset($errores[$campo]) ? '<p class="error">' . e($errores[$campo]) . '</p>' : '';
}

$enviado = $_SERVER['REQUEST_METHOD'] === 'POST';
$datos = recogerDatos();
$errores = $enviado ? validar($datos) : [];
$resumen = null;

if ($enviado && !$errores) {
    $deteccion = date_create_immutable_from_format('!Y-m-d H:i', "{$datos['fecha']} {$datos['hora']}");
    $calculo = calcularFechaLimite($deteccion, floatval($datos['dias']));
    $numEquipos = intval($datos['num_equipos']);

    $resumen = [
        'informante'  => TIPOS_INFORMANTE[$datos['tipo']]['titulo'] . " {$datos['nombre']} ({$datos['identificador']})",
        'laboratorio' => $datos['laboratorio'],
        'deteccion'   => $deteccion->format('d/m/Y') . ' a las ' . $deteccion->format('H:i'),
        'equipo'      => "{$datos['equipo']} ($numEquipos " . ($numEquipos === 1 ? 'equipo' : 'equipos') . ')',
        'coste'       => $datos['coste'] === ''
            ? 'No estimado'
            : number_format(floatval($datos['coste']), 2, ',', '.') . '€',
        'limite'      => $calculo['limite']->format('d/m/Y - H:i'),
        'notas'       => $calculo['notas'],
        'descripcion' => mb_convert_case($datos['descripcion'], MB_CASE_UPPER, 'UTF-8'),
    ];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="ISO-8859-1">
    <title>Gesti&oacute;n de incidencias de laboratorio</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>
<h1>Gesti&oacute;n de incidencias de laboratorio</h1>

<?php if ($resumen): ?>
    <section class="resumen">
        <h2>Resumen de la solicitud</h2>
        <p><strong>Informante:</strong> <?= e($resumen['informante']) ?></p>
        <p><strong>Laboratorio:</strong> <?= e($resumen['laboratorio']) ?></p>
        <p><strong>Detecci&oacute;n:</strong> <?= e($resumen['deteccion']) ?></p>
        <p><strong>Equipo afectado:</strong> <?= e($resumen['equipo']) ?></p>
        <p><strong>Coste estimado de reparaci&oacute;n:</strong> <?= e($resumen['coste']) ?></p>
        <p><strong>Fecha l&iacute;mite de resoluci&oacute;n:</strong> <?= e($resumen['limite']) ?></p>
        <?php foreach ($resumen['notas'] as $nota): ?>
            <p class="nota">(<?= e($nota) ?>)</p>
        <?php endforeach; ?>
        <p><strong>Descripci&oacute;n:</strong> <?= nl2br(e($resumen['descripcion'])) ?></p>
    </section>
    <p><a class="boton" href="<?= e($_SERVER['PHP_SELF']) ?>">Registrar otra incidencia</a></p>
<?php else: ?>
    <?php if ($errores): ?>
        <p class="error">Hay campos con errores. Rev&iacute;selos y vuelva a enviar el formulario.</p>
    <?php endif; ?>

    <form action="<?= e($_SERVER['PHP_SELF']) ?>" method="post" novalidate>
        <fieldset>
            <legend>Informante</legend>

            <div class="campo">
                <label class="titulo" for="nombre">Nombre del informante</label>
                <input type="text" id="nombre" name="nombre" value="<?= e($datos['nombre']) ?>"<?= clase($errores, 'nombre') ?>>
                <?= mensajeError($errores, 'nombre') ?>
            </div>

            <div class="campo">
                <span class="titulo" style="font-weight:bold">Tipo de informante</span>
                <div class="opciones">
                    <?php foreach (TIPOS_INFORMANTE as $clave => $tipo): ?>
                        <label>
                            <input type="radio" name="tipo" value="<?= e($clave) ?>"<?= $datos['tipo'] === $clave ? ' checked' : '' ?>>
                            <?= e($tipo['etiqueta']) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?= mensajeError($errores, 'tipo') ?>
            </div>

            <div class="campo">
                <label class="titulo" for="identificador">N&uacute;mero de identificaci&oacute;n</label>
                <input type="text" id="identificador" name="identificador" placeholder="PRO123456 / TEC123456"
                       value="<?= e($datos['identificador']) ?>"<?= clase($errores, 'identificador') ?>>
                <?= mensajeError($errores, 'identificador') ?>
            </div>
        </fieldset>

        <fieldset>
            <legend>Incidencia</legend>

            <div class="campo">
                <label class="titulo" for="laboratorio">Laboratorio</label>
                <input type="text" id="laboratorio" name="laboratorio" placeholder="LAB-001 / AUL-001"
                       value="<?= e($datos['laboratorio']) ?>"<?= clase($errores, 'laboratorio') ?>>
                <?= mensajeError($errores, 'laboratorio') ?>
            </div>

            <div class="campo">
                <label class="titulo" for="fecha">Fecha de detecci&oacute;n de la incidencia</label>
                <input type="date" id="fecha" name="fecha" value="<?= e($datos['fecha']) ?>"<?= clase($errores, 'fecha') ?>>
                <?= mensajeError($errores, 'fecha') ?>
            </div>

            <div class="campo">
                <label class="titulo" for="hora">Hora de detecci&oacute;n de la incidencia (HH:MM)</label>
                <input type="text" id="hora" name="hora" placeholder="08:59" value="<?= e($datos['hora']) ?>"<?= clase($errores, 'hora') ?>>
                <?= mensajeError($errores, 'hora') ?>
            </div>

            <div class="campo">
                <label class="titulo" for="equipo">Equipo afectado</label>
                <select id="equipo" name="equipo"<?= clase($errores, 'equipo') ?>>
                    <option value="">Sin valor</option>
                    <?php foreach (EQUIPOS as $equipo): ?>
                        <option value="<?= e($equipo) ?>"<?= $datos['equipo'] === $equipo ? ' selected' : '' ?>><?= e($equipo) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= mensajeError($errores, 'equipo') ?>
            </div>

            <div class="campo">
                <label class="titulo" for="num_equipos">N&uacute;mero de equipos afectados</label>
                <input type="number" id="num_equipos" name="num_equipos" step="any" value="<?= e($datos['num_equipos']) ?>"<?= clase($errores, 'num_equipos') ?>>
                <?= mensajeError($errores, 'num_equipos') ?>
            </div>

            <div class="campo">
                <label class="titulo" for="coste">Coste estimado de reparaci&oacute;n (&euro;, opcional)</label>
                <input type="number" id="coste" name="coste" step="any" value="<?= e($datos['coste']) ?>"<?= clase($errores, 'coste') ?>>
                <?= mensajeError($errores, 'coste') ?>
            </div>

            <div class="campo">
                <label class="titulo" for="dias">D&iacute;as laborables para resoluci&oacute;n</label>
                <input type="number" id="dias" name="dias" step="any" value="<?= e($datos['dias']) ?>"<?= clase($errores, 'dias') ?>>
                <?= mensajeError($errores, 'dias') ?>
            </div>

            <div class="campo">
                <label class="titulo" for="descripcion">Descripci&oacute;n de la incidencia</label>
                <textarea id="descripcion" name="descripcion"<?= clase($errores, 'descripcion') ?>><?= e($datos['descripcion']) ?></textarea>
                <?= mensajeError($errores, 'descripcion') ?>
            </div>
        </fieldset>

        <button type="submit">Enviar incidencia</button>
    </form>
<?php endif; ?>
</body>
</html>
