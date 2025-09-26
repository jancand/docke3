<?php
$host = 'db';
$db   = getenv('MYSQL_DATABASE') ?: 'appdb';
$user = getenv('MYSQL_USER') ?: 'appuser';
$pass = getenv('MYSQL_PASSWORD') ?: 'app1234';
$dsn  = "mysql:host=$host;dbname=$db;charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
    ]);

    // Idempotente por si el volumen ya existía sin tabla
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS mensajes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            texto VARCHAR(255) NOT NULL,
            creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['texto'])) {
        $texto = trim($_POST['texto']);
        if ($texto !== '') {
            $stmt = $pdo->prepare("INSERT INTO mensajes(texto) VALUES (?)");
            $stmt->execute([$texto]);
            header("Location: " . strtok($_SERVER['REQUEST_URI'], '?'));
            exit;
        }
    }

    $total = (int)$pdo->query("SELECT COUNT(*) FROM mensajes")->fetchColumn();
    $mensajes = $pdo->query("SELECT id, texto, creado_en FROM mensajes ORDER BY id DESC LIMIT 50")->fetchAll();

    echo "<h1>Apache + PHP + MySQL en Docker</h1>";
    echo "<p>Conexión OK. Mensajes en la base: <strong>{$total}</strong></p>";

    echo '<form method="post" style="margin:1rem 0;">
            <input type="text" name="texto" placeholder="Escribe un mensaje..." maxlength="255" required>
            <button type="submit">Guardar</button>
          </form>';

    if ($mensajes) {
        echo "<ul>";
        foreach ($mensajes as $m) {
            $t = htmlspecialchars($m['texto'], ENT_QUOTES, 'UTF-8');
            echo "<li>#{$m['id']} — {$t} <small>({$m['creado_en']})</small></li>";
        }
        echo "</ul>";
    } else {
        echo "<p>No hay mensajes aún.</p>";
    }

} catch (Throwable $e) {
    http_response_code(500);
    echo "<h1>Error conectando a MySQL</h1>";
    echo "<pre>" . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . "</pre>";
}
