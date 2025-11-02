<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

$auth = new Auth();
$error = '';

if ($auth->isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verificar CSRF token
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Token de seguridad inválido';
    } else {
        $usuario = sanitize_input($_POST['usuario'] ?? '');
        $contraseña = $_POST['contraseña'] ?? '';
        
        if (empty($usuario) || empty($contraseña)) {
            $error = 'Usuario y contraseña son requeridos';
        } elseif ($auth->login($usuario, $contraseña)) {
            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Usuario o contraseña incorrectos';
            // Log de intento fallido
            error_log("Intento de login fallido para usuario: $usuario desde IP: " . $_SERVER['REMOTE_ADDR']);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - ₊‧.°.⋆CoDevZip⋆.°.‧₊</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary-bg: #1e1e1e;
            --secondary-bg: #333;
            --accent-color: #ffcc00;
            --text-color: #fff;
            --hover-bg: #575757;
            --shadow: 0 2px 5px rgba(0, 0, 0, 0.5);
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: linear-gradient(135deg, #1e1e1e, #333);
            color: var(--text-color);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .login-container {
            width: 100%;
            max-width: 400px;
            padding: 20px;
        }

        .login-form {
            background: var(--secondary-bg);
            padding: 40px;
            border-radius: 10px;
            box-shadow: var(--shadow);
        }

        .login-form h1 {
            text-align: center;
            margin-bottom: 30px;
            color: var(--accent-color);
            font-size: 24px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }

        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #444;
            border-radius: 5px;
            background: var(--primary-bg);
            color: var(--text-color);
            font-size: 16px;
        }

        .btn-login {
            width: 100%;
            padding: 12px;
            background: var(--accent-color);
            border: none;
            border-radius: 5px;
            color: #333;
            font-weight: bold;
            cursor: pointer;
            transition: var(--transition);
            font-size: 16px;
        }

        .btn-login:hover {
            background: #e6b800;
            transform: translateY(-2px);
        }

        .error {
            color: #ff6b6b;
            text-align: center;
            margin-top: 10px;
            padding: 10px;
            background: rgba(255, 107, 107, 0.1);
            border-radius: 5px;
        }

        .demo-info {
            margin-top: 20px;
            text-align: center;
            font-size: 14px;
            color: #888;
            padding: 10px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <form method="POST" class="login-form">
            <h1>₊‧.°.⋆CoDevZip⋆.°.‧₊</h1>
            
            <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
            
            <div class="form-group">
                <label for="usuario">Usuario:</label>
                <input type="text" id="usuario" name="usuario" required autofocus>
            </div>
            
            <div class="form-group">
                <label for="contraseña">Contraseña:</label>
                <input type="password" id="contraseña" name="contraseña" required>
            </div>
            
            <button type="submit" class="btn-login">Iniciar Sesión</button>
            
            <?php if ($error): ?>
                <div class="error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <div class="demo-info">
                <p>
        Antes de continuar, por favor revisa nuestros
        <a href="bienvenida.html" target="_blank" rel="noopener noreferrer">Términos y Condiciones</a>.
    </p>
    
    
                <!-- <p><strong>Usuario demo:</strong> master</p>
                <p><strong>Contraseña:</strong> admin123</p> -->
            </div>
        </form>
    </div>
</body>
</html>