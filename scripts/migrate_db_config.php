<?php

$root = dirname(__DIR__);
$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
);

$patterns = [
    '/\/\/ Database configuration\s*\R\$dbHost\s*=\s*"[^"]+";\s*\R\$dbUsername\s*=\s*"[^"]+";\s*\R\$dbPassword\s*=\s*"[^"]*";\s*\R\$dbName\s*=\s*"[^"]+";\s*\R\s*\/\/ Create connection and select DB\s*\R\$db\s*=\s*new mysqli\(\$dbHost, \$dbUsername, \$dbPassword, \$dbName\);\s*\R\s*if \(\$db->connect_error\) \{\s*\R\s*die\("Unable to connect database: " \. \$db->connect_error\);\s*\R\s*\}\s*\R?/s',
    '/\/\/ Database configuration\s*\R\$dbHost\s*=\s*"[^"]+";\s*\R\$dbUsername\s*=\s*"[^"]+";\s*\R\$dbPassword\s*=\s*"[^"]*";\s*\R\$dbName\s*=\s*"[^"]+";\s*\R\s*\/\/ Create connection and select DB\s*\R\$db\s*=\s*new mysqli\(\$dbHost, \$dbUsername, \$dbPassword, \$dbName\);\s*\R\s*if \(\$db->connect_error\) \{\s*\R\s*die\("Unable to connect database: " \. \$db->connect_error\);\s*\R\s*\}\s*\R\s*\/\/PDO Connection\s*\Rtry \{\s*\R\s*\$pdo\s*=\s*new PDO\("mysql:host=\$dbHost;dbname=\$dbName", \$dbUsername, \$dbPassword\);\s*\R\s*\$pdo->setAttribute\(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION\);\s*\R\s*\/\/echo "Connected successfully";\s*\R\}\s*\Rcatch\(PDOException \$e\)\{\s*\R\s*\/\/echo "Connection failed: " \. \$e->getMessage\(\);\s*\R\}\s*\R?/s',
    '/\/\/Establish a database connection using PDO\s*\R\s*\$dsn\s*=\s*\'mysql:host=[^\']+;dbname=[^\']+\';\s*\R\s*\$username\s*=\s*\'[^\']+\';\s*\R\s*\$password\s*=\s*\'[^\']*\';\s*\R\s*\R\s*try \{\s*\R\s*\$pdo\s*=\s*new PDO\(\$dsn, \$username, \$password\);\s*\R\s*\$pdo->setAttribute\(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION\);\s*\R\} catch \(PDOException \$e\) \{\s*\R\s*die\("Database connection failed: " \. \$e->getMessage\(\)\);\s*\R\}\s*\R?/s',
    '/\$pdo\s*=\s*new PDO\("mysql:host=[^"]+;dbname=[^"]+;charset=utf8", "[^"]+", "[^"]*"\);\s*\R?/s',
    '/\$pdo\s*=\s*new PDO\("mysql:host=[^"]+;dbname=[^"]+", "[^"]+", "[^"]*"\);\s*\R?/s',
    '/\$db\s*=\s*new mysqli\("[^"]+", "[^"]+", "[^"]*", "[^"]+"\);\s*\R?/s',
];

$updated = [];

foreach ($iterator as $file) {
    if ($file->getExtension() !== 'php') {
        continue;
    }

    $path = $file->getPathname();
    if (str_contains($path, DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR)) {
        continue;
    }
    if (str_contains($path, DIRECTORY_SEPARATOR . 'dev' . DIRECTORY_SEPARATOR)) {
        continue;
    }
    if (basename($path) === basename(__FILE__)) {
        continue;
    }

    $contents = file_get_contents($path);
    $original = $contents;

    $includePath = str_starts_with($path, $root . '/routes_fetch/')
        ? "require_once __DIR__ . '/../includes/config.php';\n\n"
        : "require_once __DIR__ . '/includes/config.php';\n\n";

    foreach ($patterns as $pattern) {
        $contents = preg_replace($pattern, $includePath, $contents, 1);
    }

    if ($contents !== $original) {
        file_put_contents($path, $contents);
        $updated[] = substr($path, strlen($root) + 1);
    }
}

foreach ($updated as $path) {
    echo $path, PHP_EOL;
}
