<?php
defined('APP_ACTIVE') or die('Access denied!');
require_once __DIR__ . '/../models/Rutina.php';

/* CRUD de rutinas (con sus ejercicios).
   GET api/rutinas · GET api/rutinas/5 · POST api/rutinas · PUT api/rutinas/5 · DELETE api/rutinas/5 */
class rutinasController extends Controller {

    public function index() {
        is_method_get();
        $rutinas = Rutina::listarConEjercicios();
        response_json(array_map(function ($r) { return $r->toArray(); }, $rutinas));
    }

    public function get($id) {
        is_method_get();
        $rutina = new Rutina($id);
        if (!$rutina->isInit()) {
            response_error('La rutina no existe.', 404);
        }
        $rutina->cargarEjercicios();
        response_json($rutina->toArray());
    }

    public function create() {
        is_method_post();
        $rutina = new Rutina();
        $rutina->cargarDesdeRequest(request_body());
        $rutina->guardarConEjercicios();
        response_json(['ok' => true, 'message' => 'Rutina guardada correctamente.', 'id' => $rutina->id], 201);
    }

    public function update($id) {
        is_method_put();
        $rutina = new Rutina($id);
        if (!$rutina->isInit()) {
            response_error('La rutina ya no existe.', 404);
        }
        $rutina->cargarDesdeRequest(request_body());   // el id sale de la URL, nunca del cuerpo
        $rutina->guardarConEjercicios();
        response_json(['ok' => true, 'message' => 'Rutina actualizada correctamente.', 'id' => $rutina->id]);
    }

    public function delete($id) {
        is_method_delete();
        $rutina = new Rutina($id);
        if (!$rutina->isInit()) {
            response_error('La rutina no existe o ya fue eliminada.', 404);
        }
        $rutina->remove();   // los ejercicios se eliminan solos (ON DELETE CASCADE)
        response_json(['ok' => true, 'message' => 'Rutina eliminada correctamente.']);
    }
}
