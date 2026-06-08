<?php

require __DIR__ . '/../vendor/autoload.php';

use Symfony\Component\Dotenv\Dotenv;

$envFile = __DIR__ . '/../.env';
if (file_exists($envFile)) {
    (new Dotenv())->load($envFile);
}

$databaseUrl = getenv('DATABASE_URL');
if (!$databaseUrl && file_exists($envFile)) {
    $content = file_get_contents($envFile);
    if (preg_match('/^DATABASE_URL\s*=\s*"?([^"]+)"?/m', $content, $matches)) {
        $databaseUrl = $matches[1];
    }
}

if (!$databaseUrl) {
    echo "DATABASE_URL not found in environment.\n";
    exit(1);
}

$parsed = parse_url($databaseUrl);
if ($parsed === false || !isset($parsed['host'], $parsed['user'], $parsed['pass'], $parsed['path'])) {
    echo "Unable to parse DATABASE_URL.\n";
    exit(1);
}

$host = $parsed['host'];
$port = $parsed['port'] ?? 3306;
$dbName = ltrim($parsed['path'], '/');
$user = $parsed['user'];
$password = $parsed['pass'];
$query = [];
if (isset($parsed['query'])) {
    parse_str($parsed['query'], $query);
}

$charset = $query['charset'] ?? 'utf8mb4';
$dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $host, $port, $dbName, $charset);

try {
    $pdo = new PDO($dsn, $user, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (PDOException $e) {
    echo "Database connection failed: " . $e->getMessage() . "\n";
    exit(1);
}

$emails = [
    'user1@idbaali.test',
    'user2@idbaali.test',
    'user3@idbaali.test',
    'user4@idbaali.test',
    'user5@idbaali.test',
    'user6@idbaali.test',
    'user7@idbaali.test',
    'user8@idbaali.test',
    'user9@idbaali.test',
    'user10@idbaali.test',
];

$passwordPlain = 'Password123!';
$inserted = 0;
$stmt = $pdo->prepare('INSERT IGNORE INTO `user` (`email`, `roles`, `password`, `nom_utilisateur`, `pseudonyme`) VALUES (?, ?, ?, ?, ?)');
foreach ($emails as $email) {
    $hash = password_hash($passwordPlain, PASSWORD_BCRYPT);
    $baseName = strstr($email, '@', true) ?: 'user';
    $nomUtilisateur = $baseName;
    $pseudonyme = ucfirst($baseName);
    if ($stmt->execute([$email, json_encode(['ROLE_USER']), $hash, $nomUtilisateur, $pseudonyme])) {
        $inserted += $stmt->rowCount();
    }
}

// Crée ou met à jour un compte administrateur
$adminEmail = 'admin@idbaali.test';
$adminPassword = 'Admin1234!';
$adminHash = password_hash($adminPassword, PASSWORD_BCRYPT);
$adminRoles = json_encode(['ROLE_ADMIN']);
$adminNomUtilisateur = 'admin';
$adminPseudonyme = 'Administrateur';

$adminCheck = $pdo->prepare('SELECT id FROM `user` WHERE email = ? LIMIT 1');
$adminCheck->execute([$adminEmail]);
$adminExisting = $adminCheck->fetch(PDO::FETCH_ASSOC);
if ($adminExisting) {
    $adminUpdate = $pdo->prepare('UPDATE `user` SET roles = ?, password = ?, nom_utilisateur = ?, pseudonyme = ? WHERE id = ?');
    $adminUpdate->execute([$adminRoles, $adminHash, $adminNomUtilisateur, $adminPseudonyme, $adminExisting['id']]);
    echo "Admin account updated: $adminEmail\n";
} else {
    $adminInsert = $pdo->prepare('INSERT INTO `user` (`email`, `roles`, `password`, `nom_utilisateur`, `pseudonyme`) VALUES (?, ?, ?, ?, ?)');
    $adminInsert->execute([$adminEmail, $adminRoles, $adminHash, $adminNomUtilisateur, $adminPseudonyme]);
    echo "Admin account created: $adminEmail\n";
}

echo "Inserted $inserted fake users.\n";
