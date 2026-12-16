<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

require_once __DIR__ . '/../classes/Chatbot.php';

$chatbot = new Chatbot();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $provider = $chatbot->getProvider();
    $providerNames = [
        'gemini' => 'Gemini AI',
        'ollama' => 'Ollama (Local)',
        'openrouter' => 'OpenRouter',
        'smart' => 'Smart Mode',
    ];
    echo json_encode([
        'success' => true,
        'provider' => $provider,
        'provider_name' => $providerNames[$provider] ?? $provider,
        'message' => 'Chatbot API is running',
    ]);
    exit;
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $message = $input['message'] ?? '';

    if (empty(trim($message))) {
        echo json_encode(['success' => false, 'response' => 'Please enter a message.']);
        exit;
    }

    if (strlen($message) > 500) {
        $message = substr($message, 0, 500);
    }

    $response = (strtolower(trim($message)) === 'help')
        ? $chatbot->getHelpMessage()
        : $chatbot->getResponse($message);

    echo json_encode([
        'success' => true,
        'response' => $response,
        'provider' => $chatbot->getProvider(),
    ]);
    exit;
}

echo json_encode(['success' => true, 'message' => 'Chatbot API is running']);
