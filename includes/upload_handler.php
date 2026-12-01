<?php
/**
 * EcoGTO - Manejador Seguro de Subida de Archivos
 * Versión compatible sin extensión fileinfo
 * Usa getimagesize() para validación (siempre disponible en PHP)
 */

require_once __DIR__ . '/../config/config.php';

/**
 * Subir imagen de residuo con validaciones de seguridad
 * @param array $file Array $_FILES['foto'] o elemento individual de fotos múltiples
 * @return array ['success' => bool, 'message' => string, 'filename' => string|null, 'path' => string|null]
 */
function subirImagenResiduo($file) {
    // Validar que se haya enviado un archivo
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return [
            'success' => false,
            'message' => 'No se ha seleccionado ninguna imagen.',
            'filename' => null,
            'path' => null
        ];
    }
    
    // Verificar errores de subida
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errores = [
            UPLOAD_ERR_INI_SIZE => 'El archivo excede el tamaño máximo del servidor.',
            UPLOAD_ERR_FORM_SIZE => 'El archivo excede el tamaño máximo del formulario.',
            UPLOAD_ERR_PARTIAL => 'El archivo fue subido parcialmente.',
            UPLOAD_ERR_NO_TMP_DIR => 'No se encontró el directorio temporal.',
            UPLOAD_ERR_CANT_WRITE => 'No se pudo escribir el archivo en disco.',
            UPLOAD_ERR_EXTENSION => 'Una extensión de PHP detuvo la subida.'
        ];
        
        return [
            'success' => false,
            'message' => $errores[$file['error']] ?? 'Error desconocido al subir el archivo.',
            'filename' => null,
            'path' => null
        ];
    }
    
    // Validar tamaño (5 MB máximo)
    if ($file['size'] > UPLOAD_MAX_SIZE) {
        return [
            'success' => false,
            'message' => 'El archivo excede el tamaño máximo permitido (5 MB).',
            'filename' => null,
            'path' => null
        ];
    }
    
    // Validar que sea una imagen real usando getimagesize (NO requiere fileinfo)
    $imagenVerificada = @getimagesize($file['tmp_name']);
    if ($imagenVerificada === false) {
        return [
            'success' => false,
            'message' => 'El archivo no es una imagen válida.',
            'filename' => null,
            'path' => null
        ];
    }
    
    // Obtener el tipo MIME desde getimagesize
    $mimeType = $imagenVerificada['mime'];
    
    if (!in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp'])) {
        return [
            'success' => false,
            'message' => 'Tipo de archivo no permitido. Solo se aceptan imágenes JPG, PNG o WebP.',
            'filename' => null,
            'path' => null
        ];
    }
    
    // Obtener extensión basada en el MIME real (no en el nombre del archivo)
    $extensionMap = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];
    $extension = $extensionMap[$mimeType] ?? 'jpg';
    
    // Crear nombre único y seguro: residuo_timestamp_random.ext
    $nombreUnico = 'residuo_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
    
    // Ruta completa del archivo
    $rutaDestino = UPLOAD_DIR . $nombreUnico;
    
    // Verificar que el directorio exista y tenga permisos de escritura
    if (!is_dir(UPLOAD_DIR)) {
        if (!mkdir(UPLOAD_DIR, 0755, true)) {
            return [
                'success' => false,
                'message' => 'No se pudo crear el directorio de uploads.',
                'filename' => null,
                'path' => null
            ];
        }
    }
    
    if (!is_writable(UPLOAD_DIR)) {
        return [
            'success' => false,
            'message' => 'Error de permisos en el directorio de uploads.',
            'filename' => null,
            'path' => null
        ];
    }
    
    // Mover el archivo subido al destino final
    if (move_uploaded_file($file['tmp_name'], $rutaDestino)) {
        // Establecer permisos seguros (lectura para todos, escritura solo para owner)
        chmod($rutaDestino, 0644);
        
        return [
            'success' => true,
            'message' => 'Imagen subida exitosamente.',
            'filename' => $nombreUnico,
            'path' => $rutaDestino
        ];
    } else {
        return [
            'success' => false,
            'message' => 'Error al mover el archivo subido.',
            'filename' => null,
            'path' => null
        ];
    }
}

/**
 * Eliminar imagen de residuo
 * @param string $filename Nombre del archivo
 * @return bool
 */
function eliminarImagenResiduo($filename) {
    // Prevenir path traversal (ataque de seguridad)
    if (strpos($filename, '..') !== false || 
        strpos($filename, '/') !== false || 
        strpos($filename, '\\') !== false) {
        return false;
    }
    
    $ruta = UPLOAD_DIR . $filename;
    
    if (file_exists($ruta) && is_file($ruta)) {
        return unlink($ruta);
    }
    
    return false;
}

/**
 * Obtener URL pública de una imagen
 * @param string $filename
 * @return string
 */
function obtenerUrlImagen($filename) {
    if (empty($filename)) {
        return BASE_URL . 'assets/images/no-image.png';
    }
    
    return BASE_URL . 'uploads/residuos/' . $filename;
}
?>