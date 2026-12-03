<?php
require 'vendor/autoload.php';
// backend.php
header('Content-Type: application/json');

// 1. CONFIGURACIÓN DE LA BASE DE DATOS
$host = '127.0.0.1'; 
$db   = 'evento_db';
$user = 'admin_evento'; // Cambia esto por tu usuario de MySQL en Zorin
$pass = 'Ev3nt0_S3guro2026*!'; // Cambia esto por tu password
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error de conexión a la BD: ' . $e->getMessage()]);
    exit;
}

// Para usar PHPMailer (Asegúrate de haber instalado PHPMailer vía composer o descargar los archivos manualmente)
// Si descargas PHPMailer manualmente, ajusta estas rutas:
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// require 'ruta/a/PHPMailer/src/Exception.php';
// require 'ruta/a/PHPMailer/src/PHPMailer.php';
// require 'ruta/a/PHPMailer/src/SMTP.php';

// Variable action para definir qué hacer
$action = $_REQUEST['action'] ?? '';

switch ($action) {
    case 'create':
        $nombre = $_POST['nombre'] ?? '';
        $correo = $_POST['correo'] ?? '';
        $institucion = $_POST['institucion'] ?? '';
        
        $stmt = $pdo->prepare("INSERT INTO participantes (nombre, correo, institucion) VALUES (?, ?, ?)");
        $success = $stmt->execute([$nombre, $correo, $institucion]);
        echo json_encode(['success' => $success]);
        break;

    case 'read':
        $stmt = $pdo->query("SELECT * FROM participantes ORDER BY id DESC");
        $registros = $stmt->fetchAll();
        echo json_encode($registros);
        break;

    case 'update':
        $id = $_POST['id'] ?? 0;
        $nombre = $_POST['nombre'] ?? '';
        $correo = $_POST['correo'] ?? '';
        $institucion = $_POST['institucion'] ?? '';
        
        $stmt = $pdo->prepare("UPDATE participantes SET nombre = ?, correo = ?, institucion = ? WHERE id = ?");
        $success = $stmt->execute([$nombre, $correo, $institucion, $id]);
        echo json_encode(['success' => $success]);
        break;

    case 'delete':
        $id = $_POST['id'] ?? 0;
        $stmt = $pdo->prepare("DELETE FROM participantes WHERE id = ?");
        $success = $stmt->execute([$id]);
        echo json_encode(['success' => $success]);
        break;
        
    case 'send_email':
        $id = $_POST['id'] ?? 0;
        $stmt = $pdo->prepare("SELECT * FROM participantes WHERE id = ?");
        $stmt->execute([$id]);
        $registro = $stmt->fetch();
        
        if(!$registro) {
            echo json_encode(['success' => false, 'message' => 'Registro no encontrado']);
            exit;
        }
        
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com'; 
            $mail->SMTPAuth   = true;
            $mail->Username   = 'brunors1b@gmail.com'; 
            $mail->Password   = 'qesslpniucvfxwtp'; // Pegala sin espacios
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;

            $mail->setFrom('brunors1b@gmail.com', 'Organización del Evento');
            $mail->addAddress($registro['correo'], $registro['nombre']); 

            $mail->isHTML(true);
            $mail->Subject = 'Confirmacion de Registro al Evento';
            $mail->Body    = "Hola <b>{$registro['nombre']}</b>,<br><br>Tu registro al evento ha sido confirmado con éxito. Representas a: {$registro['institucion']}.<br><br>Saludos.";

            $mail->send();
            echo json_encode(['success' => true, 'email_sent_to' => $registro['correo']]);
        } catch (Exception $e) {
            // Este mensaje nos dirá exactamente por qué falló
            echo json_encode(['success' => false, 'message' => "Error de Mailer: {$mail->ErrorInfo}"]);
        }
        break;
        
        if(!$registro) {
            echo json_encode(['success' => false, 'message' => 'Registro no encontrado']);
            exit;
        }
        
        // Descomenta y configura este bloque una vez tengas PHPMailer instalado
        
        $mail = new PHPMailer(true);
        try {
            // Configuración del servidor SMTP
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com'; 
            $mail->SMTPAuth   = true;
            $mail->Username   = 'brunors1b@gmail.com'; 
            $mail->Password   = 'qesslpniucvfxwtp'; // Usa una contraseña de aplicación de Google
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;

            // Remitente y destinatario
            $mail->setFrom('brunors1b@gmail.com', 'Organización del Evento');
            $mail->addAddress($registro['correo'], $registro['nombre']); 

            // Contenido
            $mail->isHTML(true);
            $mail->Subject = 'Confirmación de Registro al Evento';
            $mail->Body    = "Hola <b>{$registro['nombre']}</b>,<br><br>Tu registro al evento ha sido confirmado con éxito. Representas a: {$registro['institucion']}.<br><br>Saludos.";

            $mail->send();
            echo json_encode(['success' => true, 'email_sent_to' => $registro['correo']]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => "El correo no pudo ser enviado. Error de Mailer: {$mail->ErrorInfo}"]);
        }
        
        
        // Simulación de respuesta exitosa mientras no configures PHPMailer:
        echo json_encode(['success' => true, 'email_sent_to' => $registro['correo']]);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Acción no válida']);
        break;
}
?>
