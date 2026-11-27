<?php
defined('APP_ACTIVE') or die('Access denied!');
require_once __DIR__ . '/../models/Inscripcion.php';

/* Inscripciones: el sitio solo las recibe (POST api/inscripcion).
   Los datos personales de los clientes no se exponen públicamente,
   por eso listar, consultar, editar y eliminar no están habilitados. */
class inscripcionController extends Controller {

    public function index() {
        response_error('Método no permitido.', 405);
    }

    public function get($id) {
        response_error('Método no permitido.', 405);
    }

    public function create() {
        is_method_post();
        $inscripcion = new Inscripcion();
        $inscripcion->cargarDesdeRequest(request_body());
        $inscripcion->save();
        response_json(['ok' => true, 'message' => 'Inscripción registrada.', 'id' => $inscripcion->id], 201);
    }

    public function update($id) {
        response_error('Método no permitido.', 405);
    }

    public function delete($id) {
        response_error('Método no permitido.', 405);
    }
}
