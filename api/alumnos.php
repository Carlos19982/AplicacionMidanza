<?php
require_once '../db.php';
require_once 'security.php';
checkAuth();

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

// Helper class for handling Tutors
class TutorManager {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function syncTutor($studentId, $relacion, $data) {
        // If no meaningful data provided, remove the link if it exists
        if (empty($data['nombre']) && empty($data['dni']) && empty($data['email'])) {
            $stmt = $this->pdo->prepare("DELETE FROM alumno_tutor WHERE alumno_id = ? AND relacion = ?");
            $stmt->execute([$studentId, $relacion]);
            return;
        }

        // 1. Check if there is ALREADY a tutor linked to this student for this relation
        $stmt = $this->pdo->prepare("SELECT tutor_id FROM alumno_tutor WHERE alumno_id = ? AND relacion = ?");
        $stmt->execute([$studentId, $relacion]);
        $currentTutorId = $stmt->fetchColumn();

        $targetTutorId = null;

        // 2. Determine which Tutor ID to update/use
        if ($currentTutorId) {
            // We have an existing link.
            
            // CRITICAL FIX: Check if this Tutor ID is shared by other records (e.g. same student's Father, or other students).
            // If it is shared, and we update it, we overwrite everyone's data.
            // Attempts to 'Split' if the user is changing data should be made.
            // Ideally, we treat 'Tutor' records as referenced entities. 
            // If the user edits "Madre", they intend to edit "Madre", not "The Person who happens to be Father too".
            // To be safe and prevent "Overwrite": If strictly editing, we should checking if we should fork.
            
            // Check usage count
            $stmtCount = $this->pdo->prepare("SELECT COUNT(*) FROM alumno_tutor WHERE tutor_id = ?");
            $stmtCount->execute([$currentTutorId]);
            $usageCount = $stmtCount->fetchColumn();

            // If DNI is provided and matches the current record, we stick with it (normalization).
            // But if DNI is NOT provided (or changed), and the record is shared, we must be careful.
            
            // New Rule: If the record is shared (>1 usage), AND we are relying on 'Implicit' identity (no DNI or DNI changed), 
            // valid behavior is to FORK to a new record to avoid side-effects.
            // Exception: If the user Explicitly provides the SAME DNI as the shared record, they want to update that specific person.
            
            $stmtDniCheck = $this->pdo->prepare("SELECT dni FROM tutores WHERE id = ?");
            $stmtDniCheck->execute([$currentTutorId]);
            $currentDni = $stmtDniCheck->fetchColumn();
            
            $dniProvided = !empty($data['dni']);
            $dniMatches = $dniProvided && ($data['dni'] === $currentDni);
            
            if ($usageCount > 1 && !$dniMatches) {
                // The record is shared, and we aren't strictly binding by DNI to it.
                // Create a NEW record for this specific relationship to keep it isolated.
                $targetTutorId = null; // Will trigger INSERT
            } else {
                 // Exclusive record OR explicitly matching DNI. Update in place.
                 $targetTutorId = $currentTutorId;
                 
                 // DNI Collision check logic from before...
                 if ($dniProvided && !$dniMatches) {
                     $stmtDni = $this->pdo->prepare("SELECT id FROM tutores WHERE dni = ? AND id != ?");
                     $stmtDni->execute([$data['dni'], $currentTutorId]);
                     if ($existingId = $stmtDni->fetchColumn()) {
                         $targetTutorId = $existingId;
                     }
                 }
            }
            
        } else {
            // No link exists. New Student or Adding Parent.
            // ... (Same as before)
            if (!empty($data['dni'])) {
                $stmt = $this->pdo->prepare("SELECT id FROM tutores WHERE dni = ?");
                $stmt->execute([$data['dni']]);
                $targetTutorId = $stmt->fetchColumn();
            }
        }

        // 3. Perform Insert or Update
        if ($targetTutorId) {
            // Update
            $sql = "UPDATE tutores SET nombre=?, apellidos=?, dni=?, email=?, telefono=?, fecha_nacimiento=? WHERE id=?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                $data['nombre'], $data['apellidos'], $data['dni'], $data['email'], $data['telefono'], $data['fecha_nacimiento'], $targetTutorId
            ]);
        } else {
            // Create New
            $sql = "INSERT INTO tutores (nombre, apellidos, dni, email, telefono, fecha_nacimiento) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                $data['nombre'], $data['apellidos'], $data['dni'], $data['email'], $data['telefono'], $data['fecha_nacimiento']
            ]);
            $targetTutorId = $this->pdo->lastInsertId();
        }

        // 4. Ensure Link Exists
        // If we switched IDs or are new, we need to link.
        if ($targetTutorId != $currentTutorId) {
            // Remove old link if any (e.g. we switched to a different DNI holder)
            if ($currentTutorId) {
                $stmt = $this->pdo->prepare("DELETE FROM alumno_tutor WHERE alumno_id = ? AND relacion = ?");
                $stmt->execute([$studentId, $relacion]);
            }
            // Insert new link
            // Use INSERT IGNORE or ON DUPLICATE just in case, though we deleted above.
            $stmt = $this->pdo->prepare("INSERT INTO alumno_tutor (alumno_id, tutor_id, relacion) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE tutor_id = VALUES(tutor_id)");
            $stmt->execute([$studentId, $targetTutorId, $relacion]);
        }
    }
}

function handleUpload() {
    if (isset($_FILES['foto'])) {
        if ($_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $maxSize = 5 * 1024 * 1024; // 5MB

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $finfo->file($_FILES['foto']['tmp_name']);

            if (!in_array($mimeType, $allowedTypes)) {
                throw new Exception("Tipo de archivo no permitido. Solo se permiten JPG, PNG, GIF y WEBP.");
            }

            if ($_FILES['foto']['size'] > $maxSize) {
                throw new Exception("El archivo es demasiado grande. Máximo 5MB.");
            }

            $uploadDir = '../uploads/';
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $extension = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
            $fileName = uniqid() . '_' . time() . '.' . $extension;
            $uploadPath = $uploadDir . $fileName;
            
            if (move_uploaded_file($_FILES['foto']['tmp_name'], $uploadPath)) {
                return 'uploads/' . $fileName;
            } else {
                 throw new Exception("Error al mover el archivo subido.");
            }
        } elseif ($_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
             throw new Exception("Error al subir archivo: " . $_FILES['foto']['error']);
        }
    }
    return null;
}

switch ($method) {
    case 'GET':
        try {
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
            $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
            
            $offset = 0;
            if ($limit > 0) {
                $offset = ($page - 1) * $limit;
            }

            $whereClauses = ["1=1"];
            $params = [];

            if (isset($_GET['search']) && !empty($_GET['search'])) {
                $search = "%" . $_GET['search'] . "%";
                $whereClauses[] = "(a.nombre LIKE ? OR a.apellidos LIKE ?)";
                $params[] = $search;
                $params[] = $search;
            }

            if (isset($_GET['clase_id']) && !empty($_GET['clase_id'])) {
                $whereClauses[] = "a.clase_id = ?";
                $params[] = $_GET['clase_id'];
            }

            if (isset($_GET['pago_status']) && ($_GET['pago_status'] === '0' || $_GET['pago_status'] === '1')) {
                $mes_actual = (int)date('n');
                $anio_actual = (int)date('Y');
                $pago_status = (int)$_GET['pago_status'];

                if ($pago_status === 1) {
                    $whereClauses[] = "EXISTS (SELECT 1 FROM pagos p WHERE p.alumno_id = a.id AND p.mes = ? AND p.anio = ? AND p.pagado = 1)";
                    $params[] = $mes_actual;
                    $params[] = $anio_actual;
                } else {
                    $whereClauses[] = "NOT EXISTS (SELECT 1 FROM pagos p WHERE p.alumno_id = a.id AND p.mes = ? AND p.anio = ? AND p.pagado = 1)";
                    $params[] = $mes_actual;
                    $params[] = $anio_actual;
                }
            }

            if (isset($_GET['publicar_redes']) && ($_GET['publicar_redes'] === '0' || $_GET['publicar_redes'] === '1')) {
                $whereClauses[] = "a.publicar_redes = ?";
                $params[] = (int)$_GET['publicar_redes'];
            }
            
            $whereSql = " WHERE " . implode(" AND ", $whereClauses);

            // Count total
            $countSql = "SELECT COUNT(*) FROM alumnos a $whereSql";
            $stmtCount = $pdo->prepare($countSql);
            $stmtCount->execute($params);
            $total = $stmtCount->fetchColumn();

            // Main Query with JOINs
            // Maps normalized data to flat structure expected by frontend
            $sql = "SELECT a.*, c.nombre as clase_nombre,
                    tm.nombre as nombre_madre, tm.apellidos as apellidos_madre, tm.dni as dni_madre, 
                    tm.email as email_madre, tm.telefono as telefono_madre, tm.fecha_nacimiento as fecha_nacimiento_madre,
                    tp.nombre as nombre_padre, tp.apellidos as apellidos_padre, tp.dni as dni_padre, 
                    tp.email as email_padre, tp.telefono as telefono_padre, tp.fecha_nacimiento as fecha_nacimiento_padre
                    FROM alumnos a 
                    LEFT JOIN clases c ON a.clase_id = c.id
                    LEFT JOIN alumno_tutor atm ON a.id = atm.alumno_id AND atm.relacion = 'Madre'
                    LEFT JOIN tutores tm ON atm.tutor_id = tm.id
                    LEFT JOIN alumno_tutor atp ON a.id = atp.alumno_id AND atp.relacion = 'Padre'
                    LEFT JOIN tutores tp ON atp.tutor_id = tp.id
                    $whereSql
                    ORDER BY a.id DESC";
            
            if ($limit > 0) {
                $sql .= " LIMIT $limit OFFSET $offset";
            }

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $alumnos = $stmt->fetchAll();
            
            echo json_encode([
                'data' => $alumnos,
                'total' => (int)$total,
                'page' => $page,
                'limit' => $limit,
                'total_pages' => ($limit > 0) ? ceil($total / $limit) : 1
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()]);
        }
        break;

    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        
        // --- ACTION: SEND REMINDER (Single) ---
        if ($data && isset($data['action']) && $data['action'] === 'send_single_reminder') {
            try {
                if (!isset($data['id'])) throw new Exception("ID proporcionado");

                $studentId = $data['id'];
                $mes_actual = (int)date('n');
                $anio_actual = (int)date('Y');

                // Check payment
                $sqlCheck = "SELECT 1 FROM pagos WHERE alumno_id = ? AND mes = ? AND anio = ? AND pagado = 1";
                $stmtCheck = $pdo->prepare($sqlCheck);
                $stmtCheck->execute([$studentId, $mes_actual, $anio_actual]);
                if ($stmtCheck->fetchColumn()) {
                    echo json_encode(['success' => false, 'message' => 'El alumno ya ha pagado.']);
                    exit;
                }

                // Get Info with JOINs
                $sql = "SELECT a.nombre, a.apellidos, a.email,
                            tm.nombre as nombre_madre, tm.apellidos as apellidos_madre, tm.email as email_madre,
                            tp.nombre as nombre_padre, tp.apellidos as apellidos_padre, tp.email as email_padre
                        FROM alumnos a
                        LEFT JOIN alumno_tutor atm ON a.id = atm.alumno_id AND atm.relacion = 'Madre'
                        LEFT JOIN tutores tm ON atm.tutor_id = tm.id
                        LEFT JOIN alumno_tutor atp ON a.id = atp.alumno_id AND atp.relacion = 'Padre'
                        LEFT JOIN tutores tp ON atp.tutor_id = tp.id
                        WHERE a.id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$studentId]);
                $student = $stmt->fetch();

                if (!$student) throw new Exception("Alumno no encontrado");

                $recipients = [];
                // Student
                $recipients[] = ['email' => $student['email'], 'nombre' => $student['nombre'], 'apellidos' => $student['apellidos'], 'es_padre' => false];
                // Mother
                if (!empty($student['email_madre'])) {
                    $recipients[] = ['email' => $student['email_madre'], 'nombre' => $student['nombre_madre'], 'apellidos' => $student['apellidos_madre'], 'es_padre' => true];
                }
                // Father
                if (!empty($student['email_padre'])) {
                    $recipients[] = ['email' => $student['email_padre'], 'nombre' => $student['nombre_padre'], 'apellidos' => $student['apellidos_padre'], 'es_padre' => true];
                }

                $studentName = $student['nombre'] . ' ' . $student['apellidos'];
                $monthNames = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
                $currentMonthName = $monthNames[$mes_actual - 1];

                $headers = "From: carlos.blanco.hidalgo1998@gmail.com\r\n";
                $headers .= "Reply-To: contacto@midanzaireneblanco.com\r\n";
                $headers .= "X-Mailer: PHP/" . phpversion();

                $debugFile = '../email_debug.txt';
                $all_success = true;

                foreach ($recipients as $recipient) {
                    $to = $recipient['email'];
                    $firstName = !empty($recipient['nombre']) ? $recipient['nombre'] : '';
                    $lastName = !empty($recipient['apellidos']) ? $recipient['apellidos'] : '';
                    $fullName = trim($firstName . ' ' . $lastName);
                    
                    if (empty($fullName)) {
                        $fullName = $recipient['es_padre'] ? "Padre/Madre de $studentName" : $studentName;
                    }
                    
                    $subject = "Recordatorio de Pago - Academia MiDanza Irene Blanco";
                    $message = "Estimado/a $fullName,\n\n";
                    $message .= "Esperamos que se encuentre muy bien.\n\n";
                    
                    if ($recipient['es_padre']) {
                        $message .= "Le enviamos este cordial mensaje para recordarle que aún no consta el pago de $studentName correspondiente al mes de $currentMonthName en nuestros registros.\n\n";
                    } else {
                        $message .= "Le enviamos este cordial mensaje para recordarle que aún no consta el pago correspondiente al mes de $currentMonthName en nuestros registros.\n\n";
                    }
                    
                    $message .= "Le agradeceríamos que pudiera regularizar su situación a la mayor brevedad posible para poder seguir disfrutando de nuestras clases sin inconvenientes.\n\n";
                    $message .= "Si ya ha realizado el pago recientemente, por favor ignore este mensaje y disculpe las molestias.\n\n";
                    $message .= "Atentamente,\n\n";
                    $message .= "Irene Blanco\nAcademia MiDanza Irene Blanco\n\n";
                    $message .= "------------------------------------------------------------\n";
                    $message .= "NOTA IMPORTANTE: Este es un mensaje automático generado por nuestro sistema. Por favor, no responda a este correo electrónico.";

                    $logEntry = date('Y-m-d H:i:s') . " - Recordatorio SINGLE enviado a: $to - ";
                    if (mail($to, $subject, $message, $headers)) {
                         file_put_contents($debugFile, $logEntry . "EXITO\n", FILE_APPEND);
                    } else {
                         file_put_contents($debugFile, $logEntry . "FALLO\n", FILE_APPEND);
                         $all_success = false;
                    }
                }

                if ($all_success) echo json_encode(['success' => true]);
                else throw new Exception("Error al enviar correos");
                exit;

            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode(['error' => $e->getMessage()]);
                exit;
            }
        }
        
        // --- CREATE / UPDATE STUDENT ---
        $id = $_POST['id'] ?? null;
        $nombre = $_POST['nombre'] ?? '';
        $apellidos = $_POST['apellidos'] ?? '';
        $dni = $_POST['dni'] ?? '';
        $email = $_POST['email'] ?? '';
        $telefono = $_POST['telefono'] ?? '';
        $fecha_nacimiento = $_POST['fecha_nacimiento'] ?? '';
        $clase_id = !empty($_POST['clase_id']) ? $_POST['clase_id'] : null;
        
        // Validate clase_id exists to prevent FK errors (Integrity constraint violation)
        if ($clase_id) {
            $stmtClass = $pdo->prepare("SELECT id FROM clases WHERE id = ?");
            $stmtClass->execute([$clase_id]);
            if (!$stmtClass->fetchColumn()) {
                $clase_id = null;
            }
        }

        $publicar_redes = isset($_POST['publicar_redes']) ? 1 : 0;

        if (empty($nombre) || empty($apellidos) || empty($email)) {
             http_response_code(400); die(json_encode(['error' => 'Datos obligatorios faltantes']));
        }

        try {
            $pdo->beginTransaction();
            $tutorManager = new TutorManager($pdo);
            $fotoPath = handleUpload();

            if ($id) {
                // UPDATE
                $sql = "UPDATE alumnos SET nombre=?, apellidos=?, dni=?, email=?, telefono=?, fecha_nacimiento=?, clase_id=?, publicar_redes=?";
                $params = [$nombre, $apellidos, $dni, $email, $telefono, $fecha_nacimiento, $clase_id, $publicar_redes];
                
                if ($fotoPath) {
                   $stmtOld = $pdo->prepare("SELECT foto FROM alumnos WHERE id = ?");
                   $stmtOld->execute([$id]);
                   $old = $stmtOld->fetchColumn();
                   if ($old && file_exists('../'.$old)) unlink('../'.$old);
                   
                   $sql .= ", foto=?";
                   $params[] = $fotoPath;
                }
                $sql .= " WHERE id=?";
                $params[] = $id;
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $action = 'updated';
            } else {
                // INSERT
                $sql = "INSERT INTO alumnos (nombre, apellidos, dni, email, telefono, fecha_nacimiento, foto, clase_id, publicar_redes) VALUES (?,?,?,?,?,?,?,?,?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$nombre, $apellidos, $dni, $email, $telefono, $fecha_nacimiento, $fotoPath, $clase_id, $publicar_redes]);
                $id = $pdo->lastInsertId();
                $action = 'created';
            }

            // Sync Parents
            $madreData = [
                'nombre' => $_POST['nombre_madre'] ?? '',
                'apellidos' => $_POST['apellidos_madre'] ?? '',
                'dni' => $_POST['dni_madre'] ?? '',
                'email' => $_POST['email_madre'] ?? '',
                'telefono' => $_POST['telefono_madre'] ?? '',
                'fecha_nacimiento' => !empty($_POST['fecha_nacimiento_madre']) ? $_POST['fecha_nacimiento_madre'] : null
            ];
            $tutorManager->syncTutor($id, 'Madre', $madreData);

            $padreData = [
                'nombre' => $_POST['nombre_padre'] ?? '',
                'apellidos' => $_POST['apellidos_padre'] ?? '',
                'dni' => $_POST['dni_padre'] ?? '',
                'email' => $_POST['email_padre'] ?? '',
                'telefono' => $_POST['telefono_padre'] ?? '',
                'fecha_nacimiento' => !empty($_POST['fecha_nacimiento_padre']) ? $_POST['fecha_nacimiento_padre'] : null
            ];
            $tutorManager->syncTutor($id, 'Padre', $padreData);

            $pdo->commit();

            // Send Welcome Email if CREATED
            if ($action === 'created') {
                $recipients = [];
                // Student
                $recipients[] = ['email' => $email, 'nombre' => $nombre, 'apellidos' => $apellidos, 'es_padre' => false];
                // Mother
                if (!empty($madreData['email'])) {
                    $recipients[] = ['email' => $madreData['email'], 'nombre' => $madreData['nombre'], 'apellidos' => $madreData['apellidos'], 'es_padre' => true];
                }
                // Father
                if (!empty($padreData['email'])) {
                    $recipients[] = ['email' => $padreData['email'], 'nombre' => $padreData['nombre'], 'apellidos' => $padreData['apellidos'], 'es_padre' => true];
                }

                $studentName = "$nombre $apellidos";
                $headers = "From: carlos.blanco.hidalgo1998@gmail.com\r\n";
                $headers .= "Reply-To: contacto@midanzaireneblanco.com\r\n";
                $headers .= "X-Mailer: PHP/" . phpversion();
                $debugFile = '../email_debug.txt';
                
                foreach ($recipients as $recipient) {
                    $to = $recipient['email'];
                    $firstName = !empty($recipient['nombre']) ? $recipient['nombre'] : '';
                    $lastName = !empty($recipient['apellidos']) ? $recipient['apellidos'] : '';
                    $fullName = trim($firstName . ' ' . $lastName);

                    if (empty($fullName)) {
                        $fullName = $recipient['es_padre'] ? "Padre/Madre de $studentName" : $studentName;
                    }
                    
                    $subject = "Confirmación de Registro - Academia MiDanza Irene Blanco";
                    $message = "Estimado/a $fullName,\n\n";
                    
                    if ($recipient['es_padre']) {
                        $message .= "Por medio de la presente, le confirmamos que la inscripción de $studentName en la Academia MiDanza Irene Blanco ha sido procesada correctamente.\n\n";
                    } else {
                        $message .= "Por medio de la presente, le confirmamos que su inscripción en la Academia MiDanza Irene Blanco ha sido procesada correctamente.\n\n";
                    }
                    
                    $message .= "Nos complace darle la bienvenida a nuestra institución. Nuestro equipo docente está a su disposición para acompañarle en este proceso de aprendizaje.\n\n";
                    $message .= "Si ha recibido este correo por error llame a nuestro número de teléfono y disculpe las molestias\n\n";
                    $message .= "Para cualquier consulta administrativa, le rogamos ponerse en contacto a través de nuestros canales oficiales de atención al alumno.\n\n";
                    $message .= "Atentamente,\n\n";
                    $message .= "Irene Blanco\nAcademia MiDanza Irene Blanco\n\n";
                    $message .= "------------------------------------------------------------\n";
                    $message .= "NOTA IMPORTANTE: Este es un mensaje automático generado por nuestro sistema. Por favor, no responda a este correo electrónico.";

                    $logEntry = date('Y-m-d H:i:s') . " - Welcome Email a: $to - ";
                    if (mail($to, $subject, $message, $headers)) {
                        file_put_contents($debugFile, $logEntry . "EXITO\n", FILE_APPEND);
                    } else {
                        file_put_contents($debugFile, $logEntry . "FALLO\n", FILE_APPEND);
                    }
                }
            }

            echo json_encode(['success' => true, 'id' => $id, 'action' => $action]);

        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()]);
        }
        break;

    case 'DELETE':
        if (isset($_GET['id'])) {
            try {
                // Delete photo
                $stmt = $pdo->prepare("SELECT foto FROM alumnos WHERE id = ?");
                $stmt->execute([$_GET['id']]);
                if ($p = $stmt->fetchColumn()) {
                    if (file_exists('../'.$p)) unlink('../'.$p);
                }
                
                $stmt = $pdo->prepare("DELETE FROM alumnos WHERE id = ?");
                $stmt->execute([$_GET['id']]);
                echo json_encode(['success' => true]);
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode(['error' => $e->getMessage()]);
            }
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Método no permitido']);
        break;
}
?>
