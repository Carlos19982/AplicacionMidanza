<?php
require_once '../db.php';
session_start();

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    // Check if it's a login or logout attempt (simplified logic or check URL param/action)
    // We'll assume a JSON body with 'action' or separate endpoints. 
    // Let's keep it simple: if 'username' is present, it's login. If 'action'='logout', it's logout.
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (isset($input['action']) && $input['action'] === 'logout') {
        session_destroy();
        echo json_encode(['success' => true]);
        exit;
    }

    if (isset($input['username']) && isset($input['password'])) {
        $username = $input['username'];
        $password = $input['password'];

        try {
            // --- Anti-Brute Force Mechanism ---
            $ip = $_SERVER['REMOTE_ADDR'];
            $max_attempts = 5;
            $lockout_time = 15 * 60; // 15 minutes

            // Clean old attempts
            $pdo->query("DELETE FROM login_attempts WHERE last_attempt < (NOW() - INTERVAL $lockout_time SECOND) AND attempts < $max_attempts");

            // Check current attempts
            $stmt = $pdo->prepare("SELECT attempts, last_attempt FROM login_attempts WHERE ip_address = ?");
            $stmt->execute([$ip]);
            $attemptReq = $stmt->fetch();

            if ($attemptReq && $attemptReq['attempts'] >= $max_attempts) {
                // Check if lockout period has passed
                $lastTime = strtotime($attemptReq['last_attempt']);
                if ((time() - $lastTime) < $lockout_time) {
                    $remaining = ceil(($lockout_time - (time() - $lastTime)) / 60);
                    error_log("Bloqueo de seguridad: IP $ip intentó acceder demasiadas veces.");
                    http_response_code(429); // Too Many Requests
                    echo json_encode(['error' => "Has excedido el número de intentos. Intenta de nuevo en $remaining minutos."]);
                    exit;
                } else {
                    // Reset if time passed (redundant if using DELETE above, but good for safety)
                    $pdo->prepare("DELETE FROM login_attempts WHERE ip_address = ?")->execute([$ip]);
                }
            }

            // Verify User
            $stmt = $pdo->prepare("SELECT id, password, nombre FROM usuarios WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user) {
                if (password_verify($password, $user['password'])) {
                    // Success: Clear attempts
                    $pdo->prepare("DELETE FROM login_attempts WHERE ip_address = ?")->execute([$ip]);
                    
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $username;
                    $_SESSION['nombre'] = $user['nombre']; // Store name in session
                    echo json_encode(['success' => true, 'nombre' => $user['nombre']]);
                } else {
                    // Failure: Increment attempts
                    $pdo->prepare("INSERT INTO login_attempts (ip_address, attempts, last_attempt) VALUES (?, 1, NOW()) ON DUPLICATE KEY UPDATE attempts = attempts + 1, last_attempt = NOW()")->execute([$ip]);
                    
                    error_log("Fallo login: Contraseña incorrecta para usuario: $username");
                    http_response_code(401);
                    echo json_encode(['error' => 'Credenciales inválidas']);
                }
            } else {
                // Failure (User not found): Increment attempts too (to prevent user enumeration)
                $pdo->prepare("INSERT INTO login_attempts (ip_address, attempts, last_attempt) VALUES (?, 1, NOW()) ON DUPLICATE KEY UPDATE attempts = attempts + 1, last_attempt = NOW()")->execute([$ip]);
                
                error_log("Fallo login: Usuario no encontrado: $username");
                http_response_code(401);
                echo json_encode(['error' => 'Credenciales inválidas']);
            }
        } catch (Exception $e) {
            error_log("Error en Login: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Error del servidor']);
        }
    } else {
        http_response_code(400);
        echo json_encode(['error' => 'Datos incompletos']);
    }
} else if ($method === 'GET') {
    // Check session status
    if (isset($_SESSION['user_id'])) {
        echo json_encode([
            'authenticated' => true, 
            'username' => $_SESSION['username'],
            'nombre' => $_SESSION['nombre'] ?? 'Usuario' // Return name
        ]);
    } else {
        echo json_encode(['authenticated' => false]);
    }
} else {
    http_response_code(405);
}
?>
