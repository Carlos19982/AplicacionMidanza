<?php
require_once '../db.php';
require_once 'security.php';
checkAuth();

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        try {
            $stmt = $pdo->query("SELECT * FROM clases");
            $clases = $stmt->fetchAll();
            echo json_encode($clases);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()]);
        }
        break;

    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        if (isset($data['nombre']) && !empty($data['nombre'])) {
            try {
                $stmt = $pdo->prepare("INSERT INTO clases (nombre) VALUES (?)");
                $stmt->execute([$data['nombre']]);
                echo json_encode(['id' => $pdo->lastInsertId(), 'nombre' => $data['nombre']]);
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode(['error' => $e->getMessage()]);
            }
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Nombre de la clase es obligatorio']);
        }
        break;

    case 'PUT':
        $data = json_decode(file_get_contents('php://input'), true);
        if (isset($data['id']) && isset($data['nombre']) && !empty($data['nombre'])) {
            try {
                $stmt = $pdo->prepare("UPDATE clases SET nombre = ? WHERE id = ?");
                $stmt->execute([$data['nombre'], $data['id']]);
                echo json_encode(['status' => 'success']);
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode(['error' => $e->getMessage()]);
            }
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'ID y Nombre obligatorios']);
        }
        break;

    case 'DELETE':
        if (isset($_GET['id'])) {
            try {
                $stmt = $pdo->prepare("DELETE FROM clases WHERE id = ?");
                $stmt->execute([$_GET['id']]);
                echo json_encode(['status' => 'success']);
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode(['error' => $e->getMessage()]);
            }
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'ID es obligatorio']);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(['error' => 'Método no permitido']);
        break;
}
?>
