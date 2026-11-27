# GYM+ · Proyecto final (PHP + MySQL)

Sitio web de gimnasio con inscripciones, rutinas y solicitudes de coaches.
El backend sigue la arquitectura del proyecto de ejemplo del profesor:
**router + controladores + modelos + conexión Singleton** y devuelve JSON.

## Estructura

```
proyecto_Gym/
├── index.html, style.css          Frontend (HTML + CSS)
├── gym-extra.js                   CRUD de rutinas y coaches (fetch a la API)
├── inscripcion.js                 Formulario de inscripción (fetch a la API)
├── chat.js, hero-slider.js        Chat y portada
├── images/
├── database/
│   ├── gym_plus.sql               Base de datos lista para importar
│   ├── actualizar_certificado.sql Solo si ya importaste una versión anterior (ver abajo)
│   └── datos_ejemplo.sql          Datos de prueba (opcional)
├── uploads/certificados/          Certificados subidos por los coaches (foto o PDF)
└── api/
    ├── .htaccess                  Reescritura de URLs
    ├── index.php                  Punto de entrada de todas las peticiones
    ├── router.php                 Enrutador: URL + verbo HTTP -> controlador
    ├── config.php                 Datos de conexión a MySQL
    ├── lib.php                    Funciones de ayuda (JSON, validación de método)
    ├── controls/                  Controladores
    │   ├── Controller.php         Clase base abstracta
    │   ├── rutinasController.php
    │   ├── coachesController.php
    │   ├── inscripcionController.php
    │   └── chatController.php
    └── models/                    Modelos
        ├── DB.php                 Conexión a MySQL (patrón Singleton)
        ├── Entity.php             Clase base con el CRUD genérico
        ├── Rutina.php, Ejercicio.php, Coach.php, Inscripcion.php
```

## Instalación en XAMPP

1. Instala XAMPP (PHP 7.4 o superior) y abre el **XAMPP Control Panel**.
2. Inicia **Apache** y **MySQL** (botón *Start* de cada uno).
3. Copia la carpeta `proyecto_Gym` dentro de `C:\xampp\htdocs\`.
4. Abre **http://localhost/phpmyadmin** → pestaña **Importar** → elige
   `database/gym_plus.sql` → **Continuar**. Esto crea la base de datos `gym_plus`.
   > Si **ya habías importado** `gym_plus.sql` antes de la función del certificado, importa también
   > `database/actualizar_certificado.sql` (agrega la columna `certificado` a la tabla `coaches`).
5. (Opcional) Importa también `database/datos_ejemplo.sql` para ver rutinas y un coach de prueba.
6. Abre el sitio: **http://localhost/proyecto_Gym/**

Si tu MySQL tiene contraseña o un usuario distinto de `root`, cámbialo en `api/config.php`.

## Endpoints de la API

Base: `http://localhost/proyecto_Gym/api`

| Recurso | Método | URL | Acción |
|---|---|---|---|
| Rutinas | GET | `/rutinas` | Listar (con sus ejercicios) |
| | GET | `/rutinas/{id}` | Ver una |
| | POST | `/rutinas` | Crear |
| | PUT | `/rutinas/{id}` | Actualizar |
| | DELETE | `/rutinas/{id}` | Eliminar |
| Coaches | GET / POST | `/coaches` | Listar / Crear (con archivo `certificado` opcional) |
| | GET / PUT / DELETE | `/coaches/{id}` | Ver / Actualizar (JSON) / Eliminar |
| | POST | `/coaches/{id}/actualizar` | Actualizar con certificado nuevo (multipart) |
| Inscripciones | POST | `/inscripcion` | Registrar inscripción |
| Chat | POST | `/chat` | Asistente (mensaje informativo) |

Ejemplo de cuerpo JSON para crear una rutina:

```json
{
  "nombre": "Espalda y bíceps",
  "grupoMuscular": "Espalda",
  "nivel": "Intermedio",
  "notas": "Descansar 60 s",
  "ejercicios": [
    { "nombre": "Dominadas", "series": 4, "repeticiones": "8-10" }
  ]
}
```

## Certificado del coach (archivo adjunto)

El formulario de coaches permite adjuntar una **foto (JPG, PNG, WEBP) o un PDF** del certificado, de forma opcional.

- Se envía como `multipart/form-data` en el campo `certificado` (máximo **5 MB**).
- El servidor comprueba el **contenido real** del archivo (no solo la extensión) y lo guarda en
  `uploads/certificados/` con un nombre aleatorio. En la base de datos solo se guarda el nombre.
- En la lista de solicitudes aparece el enlace **Ver archivo adjunto**.
- Al editar, si se sube otro archivo reemplaza al anterior; al eliminar el coach, se borra su archivo.
- PHP no recibe archivos en peticiones PUT, por eso editar con archivo usa `POST /coaches/{id}/actualizar`.
- La carpeta `uploads/certificados/` tiene su propio `.htaccess` que impide ejecutar código allí.

## Cómo funciona el flujo

`Navegador (fetch)` → `.htaccess` → `index.php` → `router.php` → `controls/xxxController.php`
→ `models/Xxx.php` (hereda de `Entity`) → `DB::getInstance()` (Singleton, PDO) → MySQL.

- Todas las consultas usan **sentencias preparadas** (sin concatenar datos del usuario en el SQL).
- Los datos se **validan en el servidor** dentro de cada modelo (`cargarDesdeRequest`).
- Guardar una rutina y sus ejercicios se hace en una **transacción**.

## Solución de problemas

- **"No se pudo conectar con la base de datos"**: MySQL no está iniciado o no importaste `gym_plus.sql`.
- **Las URLs `/api/rutinas` dan 404**: verifica que `mod_rewrite` esté activo y que en
  `httpd.conf` el directorio `htdocs` tenga `AllowOverride All` (es el valor por defecto de XAMPP).
  Como alternativa temporal se puede probar `http://localhost/proyecto_Gym/api/index.php?request=rutinas`.
- **Error al listar coaches / "Unknown column 'certificado'"**: falta importar `database/actualizar_certificado.sql`.
- **No sube el archivo**: revisa que la carpeta `uploads/certificados/` exista y que la extensión `fileinfo` de PHP esté activa (viene activa en XAMPP).
- **Errores 500**: pon `public static bool $debug = true;` en `api/config.php` para ver el detalle.
- Abre siempre el sitio desde `http://localhost/...`, no con doble clic sobre `index.html` (`file://`).

## Notas

- La carpeta `_respaldo_original/` contiene la versión anterior (servidor Node.js y PHP sin router).
  Ya no se usa; se puede eliminar.
- El proyecto no incluye inicio de sesión: cualquier visitante puede ver, editar y eliminar rutinas y
  solicitudes de coaches, igual que el proyecto de ejemplo. Las inscripciones solo se pueden enviar,
  no consultar, para no exponer datos personales.
