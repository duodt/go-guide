<?php
require_once __DIR__ . '/../includes/config.php';

$query = $_GET['q'] ?? '';
$query = trim($query);
$rand = bin2hex(random_bytes(16)); // 32-char random string

$results = [];

if ($query !== '') {
    // ROUTES
    $stmt = $pdo->prepare("SELECT id, name, preview_image FROM routes WHERE enabled = 1 AND name LIKE ? LIMIT 5");
    $stmt->execute(["%$query%"]);
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $results[] = [
            'label' => $row['name'],
            'type' => 'Route',
            'image' => $row['preview_image'] ?: 'default_route.jpg',
            'url' => "route.php?ID={$row['id']}&Random=$rand"
        ];
    }

    // COMPANIES
    $stmt2 = $pdo->prepare("SELECT id, company_name, logo FROM companies WHERE sales_status = 5 AND company_name LIKE ? LIMIT 5");
    $stmt2->execute(["%$query%"]);
    while ($row = $stmt2->fetch(PDO::FETCH_ASSOC)) {
        $results[] = [
            'label' => $row['company_name'],
            'type' => 'Business',
            'image' => $row['logo'] ?: 'default_company.jpg',
            'url' => "company.php?ID={$row['id']}&Random=$rand"
        ];
    }
}

header('Content-Type: application/json');
echo json_encode($results);
?>
