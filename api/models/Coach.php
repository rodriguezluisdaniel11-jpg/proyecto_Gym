<?php
defined('APP_ACTIVE') or die('Access denied!');
require_once __DIR__ . '/Entity.php';

/* Solicitud de un coach para formar parte de GYM+. */
class Coach extends Entity {
    const ESPECIALIDADES = ['Musculación', 'Entrenamiento funcional', 'Entrenamiento personal', 'Preparación física', 'Nutrición deportiva', 'Otra'];
    const EXPERIENCIAS   = ['Sin experiencia profesional', 'Menos de 1 año', '1 a 3 años', '4 a 6 años', 'Más de 6 años'];

    // Certificado: tipos aceptados (tipo real del archivo => extensión) y tamaño máximo
    const CERT_TIPOS = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];
    const CERT_MAX_BYTES = 5242880;   // 5 MB
    const CERT_RUTA_WEB = 'uploads/certificados/';

    public string $nombre = '';
    public string $correo = '';
    public string $telefono = '';
    public string $especialidad = '';
    public string $experiencia = '';
    public string $descripcion = '';
    public string $certificado = '';        // nombre del archivo guardado (vacío = sin certificado)
    public string $fecha_solicitud = '';

    public function getTableName(): string {
        return 'coaches';
    }

    public function getColumns(): array {
        return ['nombre', 'correo', 'telefono', 'especialidad', 'experiencia', 'descripcion', 'certificado'];
    }

    public function cargarDesdeRequest(array $datos): void {
        $nombre       = limpiar($datos['nombre'] ?? '');
        $correo       = limpiar($datos['correo'] ?? '');
        $telefono     = limpiar($datos['telefono'] ?? '');
        $especialidad = limpiar($datos['especialidad'] ?? '');
        $experiencia  = limpiar($datos['experiencia'] ?? '');
        $descripcion  = limpiar($datos['descripcion'] ?? '');
        $digitos = solo_digitos($telefono);

        if (mb_strlen($nombre) < 3
            || !filter_var($correo, FILTER_VALIDATE_EMAIL)
            || strlen($digitos) < 10 || strlen($digitos) > 15
            || !in_array($especialidad, self::ESPECIALIDADES, true)
            || !in_array($experiencia, self::EXPERIENCIAS, true)) {
            throw new ValidationException('Revisa los datos del formulario.');
        }

        $this->nombre       = mb_substr($nombre, 0, 80);
        $this->correo       = mb_substr($correo, 0, 100);
        $this->telefono     = mb_substr($telefono, 0, 20);
        $this->especialidad = $especialidad;
        $this->experiencia  = $experiencia;
        $this->descripcion  = mb_substr($descripcion, 0, 400);
    }

    public function toArray(): array {
        return [
            'id'           => $this->id,
            'nombre'       => $this->nombre,
            'correo'       => $this->correo,
            'telefono'     => $this->telefono,
            'especialidad' => $this->especialidad,
            'experiencia'  => $this->experiencia,
            'descripcion'  => $this->descripcion,
            'certificado'  => $this->certificado !== '' ? self::CERT_RUTA_WEB . $this->certificado : '',
            'fecha'        => $this->fecha_solicitud,
        ];
    }

    /* ---------- Certificado (foto o PDF) ---------- */

    public static function carpetaCertificados(): string {
        return dirname(__DIR__, 2) . '/uploads/certificados/';
    }

    // Valida el archivo subido. Devuelve la extensión, o null si no se envió ningún archivo.
    private static function validarCertificado($archivo): ?string {
        if (!is_array($archivo) || ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($archivo['error'] === UPLOAD_ERR_INI_SIZE || $archivo['error'] === UPLOAD_ERR_FORM_SIZE) {
            throw new ValidationException('El certificado supera el tamaño máximo permitido (5 MB).');
        }
        if ($archivo['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($archivo['tmp_name'])) {
            throw new ValidationException('No se pudo subir el certificado. Inténtalo de nuevo.');
        }
        if ($archivo['size'] > self::CERT_MAX_BYTES) {
            throw new ValidationException('El certificado supera el tamaño máximo permitido (5 MB).');
        }
        // Se comprueba el contenido real del archivo, no solo su extensión
        $tipo = (new finfo(FILEINFO_MIME_TYPE))->file($archivo['tmp_name']);
        if (!isset(self::CERT_TIPOS[$tipo])) {
            throw new ValidationException('El certificado debe ser una imagen (JPG, PNG o WEBP) o un PDF.');
        }
        return self::CERT_TIPOS[$tipo];
    }

    // Valida y guarda el archivo en uploads/certificados/ con un nombre aleatorio.
    // Devuelve el nombre nuevo, o null si no se envió archivo (se conserva el anterior).
    public function recibirCertificado($archivo): ?string {
        $extension = self::validarCertificado($archivo);
        if ($extension === null) {
            return null;
        }
        $carpeta = self::carpetaCertificados();
        if (!is_dir($carpeta) && !mkdir($carpeta, 0775, true)) {
            throw new RuntimeException('No se pudo crear la carpeta de certificados.');
        }
        $nombre = bin2hex(random_bytes(16)) . '.' . $extension;
        if (!move_uploaded_file($archivo['tmp_name'], $carpeta . $nombre)) {
            throw new RuntimeException('No se pudo guardar el certificado en el servidor.');
        }
        $this->certificado = $nombre;
        return $nombre;
    }

    // Borra un archivo de certificado (solo nombres generados por esta aplicación)
    public static function borrarArchivo(?string $nombre): void {
        if ($nombre && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp|pdf)$/', $nombre)) {
            $ruta = self::carpetaCertificados() . $nombre;
            if (is_file($ruta)) {
                unlink($ruta);
            }
        }
    }
}
