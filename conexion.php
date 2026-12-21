<?php
// Función sencilla para cargar el archivo .env en local sin librerías externas
function cargarEnv($ruta) {
    if (!file_exists($ruta)) {
        return;
    }
    $lineas = file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lineas as $linea) {
        $linea = trim($linea);
        if ($linea === '' || strpos($linea, '#') === 0) {
            continue;
        }
        $partes = explode('=', $linea, 2);
        if (count($partes) === 2) {
            $clave = trim($partes[0]);
            $valor = trim($partes[1]);
            // Quitar comillas si las tiene
            $valor = trim($valor, "\"'");
            if (getenv($clave) === false) {
                putenv("{$clave}={$valor}");
                $_ENV[$clave] = $valor;
            }
        }
    }
}

// Cargar .env desde la raíz del proyecto (ajusta la ruta si este archivo está en una subcarpeta, ej: __DIR__ . '/../.env')
cargarEnv(__DIR__ . '/.env');

$db_url  = getenv('DATABASE_URL') ?: ($_ENV['DATABASE_URL'] ?? null);
$app_env = getenv('APP_ENV') ?: 'production';

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    if ($db_url) {
        // --- CONEXIÓN AIVEN (PostgreSQL) ---
        $dbopts = parse_url($db_url);

        if ($dbopts === false || empty($dbopts['host']) || empty($dbopts['path'])) {
            throw new RuntimeException('DATABASE_URL tiene un formato inválido.');
        }

        $host = $dbopts['host'];
        $port = $dbopts['port'] ?? 5432;
        $user = isset($dbopts['user']) ? urldecode($dbopts['user']) : '';
        $pass = isset($dbopts['pass']) ? urldecode($dbopts['pass']) : '';
        $db   = ltrim($dbopts['path'], '/');

        // Aiven requiere SSL
        $dsn = "pgsql:host={$host};port={$port};dbname={$db};sslmode=require";

        $pdo = new PDO($dsn, $user, $pass, $options);
    } else {
        throw new RuntimeException('No se encontró la variable DATABASE_URL en el entorno ni en el archivo .env.');
    }
} catch (Throwable $e) {
    error_log('Error de conexión DB: ' . $e->getMessage());

    if ($app_env === 'local' || $app_env === 'development') {
        die('Error en la conexión a la base de datos: ' . $e->getMessage());
    }

    http_response_code(500);
    die('Error interno al conectar con la base de datos.');
}
?>
