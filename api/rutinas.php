<?php
require_once __DIR__ . '/conexion.php';

function validar_rutina(array $datos): array {
    $nombre = limpiar($datos['nombre'] ?? '');
    $grupo = limpiar($datos['grupoMuscular'] ?? '');
    $nivel = limpiar($datos['nivel'] ?? '');
    $notas = limpiar($datos['notas'] ?? '');
    $ejercicios = $datos['ejercicios'] ?? [];
    $grupos = ['Pecho', 'Espalda', 'Piernas', 'Glúteos', 'Hombros', 'Bíceps', 'Tríceps', 'Abdomen', 'Cuerpo completo'];
    $niveles = ['Principiante', 'Intermedio', 'Avanzado'];
    if (mb_strlen($nombre) < 3 || !in_array($grupo, $grupos, true) || !in_array($nivel, $niveles, true) || !is_array($ejercicios) || count($ejercicios) < 1 || count($ejercicios) > 20) {
        responder(['message' => 'Completa los datos de la rutina correctamente.'], 400);
    }
    $limpios = [];
    foreach ($ejercicios as $e) {
        $ejNombre = limpiar($e['nombre'] ?? '');
        $series = filter_var($e['series'] ?? null, FILTER_VALIDATE_INT);
        $repeticiones = limpiar($e['repeticiones'] ?? '');
        if (mb_strlen($ejNombre) < 2 || !$series || $series < 1 || $series > 20 || $repeticiones === '') {
            responder(['message' => 'Revisa los ejercicios, series y repeticiones.'], 400);
        }
        $limpios[] = [mb_substr($ejNombre, 0, 80), $series, mb_substr($repeticiones, 0, 20)];
    }
    return [mb_substr($nombre, 0, 70), $grupo, $nivel, mb_substr($notas, 0, 300), $limpios];
}

function listar_rutinas(PDO $pdo): void {
    $rutinas = $pdo->query('SELECT id, nombre, grupo_muscular AS grupoMuscular, nivel, notas, fecha_creacion AS fecha FROM rutinas ORDER BY id DESC')->fetchAll();
    $ejercicios = $pdo->query('SELECT rutina_id, nombre, series, repeticiones FROM ejercicios ORDER BY id ASC')->fetchAll();
    $porRutina = [];
    foreach ($ejercicios as $e) $porRutina[$e['rutina_id']][] = ['nombre'=>$e['nombre'], 'series'=>(int)$e['series'], 'repeticiones'=>$e['repeticiones']];
    foreach ($rutinas as &$r) { $r['id']=(int)$r['id']; $r['ejercicios']=$porRutina[$r['id']] ?? []; }
    responder($rutinas);
}

$method = $_SERVER['REQUEST_METHOD'];
try {
    if ($method === 'GET') listar_rutinas($pdo);

    if ($method === 'POST' || $method === 'PUT') {
        $datos = obtener_json();
        $rutina = validar_rutina($datos);
        $id = filter_var($datos['id'] ?? $_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if ($method === 'PUT' && (!$id || $id < 1)) responder(['message'=>'ID de rutina no válido.'], 400);
        $pdo->beginTransaction();
        if ($method === 'POST') {
            $stmt=$pdo->prepare('INSERT INTO rutinas (nombre, grupo_muscular, nivel, notas) VALUES (?, ?, ?, ?)');
            $stmt->execute(array_slice($rutina,0,4));
            $id=(int)$pdo->lastInsertId();
        } else {
            $stmt=$pdo->prepare('UPDATE rutinas SET nombre=?, grupo_muscular=?, nivel=?, notas=? WHERE id=?');
            $stmt->execute([...array_slice($rutina,0,4), $id]);
            if (!$stmt->rowCount()) {
                $check=$pdo->prepare('SELECT id FROM rutinas WHERE id=?'); $check->execute([$id]);
                if (!$check->fetch()) { $pdo->rollBack(); responder(['message'=>'La rutina ya no existe.'],404); }
            }
            $pdo->prepare('DELETE FROM ejercicios WHERE rutina_id=?')->execute([$id]);
        }
        $stmtE=$pdo->prepare('INSERT INTO ejercicios (rutina_id,nombre,series,repeticiones) VALUES (?,?,?,?)');
        foreach ($rutina[4] as $e) $stmtE->execute([$id,$e[0],$e[1],$e[2]]);
        $pdo->commit();
        responder(['ok'=>true,'message'=>$method==='POST'?'Rutina guardada correctamente.':'Rutina actualizada correctamente.','id'=>$id]);
    }

    if ($method === 'DELETE') {
        $id=filter_var($_GET['id'] ?? null,FILTER_VALIDATE_INT);
        if (!$id || $id < 1) responder(['message'=>'ID de rutina no válido.'],400);
        $stmt=$pdo->prepare('DELETE FROM rutinas WHERE id=?'); $stmt->execute([$id]);
        if (!$stmt->rowCount()) responder(['message'=>'La rutina no existe o ya fue eliminada.'],404);
        responder(['ok'=>true,'message'=>'Rutina eliminada correctamente.']);
    }
    responder(['message'=>'Método no permitido.'],405);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    responder(['message'=>'Ocurrió un error al procesar la rutina.'],500);
}
