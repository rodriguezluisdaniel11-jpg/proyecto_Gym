<?php
// Respuesta informativa: el asistente con IA requiere configurar un servicio adicional.
require_once __DIR__ . '/conexion.php';
responder(['reply' => 'El asistente virtual todavía no está configurado en esta instalación. Puedes utilizar los formularios o contactar directamente con un coach.'], 503);
