<?php
require 'vendor/autoload.php';
// backend.php
header('Content-Type: application/json');

// 1. CONFIGURACIÓN DE LA BASE DE DATOS
$host = getenv('DB_HOST') ?: 'db';
$db   = getenv('DB_NAME') ?: 'evento_db';
$user = getenv('DB_USER') ?: 'admin_evento';
$pass = getenv('DB_PASSWORD') ?: '';
$port = getenv('DB_PORT') ?: '3306';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;port=$port;dbname=$db;charset=$charset";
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

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$mailHost     = getenv('MAIL_HOST') ?: 'smtp.gmail.com';
$mailPort     = (int)(getenv('MAIL_PORT') ?: 587);
$mailUsername = getenv('MAIL_USERNAME') ?: '';
$mailPassword = getenv('MAIL_PASSWORD') ?: '';
$mailFromName = getenv('MAIL_FROM_NAME') ?: 'Registro de Evento';

// Variable action para definir qué hacer
$action = $_REQUEST['action'] ?? '';


switch ($action) {
case 'update':
        $id = (int)($_POST['id'] ?? 0);
        $nombre = $_POST['nombre'] ?? '';
        $correo = $_POST['correo'] ?? '';
        $institucion = $_POST['institucion'] ?? '';

        $stmt = $pdo->prepare("UPDATE participantes SET nombre = ?, correo = ?, institucion = ? WHERE id = ?");
        $success = $stmt->execute([$nombre, $correo, $institucion, $id]);
        echo json_encode(['success' => $success]);
        break;

    case 'delete':
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("DELETE FROM participantes WHERE id = ?");
        $success = $stmt->execute([$id]);
        echo json_encode(['success' => $success]);
        break;

case 'read':
    case 'list':
    case 'get':
        $stmt = $pdo->query("SELECT id, nombre, correo, institucion FROM participantes ORDER BY id DESC");
        $registros = $stmt->fetchAll();
        echo json_encode(['success' => true, 'data' => $registros]);
        break;
    case 'create':
        $nombre = $_POST['nombre'] ?? '';
        $correo = $_POST['correo'] ?? '';
        $institucion = $_POST['institucion'] ?? '';

        $stmt = $pdo->prepare("INSERT INTO participantes (nombre, correo, institucion) VALUES (?, ?, ?)");
        $success = $stmt->execute([$nombre, $correo, $institucion]);
        echo json_encode(['success' => $success]);
        break;

    case 'send_email':
        $id = $_POST['id'] ?? 0;
        $stmt = $pdo->prepare("SELECT * FROM participantes WHERE id = ?");
        $stmt->execute([$id]);
        $registro = $stmt->fetch();

        if (!$registro) {
            echo json_encode(['success' => false, 'message' => 'Registro no encontrado']);
            exit;
        }

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = $mailHost;
            $mail->SMTPAuth   = true;
            $mail->Username   = $mailUsername;
            $mail->Password   = $mailPassword;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = $mailPort;

            $mail->setFrom($mailUsername, $mailFromName);
            $mail->addAddress($registro['correo'], $registro['nombre']);

            $mail->isHTML(true);
            $mail->Subject = 'Confirmacion de Registro al Evento';
            $mail->Body    = "Hola <b>{$registro['nombre']}</b>,<br><br>Tu registro al evento ha sido confirmado con éxito. Representas a: {$registro['institucion']}.<br><br>Saludos.";

            $mail->send();
            echo json_encode(['success' => true, 'email_sent_to' => $registro['correo']]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => "El correo no pudo ser enviado. Error de Mailer: {$mail->ErrorInfo}"]);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Acción no válida']);
        break;
}

