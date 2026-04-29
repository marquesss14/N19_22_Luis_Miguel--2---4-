<?php
/**
 * functions/db.php - Ligação à base de dados via PDO
 * Utiliza singleton para reutilizar a mesma ligação durante o request.
 * TeamVision - Módulo 6
 *
 * CONFIGURAÇÃO: altere as constantes abaixo para o seu ambiente.
 */

// ── Credenciais da base de dados ────────────────────────────────────────────
define('DB_HOST',    'localhost');
define('DB_NAME',    'app_db');
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Cria (ou reutiliza) a ligação PDO à base de dados.
 *
 * @return PDO|null  Instância PDO ou null em caso de falha
 */
function connect_db(): ?PDO {
    static $pdo = null;

    if ($pdo !== null) return $pdo;

    $dsn = "mysql:host=" . DB_HOST
         . ";dbname="    . DB_NAME
         . ";charset="   . DB_CHARSET;

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,   // prepared statements reais
        PDO::MYSQL_ATTR_FOUND_ROWS   => true,    // UPDATE retorna linhas encontradas
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        error_log("[TeamVision] Erro de ligação à BD: " . $e->getMessage());
        return null;
    }
}
