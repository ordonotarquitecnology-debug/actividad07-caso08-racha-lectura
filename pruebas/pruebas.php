<?php

declare(strict_types=1);

// pruebas por http contra el servidor local; reinicia los datos de la base
// uso: php pruebas/pruebas.php http://localhost:8000
$raiz = dirname(__DIR__);
$config = require $raiz . '/config/config.php';
$base = rtrim($argv[1] ?? 'http://localhost:8000', '/') . '/index.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = new mysqli($config['host'], $config['usuario'], $config['clave'], $config['base'], $config['puerto']);
$db->set_charset('utf8mb4');
$fallos = 0;

// vuelve a los datos de partida
function restaurar(): void
{
    global $db, $raiz;
    $db->query('DROP TRIGGER IF EXISTS tr_fallo_detalle');
    $db->multi_query((string) file_get_contents($raiz . '/sql/02_datos.sql'));
    do {
        $resultado = $db->store_result();
        if ($resultado) {
            $resultado->free();
        }
    } while ($db->more_results() && $db->next_result());
}

function sql(string $consulta): string
{
    global $db;
    return implode(', ', array_map(fn ($v) => (string) ($v ?? '-'), $db->query($consulta)->fetch_row()));
}

function comprobar(string $caso, mixed $esperado, mixed $real): void
{
    global $fallos;
    $bien = $esperado === $real;
    $fallos += $bien ? 0 : 1;
    printf("[%s] %-46s esperado: %-24s real: %s\n", $bien ? 'OK' : 'FALLA', $caso, var_export($esperado, true), var_export($real, true));
}

// cada sesion es un curl con sus propias cookies
function preparar(CurlHandle $curl, string $destino, ?array $post): void
{
    curl_setopt($curl, CURLOPT_URL, $destino);
    if ($post === null) {
        curl_setopt($curl, CURLOPT_HTTPGET, true);
    } else {
        curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($post));
    }
}

function pedir(CurlHandle $curl, string $consulta = '', ?array $post = null): array
{
    global $base;
    preparar($curl, $base . $consulta, $post);
    $cuerpo = (string) curl_exec($curl);

    return [curl_getinfo($curl, CURLINFO_RESPONSE_CODE), $cuerpo];
}

function campo(string $html, string $nombre): string
{
    preg_match('/name="' . $nombre . '" value="([^"]*)"/', $html, $hallado);

    return $hallado[1] ?? '';
}

function entrar(string $usuario): CurlHandle
{
    $curl = curl_init();
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => '']);
    [, $html] = pedir($curl, '?ruta=login');
    pedir($curl, '', ['accion' => 'ingresar', 'token' => campo($html, 'token'), 'usuario' => $usuario, 'clave' => 'club123']);

    return $curl;
}

// post de confirmacion tal como lo arma el formulario
function formulario(CurlHandle $curl, int $id = 1): array
{
    [, $html] = pedir($curl, "?ruta=expediente&id=$id");

    return [
        'accion' => 'confirmar',
        'token' => campo($html, 'token'),
        'id' => $id,
        'version' => campo($html, 'version'),
        'clave' => campo($html, 'clave'),
        'datos' => campo($html, 'datos'),
        'observacion' => '',
    ];
}

function token(CurlHandle $curl): string
{
    [, $html] = pedir($curl, '?ruta=inicio');
    if ($html === '') {
        [, $html] = pedir($curl, '?ruta=resumen');
    }

    return campo($html, 'token');
}

const ESTADO = 'SELECT estado, version FROM rachas WHERE id = 1';
const PUNTOS = 'SELECT semanas_validas, premios, puntos_total FROM resultados WHERE racha_id = 1';
const MOVIMIENTOS = 'SELECT (SELECT COUNT(*) FROM resultados WHERE racha_id = 1),
    (SELECT COUNT(*) FROM confirmaciones WHERE racha_id = 1),
    (SELECT COUNT(*) FROM versiones WHERE racha_id = 1 AND accion = "confirmada")';

echo "P01 cuatro semanas, un premio\n";
restaurar();
$sup = entrar('sup.centro');
[$codigo] = pedir($sup, '', formulario($sup));
comprobar('respuesta de la confirmacion', 303, $codigo);
comprobar('semanas, premios, puntos', '4, 1, 13', sql(PUNTOS));
comprobar('estado y version', 'confirmada, 2', sql(ESTADO));

echo "P02 semana 3 pendiente\n";
restaurar();
$db->query("UPDATE entregas SET estado = 'pendiente' WHERE id = 4");
[$codigo] = pedir($sup, '', formulario($sup));
comprobar('respuesta', 303, $codigo);
comprobar('semanas, premios, puntos', '3, 0, 6', sql(PUNTOS));

echo "P03 reseña en semana 9\n";
restaurar();
$datos = formulario($sup);
pedir($sup, '', ['accion' => 'devolver', 'motivo' => 'Falta una reseña'] + $datos);
$op = entrar('op.centro');
$antes = sql('SELECT COUNT(*), MAX(semana) FROM entregas WHERE racha_id = 1');
[$codigo] = pedir($op, '', ['accion' => 'agregar', 'token' => token($op), 'id' => 1, 'version' => 1, 'codigo' => 'R-L1-09', 'semana' => 9, 'estado' => 'aprobada']);
comprobar('respuesta', 409, $codigo);
comprobar('reseñas y semana mayor sin cambios', $antes, sql('SELECT COUNT(*), MAX(semana) FROM entregas WHERE racha_id = 1'));

echo "P04 semana 4 aprobada y una en la 6\n";
restaurar();
$db->query("UPDATE entregas SET estado = 'aprobada' WHERE id = 5");
$db->query("INSERT INTO entregas (racha_id, codigo, semana, estado) VALUES (1, 'R-L1-07', 6, 'aprobada')");
[$codigo] = pedir($sup, '', formulario($sup));
comprobar('respuesta', 303, $codigo);
comprobar('semanas, premios, puntos', '6, 2, 22', sql(PUNTOS));

echo "P05 cuenta de otra sede\n";
restaurar();
$sur = entrar('sup.sur');
[$codigo] = pedir($sur, '?ruta=expediente&id=1');
comprobar('detalle de Centro con supervisor de Sur', 403, $codigo);
$post = ['token' => token($sur)] + formulario($sup);
[$codigo] = pedir($sur, '', $post);
comprobar('post directo de confirmacion', 403, $codigo);
comprobar('movimientos sin cambios', '0, 0, 0', sql(MOVIMIENTOS));
pedir($sup, '', formulario($sup));
$audSur = entrar('aud.sur');
[$codigo, $csv] = pedir($audSur, '?ruta=csv');
comprobar('csv de Auditoria Sur', 200, $codigo);
comprobar('csv incluye S1', true, str_contains($csv, 'S1,'));
comprobar('csv excluye L1 de Centro', false, str_contains($csv, 'L1,'));
[$codigo] = pedir($audSur, '?ruta=csv&sede=1');
comprobar('csv pidiendo la sede 1', 403, $codigo);

echo "P06 fallo despues de la primera escritura\n";
restaurar();
$post = formulario($sup);
$db->query("CREATE TRIGGER tr_fallo_detalle BEFORE INSERT ON detalle_racha FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'fallo simulado'");
[$codigo] = pedir($sup, '', $post);
comprobar('respuesta con fallo', 500, $codigo);
comprobar('movimientos revertidos', '0, 0, 0', sql(MOVIMIENTOS));
comprobar('estado y version sin cambios', 'en_revision, 1', sql(ESTADO));
$db->query('DROP TRIGGER tr_fallo_detalle');
[$codigo] = pedir($sup, '', $post);
comprobar('reintento con la misma clave', 303, $codigo);
comprobar('movimientos tras reintento', '1, 1, 1', sql(MOVIMIENTOS));

echo "P07 repetir la misma peticion\n";
restaurar();
$post = formulario($sup);
pedir($sup, '', $post);
$original = sql('SELECT id, clave FROM confirmaciones WHERE racha_id = 1');
[$codigo] = pedir($sup, '', $post);
comprobar('peticion identica', 303, $codigo);
comprobar('mismo comprobante', $original, sql('SELECT id, clave FROM confirmaciones WHERE racha_id = 1'));
[$codigo] = pedir($sup, '', ['observacion' => 'otro contenido'] + $post);
comprobar('misma clave con datos cambiados', 409, $codigo);
comprobar('movimientos', '1, 1, 1', sql(MOVIMIENTOS));

echo "P08 dos sesiones, claves distintas\n";
restaurar();
global $base;
$sesiones = [entrar('sup.centro'), entrar('sup.centro')];
$posts = array_map(fn ($s) => formulario($s), $sesiones);
// se retiene el expediente para que ambas peticiones compitan por el bloqueo
$db->begin_transaction();
$db->query('SELECT id FROM rachas WHERE id = 1 FOR UPDATE')->free();
$multi = curl_multi_init();
foreach ($sesiones as $i => $sesion) {
    preparar($sesion, $base, $posts[$i]);
    curl_multi_add_handle($multi, $sesion);
}
$inicio = microtime(true);
$liberado = false;
do {
    curl_multi_exec($multi, $activas);
    curl_multi_select($multi, 0.05);
    if (!$liberado && microtime(true) - $inicio > 1.0) {
        $db->commit();
        $liberado = true;
    }
} while ($activas);
if (!$liberado) {
    $db->commit();
}
$codigos = array_map(fn ($s) => curl_getinfo($s, CURLINFO_RESPONSE_CODE), $sesiones);
sort($codigos);
comprobar('una pasa y la otra choca', '303,409', implode(',', $codigos));
comprobar('estado y version', 'confirmada, 2', sql(ESTADO));
comprobar('movimientos', '1, 1, 1', sql(MOVIMIENTOS));
$aud = entrar('aud.centro');
[, $pantalla] = pedir($aud, '?ruta=resumen');
[, $csv] = pedir($aud, '?ruta=csv');
comprobar('total en pantalla', true, str_contains($pantalla, '<th>13</th>'));
comprobar('total en csv', true, str_contains($csv, 'TOTAL,,,,,13'));

echo "E01 solicitud propia con rol supervisor\n";
restaurar();
$post = formulario($sup);
$db->query("UPDATE cuentas SET rol = 'supervisor' WHERE id = 1");
$op = entrar('op.centro');
[$codigo] = pedir($op, '', ['token' => token($op)] + $post);
comprobar('el autor no puede confirmar', 403, $codigo);
comprobar('movimientos', '0, 0, 0', sql(MOVIMIENTOS));

echo "E02 devolver, corregir y reenviar\n";
restaurar();
$datos = formulario($sup);
[$codigo] = pedir($sup, '', ['accion' => 'devolver', 'motivo' => '   '] + $datos);
comprobar('devolver sin motivo', 409, $codigo);
[$codigo] = pedir($sup, '', ['accion' => 'devolver', 'motivo' => 'Revisar semana 4'] + $datos);
comprobar('devolver con motivo', 303, $codigo);
$op = entrar('op.centro');
$comun = ['token' => token($op), 'id' => 1];
[$codigo] = pedir($op, '', ['accion' => 'actualizar', 'version' => 1, 'entrega_id' => 5, 'semana' => 4, 'estado' => 'aprobada'] + $comun);
comprobar('autor corrige', 303, $codigo);
[$codigo] = pedir($op, '', ['accion' => 'enviar', 'version' => 1] + $comun);
comprobar('autor reenvia', 303, $codigo);
comprobar('nueva version en revision', 'en_revision, 2', sql(ESTADO));
[$codigo] = pedir($sup, '', $datos);
comprobar('confirmar con la version antigua', 409, $codigo);
pedir($sup, '', formulario($sup));
comprobar('confirmada en version 3', 'confirmada, 3', sql(ESTADO));
comprobar('historial conservado', '4', sql('SELECT COUNT(*) FROM versiones WHERE racha_id = 1'));

echo "E03 post sin token\n";
restaurar();
[$codigo] = pedir($sup, '', ['token' => ''] + formulario($sup));
comprobar('sin token csrf', 403, $codigo);

echo "Variacion: dos series de cinco semanas\n";
foreach (['A' => [[1, 2, 3, 4, 5], '5, 1, 15'], 'B' => [[1, 2, 4, 5, 7], '5, 0, 10']] as $serie => [$semanas, $esperado]) {
    restaurar();
    $op = entrar('op.centro');
    $t = token($op);
    pedir($op, '', ['accion' => 'crear', 'token' => $t, 'socio_id' => 2]);
    $id = (int) sql('SELECT id FROM rachas WHERE socio_id = 2');
    foreach ($semanas as $semana) {
        pedir($op, '', ['accion' => 'agregar', 'token' => $t, 'id' => $id, 'version' => 1, 'codigo' => "R-L2-0$semana", 'semana' => $semana, 'estado' => 'aprobada']);
    }
    pedir($op, '', ['accion' => 'enviar', 'token' => $t, 'id' => $id, 'version' => 1]);
    $sup = entrar('sup.centro');
    pedir($sup, '', formulario($sup, $id));
    comprobar("serie $serie (" . implode(',', $semanas) . ')', $esperado, sql("SELECT semanas_validas, premios, puntos_total FROM resultados WHERE racha_id = $id"));
}

restaurar();
echo $fallos === 0 ? "\nTodas las pruebas pasaron.\n" : "\nPruebas con fallo: $fallos\n";
exit($fallos === 0 ? 0 : 1);
