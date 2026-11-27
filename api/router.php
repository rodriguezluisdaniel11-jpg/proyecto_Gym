<?php
defined('APP_ACTIVE') or die('Access denied!');

class router
{
    /* Logica de URL Routing
       Recibe la URL (api/<recurso>/<segmento1>/<segmento2>/...) y decide qué se pide:
       0. Controlador   (rutinas, coaches, inscripcion, chat)
       1. Método o id   (index, 5, search...)
       2... Parámetros

       Si no se nombra un método, se decide por el verbo HTTP:
         GET    /rutinas        -> index()       lista
         GET    /rutinas/5      -> get(5)        uno
         POST   /rutinas        -> create()      crear
         PUT    /rutinas/5      -> update(5)     actualizar
         DELETE /rutinas/5      -> delete(5)     eliminar
    */
    public static function start()
    {
        $request = isset($_GET['request']) ? trim($_GET['request'], '/') : '';
        $url = ($request !== '') ? explode('/', $request) : [];

        $control = isset($url[0]) ? strtolower($url[0]) : false;
        $method  = isset($url[1]) ? $url[1] : false;
        $var1    = isset($url[2]) ? $url[2] : false;
        $var2    = isset($url[3]) ? $url[3] : false;

        // Solo letras en el nombre del controlador (evita rutas raras)
        if ($control && preg_match('/^[a-z]+$/', $control)
            && file_exists(__DIR__ . "/controls/{$control}Controller.php")) {

            include_once __DIR__ . "/controls/Controller.php";
            include_once __DIR__ . "/controls/{$control}Controller.php";
            $class = "{$control}Controller";

            if (class_exists($class)) {
                $controller = new $class();

                if (is_a($controller, "Controller")) {
                    // 1) Método explícito:  /coaches/search/valor
                    if (self::esAccion($controller, $method)) {
                        return $controller->$method($var1, $var2);
                    }
                    // 2) Id + método:  /coaches/5/invoices
                    if (is_numeric($method) && self::esAccion($controller, $var1)) {
                        return $controller->$var1($method, $var2);
                    }

                    // 3) Se decide según el verbo HTTP
                    switch ($_SERVER["REQUEST_METHOD"]) {
                        case "GET":
                            if (is_numeric($method)) {
                                return $controller->get((int)$method);
                            }
                            return $controller->index($var1);
                        case "POST":
                            return $controller->create($method, $var1);
                        case "PUT":
                            if (is_numeric($method)) {
                                return $controller->update((int)$method, $var1);
                            }
                            response_error('Falta el id del registro a actualizar.', 400);
                            return;
                        case "DELETE":
                            if (is_numeric($method)) {
                                return $controller->delete((int)$method);
                            }
                            response_error('Falta el id del registro a eliminar.', 400);
                            return;
                        default:
                            response_error('Método no permitido.', 405);
                            return;
                    }
                }
            }
        }
        response_error('Recurso no encontrado.', 404);
    }

    /* ¿Es $nombre un método público del controlador que se puede invocar por URL? */
    private static function esAccion($controller, $nombre): bool
    {
        if (!is_string($nombre) || $nombre === '' || strpos($nombre, '_') === 0) {
            return false;
        }
        return is_callable([$controller, $nombre]);
    }
}
