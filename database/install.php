<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

function runSqlFile(PDO $pdo, string $path): void
{
    $content = file_get_contents($path);
    if ($content === false) {
        throw new RuntimeException('Unable to read ' . basename($path));
    }

    $parts = preg_split('/;\s*\R/', $content) ?: [];
    foreach ($parts as $sql) {
        $sql = trim($sql);
        if ($sql === '') {
            continue;
        }
        $pdo->exec($sql);
    }
}

try {
    $pdo = db();

    runSqlFile($pdo, __DIR__ . '/schema.sql');
    runSqlFile($pdo, __DIR__ . '/seed.sql');

    $defaultPassHash = password_hash('Password123!', PASSWORD_BCRYPT);
    $seedUsers = [
        ['Admin User', 'admin@mansonchua.com', 'admin', '09170000001'],
        ['Manager User', 'manager@mansonchua.com', 'manager', '09170000002'],
        ['Worker User', 'worker@mansonchua.com', 'worker', '09170000003'],
        ['Demo Customer', 'customer@mansonchua.com', 'customer', '09170000004'],
    ];

    $upsertUser = $pdo->prepare('INSERT INTO users (name, email, password_hash, role, phone, is_active)
                                 VALUES (?, ?, ?, ?, ?, 1)
                                 ON DUPLICATE KEY UPDATE name=VALUES(name), role=VALUES(role), phone=VALUES(phone), is_active=1');
    foreach ($seedUsers as $u) {
        $upsertUser->execute([$u[0], $u[1], $defaultPassHash, $u[2], $u[3]]);
    }

    echo 'Backend database installed successfully for ' . DB_NAME . PHP_EOL;
    echo 'Default password for seeded users: Password123!' . PHP_EOL;
} catch (Throwable $e) {
    http_response_code(500);
    echo APP_DEBUG ? $e->getMessage() : 'Installation failed';
}
