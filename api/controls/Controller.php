<?php
defined('APP_ACTIVE') or die('Access denied!');

/* Contrato que deben cumplir todos los controladores.
   El router llama a estos métodos según el verbo HTTP. */
abstract class Controller {

    // GET /recurso  (lista). Por defecto no existe.
    public function index() {
        response_error('Recurso no disponible.', 404);
    }

    public abstract function get($id);       // GET    /recurso/{id}
    public abstract function create();       // POST   /recurso
    public abstract function update($id);    // PUT    /recurso/{id}
    public abstract function delete($id);    // DELETE /recurso/{id}
}
