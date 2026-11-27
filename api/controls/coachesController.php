<?php
defined('APP_ACTIVE') or die('Access denied!');
require_once __DIR__ . '/../models/Coach.php';

/* CRUD de solicitudes de coaches (con certificado adjunto opcional).
   GET api/coaches · GET api/coaches/5 · POST api/coaches (FormData con archivo)
   PUT api/coaches/5 (JSON, sin archivo) · POST api/coaches/5/actualizar (FormData, con archivo)
   DELETE api/coaches/5

   Nota: PHP no llena $_FILES en peticiones PUT, por eso editar con archivo se hace con POST. */
class coachesController extends Controller {

    public function index() {
        is_method_get();
        $coaches = (new Coach())->getAll();
        response_json(array_map(function ($c) { return $c->toArray(); }, $coaches));
    }

    public function get($id) {
        is_method_get();
        $coach = new Coach($id);
        if (!$coach->isInit()) {
            response_error('El coach no existe.', 404);
        }
        response_json($coach->toArray());
    }

    public function create() {
        is_method_post();
        $coach = new Coach();
        $coach->cargarDesdeRequest(datos_request());
        $nuevo = $coach->recibirCertificado($_FILES['certificado'] ?? null);
        try {
            $coach->save();
        } catch (Throwable $e) {
            Coach::borrarArchivo($nuevo);   // no dejar archivos huérfanos si falla la BD
            throw $e;
        }
        response_json(['ok' => true, 'message' => 'Solicitud enviada correctamente.', 'id' => $coach->id], 201);
    }

    // PUT api/coaches/5  (JSON, conserva el certificado actual)
    public function update($id) {
        is_method_put();
        $this->aplicarCambios($id);
    }

    // POST api/coaches/5/actualizar  (FormData: permite reemplazar el certificado)
    public function actualizar($id) {
        is_method_post();
        $this->aplicarCambios($id);
    }

    public function delete($id) {
        is_method_delete();
        $coach = new Coach($id);
        if (!$coach->isInit()) {
            response_error('El coach no existe o ya fue eliminado.', 404);
        }
        $archivo = $coach->certificado;
        $coach->remove();
        Coach::borrarArchivo($archivo);
        response_json(['ok' => true, 'message' => 'Coach eliminado correctamente.']);
    }

    private function aplicarCambios($id) {
        $coach = new Coach($id);
        if (!$coach->isInit()) {
            response_error('La solicitud de coach ya no existe.', 404);
        }
        $anterior = $coach->certificado;
        $coach->cargarDesdeRequest(datos_request());
        $nuevo = $coach->recibirCertificado($_FILES['certificado'] ?? null);
        try {
            $coach->save();
        } catch (Throwable $e) {
            Coach::borrarArchivo($nuevo);
            throw $e;
        }
        if ($nuevo !== null) {
            Coach::borrarArchivo($anterior);   // se reemplazó el certificado: borrar el viejo
        }
        response_json(['ok' => true, 'message' => 'Datos del coach actualizados correctamente.']);
    }
}
