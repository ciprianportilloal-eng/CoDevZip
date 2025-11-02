<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$auth = new Auth();
$functions = new Functions();

if (!$auth->isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$user = $auth->getUser();
$esMaster = $auth->isMaster();

// Inicializar PIN si no existe
if ($esMaster) {
    $functions->initializeUserPIN();
}

// Procesar cambio de tema
if (isset($_POST['cambiar_tema'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $_SESSION['error'] = 'Token de seguridad inválido';
    } else {
        $tema = $_POST['tema'] ?? 'oscuro';
        if (in_array($tema, ['oscuro', 'claro', 'azul'])) {
            $auth->cambiarTema($tema);
            $_SESSION['tema'] = $tema;
        }
    }
    header('Location: dashboard.php');
    exit;
}

// Obtener estadísticas
if ($esMaster) {
    $stats = $functions->getEstadisticasMaster();
} else {
    $stats = $functions->getEstadisticasUsuario();
}

$tema_actual = $_SESSION['tema'] ?? 'oscuro';

// Procesar acciones de gestión
$accion = $_GET['accion'] ?? '';
$id = $_GET['id'] ?? '';
$section = $_GET['section'] ?? 'inicio';

if ($esMaster) {
    switch ($accion) {
        case 'eliminar_usuario':
            if ($id) {
                try {
                    $functions->eliminarUsuario($id);
                    $_SESSION['mensaje'] = 'Usuario eliminado exitosamente';
                } catch (Exception $e) {
                    $_SESSION['error'] = $e->getMessage();
                }
                header('Location: dashboard.php?section=gestion-usuarios');
                exit;
            }
            break;
        case 'eliminar_cartilla':
            if ($id) {
                try {
                    $functions->eliminarCartilla($id);
                    $_SESSION['mensaje'] = 'Cartilla eliminada exitosamente';
                } catch (Exception $e) {
                    $_SESSION['error'] = $e->getMessage();
                }
                header('Location: dashboard.php?section=gestion-cartillas');
                exit;
            }
            break;
        case 'eliminar_pagina':
            if ($id) {
                try {
                    $functions->eliminarPaginaRelevante($id);
                    $_SESSION['mensaje'] = 'Página eliminada exitosamente';
                } catch (Exception $e) {
                    $_SESSION['error'] = $e->getMessage();
                }
                header('Location: dashboard.php?section=paginas-relevantes');
                exit;
            }
            break;
    }
}

// Procesar formularios
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $_SESSION['error'] = 'Token de seguridad inválido';
        header('Location: dashboard.php?section=' . $section);
        exit;
    }

    if ($esMaster) {
        // Crear usuario
        if (isset($_POST['crear_usuario'])) {
            $datos = [
                'usuario' => sanitize_input($_POST['usuario']),
                'contraseña' => $_POST['contraseña'],
                'correo' => sanitize_input($_POST['correo']),
                'telefono' => sanitize_input($_POST['telefono']),
                'descripcion' => sanitize_input($_POST['descripcion']),
                'rol' => sanitize_input($_POST['rol'])
            ];
            try {
                if ($functions->crearUsuario($datos)) {
                    $_SESSION['mensaje'] = 'Usuario creado exitosamente';
                }
            } catch (Exception $e) {
                $_SESSION['error'] = $e->getMessage();
            }
            header('Location: dashboard.php?section=gestion-usuarios');
            exit;
        }
        
        // Actualizar usuario
        if (isset($_POST['actualizar_usuario'])) {
            $datos = [
                'usuario' => sanitize_input($_POST['usuario']),
                'contraseña' => $_POST['contraseña'],
                'correo' => sanitize_input($_POST['correo']),
                'telefono' => sanitize_input($_POST['telefono']),
                'descripcion' => sanitize_input($_POST['descripcion']),
                'habilitado' => isset($_POST['habilitado']) ? 1 : 0,
                'rol' => sanitize_input($_POST['rol'])
            ];
            try {
                if ($functions->actualizarUsuario($_POST['id'], $datos)) {
                    $_SESSION['mensaje'] = 'Usuario actualizado exitosamente';
                }
            } catch (Exception $e) {
                $_SESSION['error'] = $e->getMessage();
            }
            header('Location: dashboard.php?section=gestion-usuarios');
            exit;
        }
        
        // Crear cartilla
        if (isset($_POST['crear_cartilla'])) {
            $datos = [
                'titulo' => sanitize_input($_POST['titulo']),
                'descripcion' => sanitize_input($_POST['descripcion']),
                'video_url' => sanitize_input($_POST['video_url']),
                'tipo' => sanitize_input($_POST['tipo']),
                'numero_whatsapp' => sanitize_input($_POST['numero_whatsapp'])
            ];
            $archivo = $_FILES['archivo_zip'] ?? null;
            try {
                if ($functions->crearCartilla($datos, $archivo)) {
                    $_SESSION['mensaje'] = 'Cartilla creada exitosamente';
                }
            } catch (Exception $e) {
                $_SESSION['error'] = $e->getMessage();
            }
            header('Location: dashboard.php?section=gestion-cartillas');
            exit;
        }
        
        // Actualizar cartilla
        if (isset($_POST['actualizar_cartilla'])) {
            $datos = [
                'titulo' => sanitize_input($_POST['titulo']),
                'descripcion' => sanitize_input($_POST['descripcion']),
                'video_url' => sanitize_input($_POST['video_url']),
                'tipo' => sanitize_input($_POST['tipo']),
                'numero_whatsapp' => sanitize_input($_POST['numero_whatsapp']),
                'habilitado' => isset($_POST['habilitado']) ? 1 : 0
            ];
            $archivo = $_FILES['archivo_zip'] ?? null;
            try {
                if ($functions->actualizarCartilla($_POST['id'], $datos, $archivo)) {
                    $_SESSION['mensaje'] = 'Cartilla actualizada exitosamente';
                }
            } catch (Exception $e) {
                $_SESSION['error'] = $e->getMessage();
            }
            header('Location: dashboard.php?section=gestion-cartillas');
            exit;
        }
        
        // Crear página relevante
        if (isset($_POST['crear_pagina'])) {
            $datos = [
                'titulo' => sanitize_input($_POST['titulo']),
                'descripcion' => sanitize_input($_POST['descripcion']),
                'video_url' => sanitize_input($_POST['video_url']),
                'boton_sistema' => sanitize_input($_POST['boton_sistema'])
            ];
            try {
                if ($functions->crearPaginaRelevante($datos)) {
                    $_SESSION['mensaje'] = 'Página relevante creada exitosamente';
                }
            } catch (Exception $e) {
                $_SESSION['error'] = $e->getMessage();
            }
            header('Location: dashboard.php?section=paginas-relevantes');
            exit;
        }
        
        // Actualizar página relevante
        if (isset($_POST['actualizar_pagina'])) {
            $datos = [
                'titulo' => sanitize_input($_POST['titulo']),
                'descripcion' => sanitize_input($_POST['descripcion']),
                'video_url' => sanitize_input($_POST['video_url']),
                'boton_sistema' => sanitize_input($_POST['boton_sistema'])
            ];
            try {
                if ($functions->actualizarPaginaRelevante($_POST['id'], $datos)) {
                    $_SESSION['mensaje'] = 'Página relevante actualizada exitosamente';
                }
            } catch (Exception $e) {
                $_SESSION['error'] = $e->getMessage();
            }
            header('Location: dashboard.php?section=paginas-relevantes');
            exit;
        }
        
        // Habilitar descarga - CORREGIDO
        if (isset($_POST['habilitar_descarga'])) {
            $duracion = ($_POST['duracion_minutos'] === 'custom') ? intval($_POST['duracion_custom']) : intval($_POST['duracion_minutos']);
            $id_usuario = intval($_POST['id_usuario']);
            $id_cartilla = intval($_POST['id_cartilla']);
            
            try {
                if ($functions->habilitarDescarga($id_usuario, $id_cartilla, $duracion)) {
                    $_SESSION['mensaje'] = 'Permiso de descarga habilitado exitosamente';
                } else {
                    $_SESSION['error'] = 'Error al habilitar el permiso de descarga';
                }
            } catch (Exception $e) {
                $_SESSION['error'] = $e->getMessage();
            }
            header('Location: dashboard.php?section=gestion-usuarios');
            exit;
        }
    }
}

// Obtener datos según la sección
$usuarios = $esMaster ? $functions->getUsuarios() : [];
$cartillas = $functions->getCartillas();
$todas_cartillas = $esMaster ? $functions->getTodasCartillas() : [];
$paginas_relevantes = $functions->getPaginasRelevantes();
$cartillas_con_permisos = $esMaster ? $functions->getCartillasConPermisos() : [];

// Mostrar mensajes
$mensaje = $_SESSION['mensaje'] ?? '';
$error_msg = $_SESSION['error'] ?? '';
unset($_SESSION['mensaje']);
unset($_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="es" class="<?php echo $tema_actual; ?>-theme">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - ₊‧.°.⋆CoDevZip⋆.°.‧₊</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <!-- Botón hamburguesa -->
    <button class="menu-toggle" id="menu-toggle">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Menú lateral -->
    <nav class="sidebar" id="sidebar">
        <ul>
            <li>
                <a href="dashboard.php?section=inicio">
                    <i class="fas fa-home"></i>
                    <span>Inicio</span>
                </a>
            </li>
            <li>
                <a href="dashboard.php?section=paginas-relevantes">
                    <i class="fas fa-file-alt"></i>
                    <span>Páginas Relevantes</span>
                </a>
            </li>
            <li>
                <a href="dashboard.php?section=cartillas">
                    <i class="fas fa-book"></i>
                    <span>Cartillas</span>
                </a>
            </li>
            <?php if ($esMaster): ?>
            <li>
                <a href="dashboard.php?section=gestion-usuarios">
                    <i class="fas fa-users"></i>
                    <span>Gestión de Usuarios</span>
                </a>
            </li>
            <li>
                <a href="dashboard.php?section=gestion-cartillas">
                    <i class="fas fa-cog"></i>
                    <span>Gestión de Cartillas</span>
                </a>
            </li>
            <?php endif; ?>
            <li>
                <a href="logout.php">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Salir</span>
                </a>
            </li>
        </ul>
        
        <!-- Botón de cambio de tema MEJORADO -->
        <div class="theme-switcher">
            <button type="button" class="theme-btn" id="theme-btn" onclick="cambiarTema()">
                <i class="fas fa-<?php 
                    if ($tema_actual === 'claro') echo 'sun';
                    elseif ($tema_actual === 'azul') echo 'tint';
                    else echo 'moon';
                ?>"></i>
                <span>
                    <?php 
                        if ($tema_actual === 'claro') echo 'Modo Claro';
                        elseif ($tema_actual === 'azul') echo 'Tema Azul';
                        else echo 'Modo Oscuro';
                    ?>
                </span>
            </button>
        </div>
    </nav>

    <!-- Contenido principal -->
    <main class="content" id="main-content">
        <!-- Header con logo -->
        <header class="header">
            <div class="logo">₊‧.°.⋆CoDevZip⋆.°.‧₊</div>
        </header>

        <!-- Mensajes -->
        <?php if ($mensaje): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($mensaje); ?>
        </div>
        <?php endif; ?>
        
        <?php if ($error_msg): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error_msg); ?>
        </div>
        <?php endif; ?>
        
        <!-- Sección de bienvenida -->
        <div class="welcome-message card">
            <h1 id="welcome-text">Bienvenido, <?php echo htmlspecialchars($user['usuario']); ?></h1>
            <p id="user-info">ID: <?php echo htmlspecialchars($user['id']); ?> | Rol: <?php echo htmlspecialchars($user['rol']); ?></p>
        </div>
        
        <!-- Sección de estadísticas MEJORADA con acordeón OCULTO POR DEFECTO -->
        <div id="stats-section" class="card">
            <div class="section-header">
                <h2><i class="fas fa-chart-bar"></i> Estadísticas del Sistema</h2>
                <button class="btn btn-sm btn-primary" onclick="toggleStats()" id="stats-toggle">
                    <span id="stats-icon">V</span> Mostrar Estadísticas
                </button>
            </div>
            
            <div class="stats-grid" id="stats-content" style="display: none;">
                <?php if ($esMaster): ?>
                <div class="stat-card">
                    <h3>Total de Usuarios</h3>
                    <p id="total-users"><?php echo $stats['total_usuarios']; ?></p>
                </div>
                <?php endif; ?>
                <div class="stat-card">
                    <h3>Cartillas Totales</h3>
                    <p id="total-cartillas"><?php echo $stats['total_cartillas']; ?></p>
                </div>
                <div class="stat-card">
                    <h3>Cartillas Gratis</h3>
                    <p id="cartillas-gratis"><?php echo $stats['cartillas_gratis']; ?></p>
                </div>
                <div class="stat-card">
                    <h3>Cartillas de Paga</h3>
                    <p id="cartillas-paga"><?php echo $stats['cartillas_paga']; ?></p>
                </div>
                <div class="stat-card">
                    <h3>Cartillas Extras</h3>
                    <p id="cartillas-extras"><?php echo $stats['cartillas_extras']; ?></p>
                </div>
                <div class="stat-card">
                    <h3>Páginas Relevantes</h3>
                    <p id="total-paginas"><?php echo $stats['total_paginas']; ?></p>
                </div>
            </div>
        </div>
        
        <!-- Contenido dinámico -->
        <div id="dynamic-content">
            <?php
            switch ($section) {
                case 'inicio':
                    include 'sections/inicio.php';
                    break;
                case 'paginas-relevantes':
                    include 'sections/paginas_relevantes.php';
                    break;
                case 'cartillas':
                    include 'sections/cartillas.php';
                    break;
                case 'gestion-usuarios':
                    if ($esMaster) include 'sections/gestion_usuarios.php';
                    else include 'sections/inicio.php';
                    break;
                case 'gestion-cartillas':
                    if ($esMaster) include 'sections/gestion_cartillas.php';
                    else include 'sections/inicio.php';
                    break;
                default:
                    include 'sections/inicio.php';
            }
            ?>
        </div>
    </main>

    <!-- Modales -->
    <?php if ($esMaster): ?>
    <!-- Modal Crear Usuario -->
    <div id="modal-usuario" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2><i class="fas fa-user-plus"></i> Crear Nuevo Usuario</h2>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
                <div class="form-group">
                    <label>Usuario:</label>
                    <input type="text" name="usuario" required class="form-control" placeholder="Ingrese nombre de usuario">
                </div>
                <div class="form-group">
                    <label>Contraseña:</label>
                    <input type="password" name="contraseña" required class="form-control" placeholder="Ingrese contraseña">
                </div>
                <div class="form-group">
                    <label>Correo:</label>
                    <input type="email" name="correo" class="form-control" placeholder="usuario@ejemplo.com">
                </div>
                <div class="form-group">
                    <label>Teléfono:</label>
                    <input type="text" name="telefono" class="form-control" placeholder="+1234567890">
                </div>
                <div class="form-group">
                    <label>Descripción:</label>
                    <textarea name="descripcion" class="form-control" rows="3" placeholder="Descripción del usuario"></textarea>
                </div>
                <div class="form-group">
                    <label>Rol:</label>
                    <select name="rol" class="form-control" required>
                        <option value="user">Usuario Normal</option>
                        <option value="master">Usuario Master</option>
                    </select>
                </div>
                <button type="submit" name="crear_usuario" class="btn btn-primary">
                    <i class="fas fa-save"></i> Crear Usuario
                </button>
            </form>
        </div>
    </div>

    <!-- Modal Editar Usuario -->
    <div id="modal-editar-usuario" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2><i class="fas fa-user-edit"></i> Editar Usuario</h2>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
                <input type="hidden" name="id" id="edit-usuario-id">
                <div class="form-group">
                    <label>Usuario:</label>
                    <input type="text" name="usuario" id="edit-usuario" required class="form-control">
                </div>
                <div class="form-group">
                    <label>Contraseña (dejar en blanco para no cambiar):</label>
                    <input type="password" name="contraseña" class="form-control" placeholder="Nueva contraseña">
                </div>
                <div class="form-group">
                    <label>Correo:</label>
                    <input type="email" name="correo" id="edit-correo" class="form-control">
                </div>
                <div class="form-group">
                    <label>Teléfono:</label>
                    <input type="text" name="telefono" id="edit-telefono" class="form-control">
                </div>
                <div class="form-group">
                    <label>Descripción:</label>
                    <textarea name="descripcion" id="edit-descripcion" class="form-control" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <label>Rol:</label>
                    <select name="rol" id="edit-rol" class="form-control" required>
                        <option value="user">Usuario Normal</option>
                        <option value="master">Usuario Master</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="habilitado" id="edit-habilitado" value="1"> Usuario habilitado
                    </label>
                </div>
                <button type="submit" name="actualizar_usuario" class="btn btn-primary">
                    <i class="fas fa-sync-alt"></i> Actualizar Usuario
                </button>
            </form>
        </div>
    </div>

    <!-- Modal Permisos MEJORADO -->
    <div id="modal-permisos" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2><i class="fas fa-key"></i> Gestión de Permisos - <span id="nombre-usuario-permisos"></span></h2>
            
            <!-- Permisos Activos -->
            <div class="card" style="margin-bottom: 20px;">
                <div class="section-header">
                    <h3><i class="fas fa-clock"></i> Permisos Activos</h3>
                    <button class="btn btn-sm btn-success" onclick="recargarPermisos()">
                        <i class="fas fa-sync-alt"></i> Actualizar
                    </button>
                </div>
                <div id="permisos-activos">
                    <p class="no-data">Cargando permisos activos...</p>
                </div>
            </div>
            
            <!-- Otorgar Nuevo Permiso -->
            <div class="card">
                <h3><i class="fas fa-plus-circle"></i> Otorgar Nuevo Permiso</h3>
                <form id="form-nuevo-permiso">
                    <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
                    <input type="hidden" name="accion" value="otorgar_permiso">
                    <input type="hidden" name="usuario_id" id="permiso-usuario-id">
                    
                    <div class="form-group">
                        <label>Cartilla:</label>
                        <select name="cartilla_id" class="form-control" required id="select-cartillas">
                            <option value="">Seleccionar cartilla</option>
                            <?php foreach ($cartillas_con_permisos as $cartilla): ?>
                                <option value="<?php echo $cartilla['id']; ?>" data-tipo="<?php echo $cartilla['tipo']; ?>">
                                    <?php echo htmlspecialchars($cartilla['titulo']); ?> (<?php echo $cartilla['tipo']; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Duración:</label>
                        <select name="duracion" class="form-control" required id="select-duracion">
                            <option value="60">1 Hora</option>
                            <option value="180">3 Horas</option>
                            <option value="360">6 Horas</option>
                            <option value="720">12 Horas</option>
                            <option value="1440">1 Día (24 Horas)</option>
                            <option value="4320">3 Días</option>
                            <option value="10080">1 Semana</option>
                            <option value="20160">2 Semanas</option>
                            <option value="43200">1 Mes (30 Días)</option>
                            <option value="129600">3 Meses</option>
                            <option value="259200">6 Meses</option>
                            <option value="525600">1 Año</option>
                            <option value="custom">Personalizado</option>
                        </select>
                    </div>
                    
                    <div class="form-group" id="custom-duracion-container" style="display: none;">
                        <label>Minutos Personalizados:</label>
                        <input type="number" name="duracion_custom" class="form-control" min="1" max="525600" 
                               placeholder="Ingrese minutos (1-525600)" id="input-duracion-custom">
                    </div>
                    
                    <div id="info-duracion" style="background: var(--secondary-bg); padding: 10px; border-radius: 5px; margin-bottom: 15px; display: none;">
                        <small><i class="fas fa-info-circle"></i> <span id="texto-duracion"></span></small>
                    </div>
                    
                    <div id="mensaje-permiso" style="display: none; margin-bottom: 15px;"></div>
                    
                    <button type="submit" class="btn btn-primary" id="btn-otorgar-permiso">
                        <i class="fas fa-unlock"></i> Otorgar Permiso
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Crear Cartilla -->
    <div id="modal-cartilla" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2><i class="fas fa-plus"></i> Crear Nueva Cartilla</h2>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
                <div class="form-group">
                    <label>Título:</label>
                    <input type="text" name="titulo" required class="form-control" placeholder="Ingrese el título de la cartilla">
                </div>
                <div class="form-group">
                    <label>Descripción:</label>
                    <textarea name="descripcion" class="form-control" rows="4" required placeholder="Describa el contenido de la cartilla"></textarea>
                </div>
                <div class="form-group">
                    <label>URL de Video (YouTube):</label>
                    <input type="url" name="video_url" class="form-control" placeholder="https://www.youtube.com/watch?v=... o https://youtu.be/...">
                    <small style="color: var(--accent-color); margin-top: 5px; display: block;">
                        <i class="fas fa-info-circle"></i> Pegue la URL completa del video de YouTube
                    </small>
                </div>
                <div class="form-group">
                    <label>Tipo:</label>
                    <select name="tipo" class="form-control" required>
                        <option value="gratis">Gratis</option>
                        <option value="paga">De Paga</option>
                        <option value="extras">Extras</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Número WhatsApp (para cartillas de paga):</label>
                    <input type="text" name="numero_whatsapp" class="form-control" placeholder="+1234567890">
                </div>
                <div class="form-group">
                    <label>Archivo ZIP:</label>
                    <div class="file-input-wrapper">
                        <input type="file" name="archivo_zip" accept=".zip" class="form-control" required>
                        <div class="file-input-label">
                            <i class="fas fa-cloud-upload-alt"></i> Seleccionar archivo ZIP
                        </div>
                    </div>
                    <small style="color: var(--info-color); margin-top: 5px; display: block;">
                        <i class="fas fa-info-circle"></i> Seleccione un archivo ZIP que contenga los materiales (máximo 100MB)
                    </small>
                </div>
                <button type="submit" name="crear_cartilla" class="btn btn-primary">
                    <i class="fas fa-save"></i> Crear Cartilla
                </button>
            </form>
        </div>
    </div>

    <!-- Modal Editar Cartilla -->
    <div id="modal-editar-cartilla" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2><i class="fas fa-edit"></i> Editar Cartilla</h2>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
                <input type="hidden" name="id" id="edit-cartilla-id">
                <div class="form-group">
                    <label>Título:</label>
                    <input type="text" name="titulo" id="edit-cartilla-titulo" required class="form-control">
                </div>
                <div class="form-group">
                    <label>Descripción:</label>
                    <textarea name="descripcion" id="edit-cartilla-descripcion" class="form-control" rows="4" required></textarea>
                </div>
                <div class="form-group">
                    <label>URL de Video (YouTube):</label>
                    <input type="url" name="video_url" id="edit-cartilla-video" class="form-control">
                </div>
                <div class="form-group">
                    <label>Tipo:</label>
                    <select name="tipo" id="edit-cartilla-tipo" class="form-control" required>
                        <option value="gratis">Gratis</option>
                        <option value="paga">De Paga</option>
                        <option value="extras">Extras</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Número WhatsApp:</label>
                    <input type="text" name="numero_whatsapp" id="edit-cartilla-whatsapp" class="form-control">
                </div>
                <div class="form-group">
                    <label>Archivo ZIP:</label>
                    <div class="file-input-wrapper">
                        <input type="file" name="archivo_zip" accept=".zip" class="form-control">
                        <div class="file-input-label">
                            <i class="fas fa-cloud-upload-alt"></i> Seleccionar nuevo archivo ZIP
                        </div>
                    </div>
                    <small id="archivo-actual" style="color: var(--info-color); margin-top: 5px; display: block;"></small>
                    <small style="color: var(--accent-color); margin-top: 5px; display: block;">
                        <i class="fas fa-info-circle"></i> Deje en blanco para mantener el archivo actual
                    </small>
                </div>
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="habilitado" id="edit-cartilla-habilitado" value="1"> Cartilla habilitada
                    </label>
                </div>
                <button type="submit" name="actualizar_cartilla" class="btn btn-primary">
                    <i class="fas fa-sync-alt"></i> Actualizar Cartilla
                </button>
            </form>
        </div>
    </div>

    <!-- Modal Crear Página Relevante -->
    <div id="modal-pagina" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2><i class="fas fa-file-alt"></i> Crear Nueva Página Relevante</h2>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
                <div class="form-group">
                    <label>Título:</label>
                    <input type="text" name="titulo" required class="form-control" placeholder="Título de la página">
                </div>
                <div class="form-group">
                    <label>Descripción:</label>
                    <textarea name="descripcion" class="form-control" rows="4" required placeholder="Descripción del contenido"></textarea>
                </div>
                <div class="form-group">
                    <label>URL de Video (YouTube):</label>
                    <input type="url" name="video_url" class="form-control" placeholder="https://www.youtube.com/embed/...">
                </div>
                <div class="form-group">
                    <label>URL del Sistema:</label>
                    <input type="url" name="boton_sistema" class="form-control" placeholder="https://ejemplo.com" required>
                </div>
                <button type="submit" name="crear_pagina" class="btn btn-primary">
                    <i class="fas fa-save"></i> Crear Página
                </button>
            </form>
        </div>
    </div>

    <!-- Modal Editar Página Relevante -->
    <div id="modal-editar-pagina" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2><i class="fas fa-edit"></i> Editar Página Relevante</h2>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
                <input type="hidden" name="id" id="edit-pagina-id">
                <div class="form-group">
                    <label>Título:</label>
                    <input type="text" name="titulo" id="edit-pagina-titulo" required class="form-control">
                </div>
                <div class="form-group">
                    <label>Descripción:</label>
                    <textarea name="descripcion" id="edit-pagina-descripcion" class="form-control" rows="4" required></textarea>
                </div>
                <div class="form-group">
                    <label>URL de Video (YouTube):</label>
                    <input type="url" name="video_url" id="edit-pagina-video" class="form-control">
                </div>
                <div class="form-group">
                    <label>URL del Sistema:</label>
                    <input type="url" name="boton_sistema" id="edit-pagina-boton" class="form-control" required>
                </div>
                <button type="submit" name="actualizar_pagina" class="btn btn-primary">
                    <i class="fas fa-sync-alt"></i> Actualizar Página
                </button>
            </form>
        </div>
    </div>

    <!-- Modal Cambiar PIN -->
    <div id="modal-cambiar-pin" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2><i class="fas fa-cog"></i> Cambiar PIN de Seguridad</h2>
            <form id="form-cambiar-pin" onsubmit="return cambiarPIN(event)">
                <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
                <div class="form-group">
                    <label>PIN Actual:</label>
                    <input type="password" name="pin_actual" maxlength="6" pattern="[0-9]{6}" required class="form-control" placeholder="PIN actual" style="text-align: center; font-size: 16px; letter-spacing: 6px;">
                </div>
                <div class="form-group">
                    <label>Nuevo PIN (6 dígitos):</label>
                    <input type="password" name="nuevo_pin" id="nuevo-pin" maxlength="6" pattern="[0-9]{6}" required class="form-control" placeholder="Nuevo PIN" style="text-align: center; font-size: 16px; letter-spacing: 6px;">
                </div>
                <div class="form-group">
                    <label>Confirmar Nuevo PIN:</label>
                    <input type="password" name="confirmar_pin" id="confirmar-pin" maxlength="6" pattern="[0-9]{6}" required class="form-control" placeholder="Confirmar PIN" style="text-align: center; font-size: 16px; letter-spacing: 6px;">
                </div>
                <div id="cambiar-pin-error" class="alert alert-error" style="display: none; margin-top: 15px;"></div>
                <div id="cambiar-pin-success" class="alert alert-success" style="display: none; margin-top: 15px;"></div>
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-sync-alt"></i> Cambiar PIN
                </button>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- Modal PIN -->
    <div id="modal-pin" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2><i class="fas fa-lock"></i> Verificación de Seguridad</h2>
            <p>Ingrese el PIN de 6 dígitos para acceder a la gestión de usuarios:</p>
            <form id="form-pin" onsubmit="return verificarPIN(event)">
                <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
                <div class="form-group">
                    <label>PIN de 6 dígitos:</label>
                    <input type="password" name="pin" id="pin-input" maxlength="6" pattern="[0-9]{6}" required class="form-control" placeholder="000000" style="text-align: center; font-size: 18px; letter-spacing: 8px;">
                    <small style="color: var(--info-color); display: block; margin-top: 5px;">
                        <i class="fas fa-info-circle"></i> Solo números, 6 dígitos
                    </small>
                </div>
                <div id="pin-error" class="alert alert-error" style="display: none; margin-top: 15px;"></div>
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-unlock"></i> Verificar PIN
                </button>
            </form>
        </div>
    </div>

    <script src="js/script.js"></script>
    <script>
    // Función para cambiar tema MEJORADA
    function cambiarTema() {
        const temas = ['oscuro', 'claro', 'azul'];
        const temaActual = '<?php echo $tema_actual; ?>';
        const currentIndex = temas.indexOf(temaActual);
        const nextIndex = (currentIndex + 1) % temas.length;
        const nextTema = temas[nextIndex];
        
        // Mostrar loading
        showLoading('Cambiando tema...');
        
        fetch('ajax/guardar_tema.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `tema=${nextTema}&csrf_token=<?php echo csrf_token(); ?>`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Recargar la página para aplicar el nuevo tema
                location.reload();
            } else {
                hideLoading();
                alert('Error al cambiar el tema: ' + data.error);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            hideLoading();
            alert('Error de conexión al cambiar el tema');
        });
    }

    // Función para alternar estadísticas - MEJORADA
    function toggleStats() {
        const statsContent = document.getElementById('stats-content');
        const statsIcon = document.getElementById('stats-icon');
        const statsToggle = document.getElementById('stats-toggle');
        
        if (statsContent.style.display === 'none') {
            statsContent.style.display = 'grid';
            statsIcon.textContent = 'Ʌ';
            statsToggle.innerHTML = '<span id="stats-icon">Ʌ</span> Ocultar Estadísticas';
        } else {
            statsContent.style.display = 'none';
            statsIcon.textContent = 'V';
            statsToggle.innerHTML = '<span id="stats-icon">V</span> Mostrar Estadísticas';
        }
    }

    // Mejorar la función de permisos
    function abrirPermisos(usuarioId, usuarioNombre) {
        document.getElementById('permiso-usuario-id').value = usuarioId;
        document.getElementById('nombre-usuario-permisos').textContent = usuarioNombre;
        
        // Cargar permisos activos
        cargarPermisosActivos(usuarioId);
        
        // Resetear formulario
        document.getElementById('form-nuevo-permiso').reset();
        document.getElementById('custom-duracion-container').style.display = 'none';
        document.getElementById('info-duracion').style.display = 'none';
        document.getElementById('mensaje-permiso').style.display = 'none';
        
        abrirModal('modal-permisos');
    }

    // Cargar permisos activos MEJORADO
    function cargarPermisosActivos(usuarioId) {
        const contenedor = document.getElementById('permisos-activos');
        contenedor.innerHTML = '<div class="no-data"><i class="fas fa-spinner fa-spin"></i> Cargando permisos activos...</div>';
        
        fetch(`ajax/cargar_permisos_detallados.php?usuario_id=${usuarioId}&t=${new Date().getTime()}`)
            .then(response => {
                if (!response.ok) throw new Error('Error en la respuesta del servidor');
                return response.json();
            })
            .then(data => {
                if (data.length === 0) {
                    contenedor.innerHTML = '<p class="no-data">No hay permisos activos</p>';
                    return;
                }
                
                let html = '';
                data.forEach(permiso => {
                    const tiempoRestante = permiso.minutos_restantes > 0 ? 
                        `${Math.floor(permiso.minutos_restantes / 60)}h ${permiso.minutos_restantes % 60}m` : 
                        'Expirado';
                    
                    const badgeColor = permiso.minutos_restantes > 60 ? 'success' : 
                                     permiso.minutos_restantes > 0 ? 'warning' : 'danger';
                    
                    html += `
                    <div class="permiso-activo" style="background: var(--secondary-bg); padding: 15px; border-radius: 8px; margin-bottom: 10px; border-left: 4px solid var(--${badgeColor}-color);">
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap;">
                            <div style="flex: 1;">
                                <strong style="color: var(--accent-color);">${permiso.titulo}</strong>
                                <br><small>Tipo: ${permiso.cartilla_tipo}</small>
                                <br><small>Expira: ${new Date(permiso.fecha_expiracion).toLocaleString('es-ES')}</small>
                            </div>
                            <div style="text-align: right;">
                                <span class="badge badge-${badgeColor}" style="margin-bottom: 5px;">${tiempoRestante}</span>
                                <br>
                                <button class="btn btn-sm btn-danger" onclick="revocarPermiso(${permiso.id})" 
                                        ${permiso.minutos_restantes <= 0 ? 'disabled' : ''}>
                                    <i class="fas fa-ban"></i> Revocar
                                </button>
                            </div>
                        </div>
                    </div>
                    `;
                });
                
                contenedor.innerHTML = html;
            })
            .catch(error => {
                console.error('Error:', error);
                contenedor.innerHTML = '<p class="no-data" style="color: var(--danger-color);">Error al cargar permisos</p>';
            });
    }

    // Revocar permiso
    function revocarPermiso(permisoId) {
        if (!confirm('¿Estás seguro de revocar este permiso?')) return;
        
        showLoading('Revocando permiso...');
        
        const formData = new FormData();
        formData.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);
        formData.append('accion', 'revocar_permiso');
        formData.append('permiso_id', permisoId);
        
        fetch('ajax/permisos_mejorado.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            hideLoading();
            if (data.success) {
                mostrarMensajePermiso(data.message, 'success');
                // Recargar permisos activos
                const usuarioId = document.getElementById('permiso-usuario-id').value;
                cargarPermisosActivos(usuarioId);
            } else {
                mostrarMensajePermiso(data.error, 'error');
            }
        })
        .catch(error => {
            hideLoading();
            console.error('Error:', error);
            mostrarMensajePermiso('Error de conexión', 'error');
        });
    }

    // Otorgar nuevo permiso
    document.addEventListener('DOMContentLoaded', function() {
        const formPermiso = document.getElementById('form-nuevo-permiso');
        const selectDuracion = document.getElementById('select-duracion');
        const customDuracion = document.getElementById('custom-duracion-container');
        const inputCustom = document.getElementById('input-duracion-custom');
        const infoDuracion = document.getElementById('info-duracion');
        
        if (formPermiso) {
            formPermiso.addEventListener('submit', function(e) {
                e.preventDefault();
                
                const formData = new FormData(this);
                let duracion = formData.get('duracion');
                
                // Si es personalizado, usar el valor personalizado
                if (duracion === 'custom') {
                    duracion = inputCustom.value;
                    if (!duracion || duracion < 1 || duracion > 525600) {
                        mostrarMensajePermiso('Por favor ingrese una duración válida entre 1 y 525600 minutos', 'error');
                        return;
                    }
                }
                
                formData.set('duracion', duracion);
                
                showLoading('Otorgando permiso...');
                
                fetch('ajax/permisos_mejorado.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    hideLoading();
                    if (data.success) {
                        mostrarMensajePermiso(data.message, 'success');
                        formPermiso.reset();
                        // Recargar permisos activos
                        const usuarioId = document.getElementById('permiso-usuario-id').value;
                        cargarPermisosActivos(usuarioId);
                    } else {
                        mostrarMensajePermiso(data.error, 'error');
                    }
                })
                .catch(error => {
                    hideLoading();
                    console.error('Error:', error);
                    mostrarMensajePermiso('Error de conexión', 'error');
                });
            });
        }
        
        // Manejar cambio de duración
        if (selectDuracion) {
            selectDuracion.addEventListener('change', function() {
                if (this.value === 'custom') {
                    customDuracion.style.display = 'block';
                    infoDuracion.style.display = 'none';
                } else {
                    customDuracion.style.display = 'none';
                    mostrarInfoDuracion(this.value);
                }
            });
            
            // Mostrar info inicial
            if (selectDuracion.value !== 'custom') {
                mostrarInfoDuracion(selectDuracion.value);
            }
        }
    });

    function mostrarInfoDuracion(minutos) {
        const infoDiv = document.getElementById('info-duracion');
        const textoDiv = document.getElementById('texto-duracion');
        
        const horas = Math.floor(minutos / 60);
        const dias = Math.floor(horas / 24);
        
        let texto = `Duración: ${minutos} minutos`;
        if (horas > 0) texto += ` (${horas} horas)`;
        if (dias > 0) texto += ` (${dias} días)`;
        
        textoDiv.textContent = texto;
        infoDiv.style.display = 'block';
    }

    function mostrarMensajePermiso(mensaje, tipo) {
        const mensajeDiv = document.getElementById('mensaje-permiso');
        mensajeDiv.innerHTML = `<div class="alert alert-${tipo}"><i class="fas fa-${tipo === 'success' ? 'check' : 'exclamation'}-circle"></i> ${mensaje}</div>`;
        mensajeDiv.style.display = 'block';
        
        // Auto-ocultar después de 5 segundos
        setTimeout(() => {
            mensajeDiv.style.display = 'none';
        }, 5000);
    }

    function recargarPermisos() {
        const usuarioId = document.getElementById('permiso-usuario-id').value;
        cargarPermisosActivos(usuarioId);
    }

    // Verificar PIN MEJORADO
    function verificarPIN(event) {
        event.preventDefault();
        
        const formData = new FormData(event.target);
        const pin = formData.get('pin');
        
        // Validación básica
        if (pin.length !== 6 || !/^\d+$/.test(pin)) {
            showPinError('El PIN debe tener exactamente 6 dígitos numéricos');
            return false;
        }
        
        showLoading('Verificando PIN...');
        
        fetch('ajax/verificar_pin.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            hideLoading();
            if (data.success) {
                // Recargar la página para mostrar la gestión de usuarios
                location.reload();
            } else {
                showPinError(data.error || 'PIN incorrecto');
            }
        })
        .catch(error => {
            hideLoading();
            console.error('Error:', error);
            showPinError('Error de conexión');
        });
        
        return false;
    }

    // Cambiar PIN MEJORADO
    function cambiarPIN(event) {
        event.preventDefault();
        
        const formData = new FormData(event.target);
        const nuevoPin = formData.get('nuevo_pin');
        const confirmarPin = formData.get('confirmar_pin');
        
        // Validaciones
        if (nuevoPin.length !== 6 || !/^\d+$/.test(nuevoPin)) {
            showCambiarPinError('El nuevo PIN debe tener exactamente 6 dígitos numéricos');
            return false;
        }
        
        if (nuevoPin !== confirmarPin) {
            showCambiarPinError('Los PINs no coinciden');
            return false;
        }
        
        showLoading('Cambiando PIN...');
        
        fetch('ajax/cambiar_pin.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            hideLoading();
            if (data.success) {
                showCambiarPinSuccess('PIN cambiado exitosamente');
                // Limpiar formulario
                document.getElementById('form-cambiar-pin').reset();
                // Cerrar modal después de 2 segundos
                setTimeout(() => {
                    document.getElementById('modal-cambiar-pin').style.display = 'none';
                }, 2000);
            } else {
                showCambiarPinError(data.error || 'Error al cambiar el PIN');
            }
        })
        .catch(error => {
            hideLoading();
            console.error('Error:', error);
            showCambiarPinError('Error de conexión');
        });
        
        return false;
    }

    function showPinError(message) {
        const errorDiv = document.getElementById('pin-error');
        errorDiv.innerHTML = '<i class="fas fa-exclamation-triangle"></i> ' + message;
        errorDiv.style.display = 'block';
    }

    function showCambiarPinError(message) {
        const errorDiv = document.getElementById('cambiar-pin-error');
        errorDiv.innerHTML = '<i class="fas fa-exclamation-triangle"></i> ' + message;
        errorDiv.style.display = 'block';
        document.getElementById('cambiar-pin-success').style.display = 'none';
    }

    function showCambiarPinSuccess(message) {
        const successDiv = document.getElementById('cambiar-pin-success');
        successDiv.innerHTML = '<i class="fas fa-check-circle"></i> ' + message;
        successDiv.style.display = 'block';
        document.getElementById('cambiar-pin-error').style.display = 'none';
    }

    // Función para abrir modal
    function abrirModal(modalId) {
        document.getElementById(modalId).style.display = 'block';
        // Enfocar el primer input si existe
        const firstInput = document.querySelector(`#${modalId} input`);
        if (firstInput) {
            setTimeout(() => firstInput.focus(), 100);
        }
    }

    // Función para mostrar loading
    function showLoading(message = 'Cargando...') {
        let loadingDiv = document.getElementById('loading-overlay');
        if (!loadingDiv) {
            loadingDiv = document.createElement('div');
            loadingDiv.id = 'loading-overlay';
            loadingDiv.style.cssText = `
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0,0,0,0.7);
                display: flex;
                justify-content: center;
                align-items: center;
                z-index: 9999;
                color: white;
                font-size: 18px;
            `;
            document.body.appendChild(loadingDiv);
        }
        loadingDiv.innerHTML = `<div style="text-align: center; background: var(--secondary-bg); padding: 30px; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.3);"><i class="fas fa-spinner fa-spin fa-2x"></i><br>${message}</div>`;
        loadingDiv.style.display = 'flex';
    }

    function hideLoading() {
        const loadingDiv = document.getElementById('loading-overlay');
        if (loadingDiv) {
            loadingDiv.style.display = 'none';
        }
    }
    </script>
</body>
</html>