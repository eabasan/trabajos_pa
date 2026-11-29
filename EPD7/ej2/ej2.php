<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="ISO-8859-1">
    <title>EPD7 -Ejercicio 2: Logs de Inventario</title>
    <style>
        body{
            font-family: Arial, Helvetica, sans-serif;
            background-color: #f4f6f9;
            color: #333333;
            margin: 20px;
        }
        .contenedor{
            max-width: 750px;
            margin: 0 auto;
            background-color: #ffffff;
            padding: 25px;
            border-radius: 6px;
            border: 1px solid #cccccc;
        }
        h1, h2{
            color: #1a237e;
            margin-top: 0;
        }
        label{
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
        }
        textarea{
            width: 100%;
            height: 160px;
            padding: 10px;
            border: 1px solid #cccccc;
            border-radius: 4px;
            font-family: Consolas, monospace;
            font-size: 14px;
            box-sizing: border-box;
        }
        .campo-invalido{
            border: 2px solid #c62828;
            background-color: #ffebee;
        }
        button{
            margin-top: 12px;
            padding: 10px 20px;
            background-color: #1a237e;
            color: #ffffff;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 15px;
        }
        button:hover{
            background-color: #283593;
        }
        .caja-error{
            background-color: #ffebee;
            border-left: 4px solid #c62828;
            color: #b71c1c;
            padding: 15px 20px;
            margin-top: 20px;
            line-height: 1.6;
        }
        .caja-resultado{
            background-color: #f9f9f9;
            border-left: 4px solid #1a237e;
            padding: 15px 20px;
            margin-top: 20px;
            line-height: 1.6;
        }
        .detalle-pasillo{
            margin-left: 25px;
        }
    </style>
</head>
<body>
    <div class="contenedor">
        <h1>Procesamiento de Logs de Inventario</h1>

        <?php
        $textoEntrada = '';
        $errores = array();
        $inventario = array();
        $formularioEnviado = ($_SERVER['REQUEST_METHOD'] === 'POST');
        if($formularioEnviado){
            $textoEntrada = isset($_POST['logs']) ? $_POST['logs'] : '';
            $lineas = preg_split('/\r\n|\r|\n/', $textoEntrada);
            $hayContenido = false;
            foreach($lineas as $indice => $lineaOriginal){
                $numLinea = $indice + 1;
                $lineaSinExtremos = trim($lineaOriginal);
                if($lineaSinExtremos === ''){
                    continue;
                }
                $hayContenido = true;
                $lineaValida = true;
                if(strlen($lineaOriginal) > 150){
                    $lineaValida = false;
                }elseif(!preg_match('/^[^#]+#\d+#\d+#\d+$/', $lineaOriginal)){
                    $lineaValida = false;
                }else{
                    $partes = explode('#', $lineaOriginal);
                    $producto = trim($partes[0]);
                    $pasillo = intval($partes[1]);
                    $estanteria = intval($partes[2]);
                    $cantidad = intval($partes[3]);
                    if($producto === '' || $pasillo <= 0 || $estanteria <= 0 || $cantidad < 0){
                        $lineaValida = false;
                    }
                }
                if(!$lineaValida){
                    $errores[] = array(
                        'numero' => $numLinea,
                        'texto' => $lineaOriginal
                    );
                }else{
                    if(!isset($inventario[$producto])){
                        $inventario[$producto] = array(
                            'total' => 0,
                            'pasillos' => array()
                        );
                    }
                    if(!isset($inventario[$producto]['pasillos'][$pasillo])){
                        $inventario[$producto]['pasillos'][$pasillo] = array(
                            'cantidad' => 0,
                            'estanterias' => array()
                        );
                    }
                    $inventario[$producto]['total'] += $cantidad;
                    $inventario[$producto]['pasillos'][$pasillo]['cantidad'] += $cantidad;
                    if(!in_array($estanteria, $inventario[$producto]['pasillos'][$pasillo]['estanterias'])){
                        $inventario[$producto]['pasillos'][$pasillo]['estanterias'][] = $estanteria;
                    }
                }
            }
            if(!$hayContenido){
                $errores[] = array(
                    'numero' => 1,
                    'texto' => '(El &aacute;rea de texto est&aacute; vac&iacute;a)'
                );
            }
        }
        $claseTextarea = (!empty($errores)) ? ' class="campo-invalido"' : '';
        ?>
        <form method="post" action="">
            <label for="logs">Introduzca los registros del inventario (Producto#Num_pasillo#Num_estanteria#Cantidad):</label>
            <textarea id="logs" name="logs"<?php echo $claseTextarea; ?>><?php echo htmlspecialchars($textoEntrada, ENT_QUOTES, 'ISO-8859-1'); ?></textarea>
            <br>
            <button type="submit">Procesar informaci&oacute;n</button>
        </form>
        <?php if ($formularioEnviado): ?>
            <?php if (!empty($errores)): ?>
                <div class="caja-error">
                    <strong>La informaci&oacute;n propuesta no est&aacute; bien formateada. Hay errores en las siguientes l&iacute;neas:</strong><br><br>
                    <?php foreach ($errores as $err): ?>
                        L&iacute;nea <?php echo $err['numero']; ?>: <?php echo htmlspecialchars($err['texto'], ENT_QUOTES, 'ISO-8859-1'); ?><br>
                    <?php endforeach; ?>
                    <br>Revise la informaci&oacute;n.
                </div>
            <?php else: ?>
                <div class="caja-resultado">
                    <h2>Resumen de Inventario</h2>
                    <?php foreach ($inventario as $nombreProducto => $datosProducto): ?>
                        <div>
                            <strong><?php echo htmlspecialchars($nombreProducto, ENT_QUOTES, 'ISO-8859-1'); ?>:</strong>
                            <div class="detalle-pasillo">
                                <?php
                                $total = $datosProducto['total'];
                                $textoUnidadTotal = ($total === 1) ? 'unidad' : 'unidades';
                                echo 'Total: ' . $total . ' ' . $textoUnidadTotal . '<br>';

                                ksort($datosProducto['pasillos']);
                                foreach($datosProducto['pasillos'] as $numPasillo => $datosPasillo){
                                    $cantPasillo = $datosPasillo['cantidad'];
                                    $textoUnidadPasillo = ($cantPasillo === 1) ? 'unidad' : 'unidades';
                                    $estantes = $datosPasillo['estanterias'];
                                    sort($estantes);
                                    if(count($estantes) === 1){
                                        $textoEstantes = 'estanter&iacute;a ' . $estantes[0];
                                    }else{
                                        $ultimo = array_pop($estantes);
                                        $textoEstantes = 'estantes ' . implode(', ', $estantes) . ' y ' . $ultimo;
                                    }
                                    echo $cantPasillo . ' ' . $textoUnidadPasillo . ' en el pasillo ' . $numPasillo . ', ' . $textoEstantes . '.<br>';
                                }
                                ?>
                            </div>
                        </div>
                        <br>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</body>
</html>