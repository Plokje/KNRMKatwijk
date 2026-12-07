<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$bestand = __DIR__ . '/agenda-data.json';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!file_exists($bestand)) {
        file_put_contents($bestand, json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
    }
    $inhoud = file_get_contents($bestand);
    if ($inhoud === false || trim($inhoud) === '') {
        echo '[]';
        exit;
    }
    $decoded = json_decode($inhoud, true);
    if (!is_array($decoded)) {
        http_response_code(500);
        echo json_encode(['error' => 'Corrupt JSON-databestand op server.']);
        exit;
    }
    echo json_encode($decoded, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ruweData = file_get_contents('php://input');
    $decoded = json_decode($ruweData, true);

    if (!is_array($decoded)) {
        http_response_code(400);
        echo json_encode(['error' => 'Ongeldige JSON-data ontvangen.']);
        exit;
    }

    $opgeschoond = [];
    foreach ($decoded as $item) {
        if (!is_array($item)) continue;
        $opgeschoond[] = [
            'id'          => isset($item['id']) ? (string)$item['id'] : uniqid('ev_', true),
            'date'        => isset($item['date']) ? (string)$item['date'] : '',
            'description' => isset($item['description']) ? (string)$item['description'] : '',
            'startTime'   => isset($item['startTime']) ? (string)$item['startTime'] : '',
            'endTime'     => isset($item['endTime']) ? (string)$item['endTime'] : '',
            'location'    => isset($item['location']) ? (string)$item['location'] : '',
            'note'        => isset($item['note']) ? (string)$item['note'] : '',
        ];
    }

    $jsonUitvoer = json_encode($opgeschoond, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    $resultaat = file_put_contents($bestand, $jsonUitvoer, LOCK_EX);

    if ($resultaat === false) {
        http_response_code(500);
        echo json_encode(['error' => 'Kon agenda-data.json niet wegschrijven. Controleer maprechten.']);
        exit;
    }

    echo json_encode(['status' => 'ok', 'count' => count($opgeschoond)], JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Methode niet toegestaan.']);
