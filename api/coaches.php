<?php
require_once __DIR__ . '/conexion.php';

function validar_coach(array $datos): array {
    $nombre=limpiar($datos['nombre']??''); $correo=limpiar($datos['correo']??'');
    $telefono=limpiar($datos['telefono']??''); $especialidad=limpiar($datos['especialidad']??'');
    $experiencia=limpiar($datos['experiencia']??''); $descripcion=limpiar($datos['descripcion']??'');
    $especialidades=['Musculación','Entrenamiento funcional','Entrenamiento personal','Preparación física','Nutrición deportiva','Otra'];
    $experiencias=['Sin experiencia profesional','Menos de 1 año','1 a 3 años','4 a 6 años','Más de 6 años'];
    $digitos=preg_replace('/\D/','',$telefono);
    if (mb_strlen($nombre)<3 || !filter_var($correo,FILTER_VALIDATE_EMAIL) || strlen($digitos)<10 || strlen($digitos)>15 || !in_array($especialidad,$especialidades,true) || !in_array($experiencia,$experiencias,true)) {
        responder(['message'=>'Revisa los datos del formulario.'],400);
    }
    return [mb_substr($nombre,0,80),mb_substr($correo,0,100),mb_substr($telefono,0,20),$especialidad,$experiencia,mb_substr($descripcion,0,400)];
}

$method=$_SERVER['REQUEST_METHOD'];
try {
    if ($method==='GET') {
        $coaches=$pdo->query('SELECT id,nombre,correo,telefono,especialidad,experiencia,descripcion,fecha_solicitud AS fecha FROM coaches ORDER BY id DESC')->fetchAll();
        foreach ($coaches as &$c) $c['id']=(int)$c['id'];
        responder($coaches);
    }
    if ($method==='POST' || $method==='PUT') {
        $datos=obtener_json(); $coach=validar_coach($datos);
        if ($method==='POST') {
            $stmt=$pdo->prepare('INSERT INTO coaches (nombre,correo,telefono,especialidad,experiencia,descripcion) VALUES (?,?,?,?,?,?)');
            $stmt->execute($coach);
            responder(['ok'=>true,'message'=>'Solicitud enviada correctamente.','id'=>(int)$pdo->lastInsertId()]);
        }
        $id=filter_var($datos['id']??$_GET['id']??null,FILTER_VALIDATE_INT);
        if (!$id || $id<1) responder(['message'=>'ID de coach no válido.'],400);
        $stmt=$pdo->prepare('UPDATE coaches SET nombre=?,correo=?,telefono=?,especialidad=?,experiencia=?,descripcion=? WHERE id=?');
        $stmt->execute([...$coach,$id]);
        $check=$pdo->prepare('SELECT id FROM coaches WHERE id=?'); $check->execute([$id]);
        if (!$check->fetch()) responder(['message'=>'La solicitud de coach ya no existe.'],404);
        responder(['ok'=>true,'message'=>'Datos del coach actualizados correctamente.']);
    }
    if ($method==='DELETE') {
        $id=filter_var($_GET['id']??null,FILTER_VALIDATE_INT);
        if (!$id || $id<1) responder(['message'=>'ID de coach no válido.'],400);
        $stmt=$pdo->prepare('DELETE FROM coaches WHERE id=?'); $stmt->execute([$id]);
        if (!$stmt->rowCount()) responder(['message'=>'El coach no existe o ya fue eliminado.'],404);
        responder(['ok'=>true,'message'=>'Coach eliminado correctamente.']);
    }
    responder(['message'=>'Método no permitido.'],405);
} catch (Throwable $e) {
    responder(['message'=>'Ocurrió un error al procesar los datos del coach. Verifica que el correo no esté duplicado si configuraste esa restricción.'],500);
}
