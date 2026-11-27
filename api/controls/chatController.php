<?php
defined('APP_ACTIVE') or die('Access denied!');

/* Asistente virtual: en esta instalación aún no tiene un servicio de IA conectado,
   así que responde con un mensaje informativo (el chat del sitio lo muestra). */
class chatController extends Controller {

    public function index() {
        response_error('Método no permitido.', 405);
    }

    public function get($id) {
        response_error('Método no permitido.', 405);
    }

    public function create() {
        is_method_post();
        response_json(['reply' => 'El asistente virtual todavía no está configurado en esta instalación. Puedes utilizar los formularios o contactar directamente con un coach.'], 503);
    }

    public function update($id) {
        response_error('Método no permitido.', 405);
    }

    public function delete($id) {
        response_error('Método no permitido.', 405);
    }
}
