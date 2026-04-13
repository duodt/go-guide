<?php

require_once __DIR__ . '/includes/config.php';

// generate_freewalk_description.php

header('Content-Type: application/json');

// Validate token
$token = $_GET['Token'] ?? '';
if (!$token) {
    echo json_encode(['error' => 'Missing token']);
    exit;
}

// DB connection
$db = goguide_db();
if ($db->connect_error) {
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

// Get walked points
$stmt = $db->prepare("SELECT lat, lng, elevation FROM user_freewalk_tracking WHERE route_token = ? ORDER BY timestamp ASC");
$stmt->bind_param("s", $token);
$stmt->execute();
$result = $stmt->get_result();

$coordinates = [];
while ($row = $result->fetch_assoc()) {
    $coordinates[] = [
        'lat' => (float)$row['lat'],
        'lng' => (float)$row['lng'],
        'elevation' => (float)$row['elevation']
    ];
}

if (count($coordinates) < 2) {
    echo json_encode(['error' => 'Not enough data to generate description']);
    exit;
}

$start = $coordinates[0];
$end = $coordinates[count($coordinates) - 1];
$mid = $coordinates[(int)(count($coordinates)/2)];

function reverseGeocodeShort($lat, $lng) {
    $accessToken = MAPBOX_TOKEN;
    $url = "https://api.mapbox.com/geocoding/v5/mapbox.places/{$lng},{$lat}.json?access_token={$accessToken}&limit=1";

    $response = @file_get_contents($url);
    if (!$response) return null;

    $data = json_decode($response, true);
    if (!empty($data['features'][0]['context'])) {
        $context = $data['features'][0]['context'];
        $parts = [];
        foreach ($context as $item) {
            if (isset($item['text'])) {
                $parts[] = $item['text'];
            }
        }
        return implode(', ', array_slice($parts, 0, 2));
    } elseif (!empty($data['features'][0]['text'])) {
        return $data['features'][0]['text'];
    }
    return null;
}

$startPlace = reverseGeocodeShort($start['lat'], $start['lng']) ?? "the starting point";
$midPlace = reverseGeocodeShort($mid['lat'], $mid['lng']) ?? "the middle of the walk";
$endPlace = reverseGeocodeShort($end['lat'], $end['lng']) ?? "the finish point";

// Prepare coordinates list for AI context (every 10th point)
$trackPoints = array_filter($coordinates, function($v, $i) {
    return $i % 10 === 0;
}, ARRAY_FILTER_USE_BOTH);
$trackString = "";
foreach ($trackPoints as $point) {
    $trackString .= "{$point['lat']},{$point['lng']}\n";
}

// AI prompt
$systemPrompt = "You are a walking route expert. provide a simple route name for this route based on facts and it's location";

$userPrompt = "Route starts near {$startPlace}, passes through {$midPlace}, and ends near {$endPlace}. Coordinates sampled from the route:\n{$trackString}\nBased only on this, give me a realistic name for the route";

$openaiApiKey = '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';

$ch = curl_init('https://api.openai.com/v1/chat/completions');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . $openaiApiKey
]);

$payload = [
'model' => 'gpt-3.5-turbo',
    'messages' => [
        ['role' => 'system', 'content' => $systemPrompt],
        ['role' => 'user', 'content' => $userPrompt]
    ],
    'temperature' => 0.7,
    'max_tokens' => 250
];

curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
$response = curl_exec($ch);
curl_close($ch);

$data = json_decode($response, true);
if (!empty($data['choices'][0]['message']['content'])) {
    $routeName = trim($data['choices'][0]['message']['content']);
    echo json_encode(['name' => $routeName]);
} else {
    echo json_encode(['error' => 'AI response failed']);
}
exit;


