<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$auth = new Auth();
$functions = new Functions();

if (!$auth->isLoggedIn()) {
    header('HTTP/1.0 403 Forbidden');
    exit('Acceso denegado');
}

try {
    $cartilla_id = $_GET['id'] ?? 0;
    $usuario_id = $_SESSION['user_id'];
    
    if (empty($cartilla_id)) {
        throw new Exception("ID de cartilla no válido");
    }
    
    $ruta_archivo = $functions->descargarArchivo($cartilla_id, $usuario_id);
    $cartilla = $functions->getCartillaPorId($cartilla_id);
    
    if (!$cartilla) {
        throw new Exception("Cartilla no encontrada");
    }
    
    $nombre_archivo = preg_replace('/[^a-zA-Z0-9._-]/', '_', $cartilla['titulo']) . '.zip';
    
    // Headers para forzar descarga
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $nombre_archivo . '"');
    header('Content-Length: ' . filesize($ruta_archivo));
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Expires: 0');
    
    // Limpiar buffer de salida
    ob_clean();
    flush();
    
    readfile($ruta_archivo);
    
    // Log de descarga exitosa
    error_log("Descarga exitosa - Usuario: {$_SESSION['usuario']}, Cartilla: {$cartilla['titulo']}, IP: " . $_SERVER['REMOTE_ADDR']);
    
    exit;
    
} catch (Exception $e) {
    error_log("Error en descarga - Usuario: {$_SESSION['usuario']}, Error: " . $e->getMessage() . ", IP: " . $_SERVER['REMOTE_ADDR']);
    header('Location: dashboard.php?section=cartillas&error=' . urlencode($e->getMessage()));
    exit;
}
?>