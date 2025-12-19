<?php
require_once '../db.php';
require_once 'security.php';
checkAuth();

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // Obtener pagos de un alumno para un año específico
        if (isset($_GET['alumno_id']) && isset($_GET['anio'])) {
            $alumno_id = $_GET['alumno_id'];
            $anio = $_GET['anio'];

            try {
                $stmt = $pdo->prepare("SELECT mes, pagado FROM pagos WHERE alumno_id = ? AND anio = ?");
                $stmt->execute([$alumno_id, $anio]);
                $pagos = $stmt->fetchAll(PDO::FETCH_KEY_PAIR); // Retorna [mes => pagado, ...]
                echo json_encode($pagos);
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode(['error' => $e->getMessage()]);
            }
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Faltan parámetros alumno_id o anio']);
        }
        break;

    case 'POST':
        // Registrar o actualizar un pago
        $data = json_decode(file_get_contents('php://input'), true);

        if (isset($data['alumno_id'], $data['mes'], $data['anio'], $data['pagado'])) {
            $alumno_id = $data['alumno_id'];
            $mes = $data['mes'];
            $anio = $data['anio'];
            $pagado = $data['pagado'] ? 1 : 0;

            try {
                // Usamos INSERT ... ON DUPLICATE KEY UPDATE para manejar tanto inserción como actualización
                $sql = "INSERT INTO pagos (alumno_id, mes, anio, pagado) VALUES (?, ?, ?, ?)
                        ON DUPLICATE KEY UPDATE pagado = VALUES(pagado)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$alumno_id, $mes, $anio, $pagado]);
                
                echo json_encode(['success' => true]);
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode(['error' => $e->getMessage()]);
            }
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Datos incompletos']);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(['error' => 'Método no permitido']);
        break;
}
?>
