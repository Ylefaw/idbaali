<?php
/**
 * Generate fake reservations for all users over the next 3 months.
 * Usage: php bin/generate_fake_reservations.php
 */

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

// Fetch all user IDs
$usersStmt = $pdo->query('SELECT id, email FROM `user`');
$users = $usersStmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($users)) {
    echo "No users found. Run insert_fake_users.php first.\n";
    exit(1);
}

echo "Found " . count($users) . " users.\n";

// Reservation types and motifs
$types = ['événements', 'clients'];
$motifs = [
    'Création de site vitrine',
    'Refonte d\'identité visuelle',
    'Organisation de séminaire',
    'Campagne marketing digital',
    'Développement d\'application mobile',
    'Consultation stratégie digitale',
    'Audit SEO complet',
    'Design de logo et charte graphique',
    'Formation réseaux sociaux',
    'Shooting photo professionnel',
    'Réalisation de vidéo promotionnelle',
    'Mise en place CRM',
];

$prenoms = ['Jean', 'Marie', 'Pierre', 'Sophie', 'Lucas', 'Emma', 'Thomas', 'Julie', 'Nicolas', 'Léa', 'Antoine', 'Camille'];
$noms = ['Dupont', 'Martin', 'Bernard', 'Petit', 'Durand', 'Moreau', 'Laurent', 'Simon', 'Michel', 'Lefebvre', 'Leroy', 'Roux'];

$durees = [30, 60, 90, 120, 150, 180]; // minutes
$statuts = ['attente_admin', 'confirme', 'confirme', 'confirme']; // bias towards confirmed

$now = new DateTime();
$endDate = (clone $now)->modify('+3 months');

// Collect all existing reservations to avoid conflicts
$existingStmt = $pdo->query('SELECT horaire, duree FROM rendezvous');
$existing = $existingStmt->fetchAll(PDO::FETCH_ASSOC);

$occupiedSlots = [];
foreach ($existing as $ex) {
    $start = strtotime($ex['horaire']);
    $dur = isset($ex['duree']) && $ex['duree'] > 0 ? (int)$ex['duree'] : 60;
    $end = $start + $dur * 60;
    $occupiedSlots[] = ['start' => $start, 'end' => $end];
}

function isSlotFree(array $occupiedSlots, int $startTs, int $endTs): bool {
    foreach ($occupiedSlots as $slot) {
        if ($startTs < $slot['end'] && $endTs > $slot['start']) {
            return false;
        }
    }
    return true;
}

$insertStmt = $pdo->prepare(
    'INSERT INTO rendezvous (horaire, nom, prenom, type_rendezvous, motif, confirmation, user_id, duree, statut, code_validation, motif_refus) 
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, NULL)'
);

$inserted = 0;
$perUser = 4; // reservations per user

foreach ($users as $usr) {
    $userId = $usr['id'];
    
    for ($i = 0; $i < $perUser; $i++) {
        $maxAttempts = 50;
        $attempt = 0;
        
        while ($attempt < $maxAttempts) {
            $attempt++;
            
            // Random day in next 3 months (skip weekends)
            $daysAhead = rand(1, 89);
            $date = (clone $now)->modify("+{$daysAhead} days");
            $dayOfWeek = (int)$date->format('N');
            
            if ($dayOfWeek >= 6) { // Skip Saturday/Sunday
                continue;
            }
            
            // Random hour between 8h and 15h (so a 3h slot can fit before 18h)
            $hour = rand(8, 15);
            $minute = rand(0, 1) * 30; // 0 or 30
            
            $duree = $durees[array_rand($durees)];
            
            // Make sure end time doesn't exceed 18:00
            $startMinutes = $hour * 60 + $minute;
            $endMinutes = $startMinutes + $duree;
            if ($endMinutes > 18 * 60) {
                continue;
            }
            
            $date->setTime($hour, $minute, 0);
            $startTs = $date->getTimestamp();
            $endTs = $startTs + $duree * 60;
            
            if (isSlotFree($occupiedSlots, $startTs, $endTs)) {
                $statut = $statuts[array_rand($statuts)];
                $confirmation = ($statut === 'confirme') ? 1 : 0;
                
                $prenom = $prenoms[array_rand($prenoms)];
                $nom = $noms[array_rand($noms)];
                $type = $types[array_rand($types)];
                $motif = $motifs[array_rand($motifs)];
                
                $insertStmt->execute([
                    $date->format('Y-m-d H:i:s'),
                    $nom,
                    $prenom,
                    $type,
                    $motif,
                    $confirmation,
                    $userId,
                    $duree,
                    $statut,
                ]);
                
                $occupiedSlots[] = ['start' => $startTs, 'end' => $endTs];
                $inserted++;
                break;
            }
        }
    }
}

echo "Inserted $inserted fake reservations across " . count($users) . " users.\n";
