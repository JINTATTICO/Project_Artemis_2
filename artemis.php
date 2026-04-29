<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use MongoDB\BSON\ObjectId;
use MongoDB\Driver\Exception\InvalidArgumentException;

header('Content-Type: application/json; charset=utf-8');

if (!extension_loaded('mongodb')) {
    sendJson([
        'error' => 'Estensione PHP MongoDB non abilitata.',
        'details' => 'Installa e abilita ext-mongodb nel php.ini, poi riavvia il server PHP.',
    ], 500);
}

$client = new MongoDB\Client(getenv('MONGODB_URI') ?: 'mongodb://localhost:27017');
$collection = $client->artemis->artemis_crew;

$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '';
$scriptName = $_SERVER['SCRIPT_NAME'];
$basePath = rtrim(dirname($scriptName), '/\\');
$route = $path;

if (str_starts_with($route, $basePath)) {
    $route = substr($route, strlen($basePath));
}

$route = '/' . trim($route, '/');
$segments = array_values(array_filter(explode('/', trim($route, '/'))));

try {
    if ($method === 'POST' && $segments === ['artemis.php']) {
        createCrewMember($collection);
    }

    if ($method === 'GET' && $segments === ['artemis.php']) {
        listCrewMembers($collection);
    }

    if (
        $method === 'POST'
        && count($segments) === 3
        && $segments[0] === 'artemis.php'
        && $segments[2] === 'portrait'
    ) {
        uploadPortrait($collection, $segments[1]);
    }

    if ($method === 'DELETE' && count($segments) === 2 && $segments[0] === 'artemis.php') {
        deleteCrewMember($collection, $segments[1]);
    }

    sendJson(['error' => 'Endpoint non trovato.'], 404);
} catch (InvalidArgumentException) {
    sendJson(['error' => 'ID astronauta non valido.'], 400);
} catch (Throwable $exception) {
    sendJson(['error' => 'Errore interno del server.'], 500);
}

function createCrewMember(MongoDB\Collection $collection): void
{
    $payload = json_decode(file_get_contents('php://input'), true);

    if (!is_array($payload)) {
        sendJson(['error' => 'Payload JSON non valido.'], 400);
    }

    $name = trim((string) ($payload['name'] ?? ''));
    $role = trim((string) ($payload['role'] ?? ''));
    $agency = trim((string) ($payload['agency'] ?? ''));

    if ($name === '' || $role === '' || $agency === '') {
        sendJson(['error' => 'I campi name, role e agency sono obbligatori.'], 400);
    }

    $result = $collection->insertOne([
        'name' => $name,
        'role' => $role,
        'agency' => $agency,
        'status' => 'In addestramento',
    ]);

    sendJson([
        'message' => 'Membro equipaggio creato con successo.',
        'id' => (string) $result->getInsertedId(),
    ], 201);
}

function listCrewMembers(MongoDB\Collection $collection): void
{
    $members = [];

    foreach ($collection->find() as $member) {
        $member['_id'] = (string) $member['_id'];
        $members[] = $member;
    }

    sendJson($members);
}

function uploadPortrait(MongoDB\Collection $collection, string $astronautId): void
{
    if (!isset($_FILES['image']) || !is_array($_FILES['image'])) {
        sendJson(['error' => 'Nessun file inviato nel campo image.'], 400);
    }

    $image = $_FILES['image'];

    if ($image['error'] !== UPLOAD_ERR_OK) {
        sendJson(['error' => 'Errore durante il caricamento del file.'], 400);
    }

    if (!is_uploaded_file($image['tmp_name'])) {
        sendJson(['error' => 'Upload non valido.'], 400);
    }

    $mimeType = mime_content_type($image['tmp_name']);

    if ($mimeType === false || !str_starts_with($mimeType, 'image/')) {
        sendJson(['error' => 'Il file caricato deve essere un\'immagine.'], 400);
    }

    $extension = strtolower(pathinfo((string) $image['name'], PATHINFO_EXTENSION));
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    if (!in_array($extension, $allowedExtensions, true)) {
        $extension = match ($mimeType) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            default => 'jpg',
        };
    }

    $uploadDirectory = __DIR__ . '/uploads';

    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true)) {
        sendJson(['error' => 'Impossibile creare la cartella uploads.'], 500);
    }

    $fileName = sprintf('%s.%s', bin2hex(random_bytes(16)), $extension);
    $relativePath = 'uploads/' . $fileName;
    $destination = $uploadDirectory . '/' . $fileName;

    if (!move_uploaded_file($image['tmp_name'], $destination)) {
        sendJson(['error' => 'Impossibile salvare il file caricato.'], 500);
    }

    $result = $collection->updateOne(
        ['_id' => new ObjectId($astronautId)],
        ['$set' => ['image_path' => $relativePath]]
    );

    if ($result->getMatchedCount() === 0) {
        unlink($destination);
        sendJson(['error' => 'Astronauta non trovato.'], 404);
    }

    sendJson([
        'message' => 'Ritratto ufficiale caricato con successo.',
        'image_path' => $relativePath,
    ]);
}

function deleteCrewMember(MongoDB\Collection $collection, string $astronautId): void
{
    $member = $collection->findOne(['_id' => new ObjectId($astronautId)]);

    if ($member === null) {
        sendJson(['error' => 'Astronauta non trovato.'], 404);
    }

    if (isset($member['image_path']) && is_string($member['image_path'])) {
        $filePath = __DIR__ . '/' . $member['image_path'];

        if (is_file($filePath)) {
            unlink($filePath);
        }
    }

    $collection->deleteOne(['_id' => new ObjectId($astronautId)]);

    sendJson(['message' => 'Membro equipaggio eliminato con successo.']);
}

function sendJson(mixed $data, int $statusCode = 200): never
{
    http_response_code($statusCode);
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}
