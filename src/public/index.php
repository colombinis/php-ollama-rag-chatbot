<?php
/**
 * PHP + Ollama RAG Chatbot — Entry Point
 *
 * Single-file router for PHP built-in server.
 * Run: php -S localhost:8000 -t public
 *
 * For production, mount this behind Nginx/Caddy with proper FastCGI.
 * Para una demo rápida, el built-in server alcanza.
 */

require_once __DIR__ . '/../app/Helpers.php';
require_once __DIR__ . '/../app/Services/OllamaClient.php';
require_once __DIR__ . '/../app/Services/VectorStore.php';
require_once __DIR__ . '/../app/Services/RagService.php';

use App\Services\RagService;
use App\Services\OllamaClient;
use App\Services\VectorStore;

// --- Routing ---
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

// CORS headers for local development
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}

switch (true) {
    // API: Chat endpoint
    case $method === 'POST' && $uri === '/api/chat':
        handleChat();
        break;

    // API: Health check (Ollama status)
    case $method === 'GET' && $uri === '/api/health':
        handleHealth();
        break;

    // API: Speed test (Ollama vs llama.cpp)
    case $method === 'GET' && $uri === '/api/speed':
        handleSpeedTest();
        break;

    // API: Reset / re-ingest
    case $method === 'POST' && $uri === '/api/ingest':
        handleIngest();
        break;

    // UI: Reset page (triggers re-ingest)
    case $method === 'GET' && $uri === '/reset':
        handleReset();
        break;

    // UI: Main page
    case $method === 'GET' && ($uri === '/' || $uri === '/chat'):
        handleChatUI();
        break;

    // Static files
    default:
        http_response_code(404);
        echo json_encode(['error' => 'Not found']);
        break;
}

// --- Handlers ---

function handleChatUI(): void
{
    $ollama = new OllamaClient();
    $status = $ollama->ping() ? 'online' : 'offline';
    
    // Simple PHP templating
    $view = file_get_contents(__DIR__ . '/../resources/views/chat.php');
    // Replace template variables
    $view = str_replace(
        ['<?= $status ?>', '<?php $status = $ollamaStatus ?? \'checking\'; ?>'],
        [$status, ''],
        $view
    );
    $view = str_replace(
        '<?= $status === \'online\' ? \'Connected\' : ($status === \'checking\' ? \'Checking...\' : \'Offline (Mock Mode)\') ?>',
        $status === 'online' ? '✅ Connected' : '🔌 Mock Mode (no Ollama)',
        $view
    );
    
    echo $view;
}

function handleChat(): void
{
    header('Content-Type: application/json');
    
    $input = json_decode(file_get_contents('php://input'), true);
    $question = trim($input['question'] ?? '');
    
    if (empty($question)) {
        http_response_code(400);
        echo json_encode(['error' => 'Question is required']);
        return;
    }
    
    try {
        $rag = new RagService();
        $result = $rag->ask($question);
        echo json_encode($result);
    } catch (\Throwable $e) {
        http_response_code(500);
        echo json_encode([
            'error' => $e->getMessage(),
            'answer' => 'Lo siento, ocurrió un error al procesar tu consulta.',
            'sources' => [],
        ]);
    }
}

function handleHealth(): void
{
    header('Content-Type: application/json');
    $ollama = new OllamaClient();
    $vectorStore = new VectorStore();
    
    echo json_encode([
        'ollama' => $ollama->ping() ? 'online' : 'offline',
        'documents' => $vectorStore->hasDocuments(),
        'mock_mode' => !$ollama->ping(),
        'php_version' => PHP_VERSION,
    ]);
}

function handleIngest(): void
{
    header('Content-Type: application/json');
    try {
        ob_start();
        require __DIR__ . '/../ingest.php';
        $output = ob_get_clean();
        echo json_encode(['success' => true, 'output' => $output]);
    } catch (\Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

function handleReset(): void
{
    // Re-ingest and redirect
    try {
        require __DIR__ . '/../ingest.php';
    } catch (\Throwable $e) {
        // Silently fail
    }
    header('Location: /');
    exit;
}

function handleSpeedTest(): void
{
    header('Content-Type: application/json');

    $services = [
        'ollama' => 'http://localhost:11434/v1/chat/completions',
        'llamacpp' => 'http://localhost:8080/v1/chat/completions',
    ];

    $payload = json_encode([
        'model' => 'llama3.2',
        'messages' => [['role' => 'user', 'content' => 'porque el cielo es azul?']],
        'max_tokens' => 128,
    ]);

    $iterations = 3;
    $results = [];

    foreach ($services as $name => $url) {
        $results[$name] = benchmarkService($url, $payload, $iterations);
    }

    $ollamaAvg = $results['ollama']['avg_time_ms'];
    $llamacppAvg = $results['llamacpp']['avg_time_ms'];
    $ollamaSuccess = $results['ollama']['success'];
    $llamacppSuccess = $results['llamacpp']['success'];

    $winner = 'none';
    $speedup = 'N/A';

    if ($ollamaSuccess > 0 && $llamacppSuccess > 0) {
        if ($ollamaAvg < $llamacppAvg) {
            $winner = 'ollama';
            $speedup = round($llamacppAvg / $ollamaAvg, 2) . 'x';
        } elseif ($llamacppAvg < $ollamaAvg) {
            $winner = 'llamacpp';
            $speedup = round($ollamaAvg / $llamacppAvg, 2) . 'x';
        }
    } elseif ($ollamaSuccess > 0) {
        $winner = 'ollama';
    } elseif ($llamacppSuccess > 0) {
        $winner = 'llamacpp';
    }

    echo json_encode([
        'results' => $results,
        'winner' => $winner,
        'speedup' => $speedup,
        'iterations' => $iterations,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}

function benchmarkService(string $url, string $payload, int $iterations): array
{
    $times = [];
    $responses = [];
    $errors = [];
    $resources = [];

    for ($i = 0; $i < $iterations; $i++) {
        $startMemory = memory_get_usage(true);
        $startCpu = getrusage();
        $startTime = microtime(true);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_TIMEOUT => 120,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        $curlErrno = curl_errno($ch);

        $endTime = microtime(true);
        $endMemory = memory_get_usage(true);
        $endCpu = getrusage();

        $timeMs = round(($endTime - $startTime) * 1000, 2);
        $times[] = $timeMs;

        $cpuUser = ($endCpu['ru_utime.tv_sec'] ?? 0) + ($endCpu['ru_utime.tv_usec'] ?? 0) / 1000000
                 - ($startCpu['ru_utime.tv_sec'] ?? 0) - ($startCpu['ru_utime.tv_usec'] ?? 0) / 1000000;
        $cpuSystem = ($endCpu['ru_stime.tv_sec'] ?? 0) + ($endCpu['ru_stime.tv_usec'] ?? 0) / 1000000
                   - ($startCpu['ru_stime.tv_sec'] ?? 0) - ($startCpu['ru_stime.tv_usec'] ?? 0) / 1000000;

        $resources[] = [
            'memory_bytes' => $endMemory - $startMemory,
            'cpu_user_sec' => round($cpuUser, 4),
            'cpu_system_sec' => round($cpuSystem, 4),
        ];

        if ($curlErrno) {
            $errors[] = "cURL error ($curlErrno): $curlError";
            $responses[] = null;
        } elseif ($httpCode !== 200) {
            $errors[] = "HTTP $httpCode";
            $responses[] = null;
        } else {
            $errors[] = null;
            $decoded = json_decode($response, true);
            $content = $decoded['choices'][0]['message']['content'] ?? $response;
            $responses[] = mb_substr($content, 0, 200);
        }
    }

    $validTimes = array_filter($times, fn($t) => $t > 0 && !is_null($responses[array_search($t, $times)]));
    $avgTime = count($validTimes) > 0 ? round(array_sum($validTimes) / count($validTimes), 2) : 0;
    $successCount = count(array_filter($errors, fn($e) => $e === null));

    return [
        'avg_time_ms' => $avgTime,
        'min_time_ms' => count($validTimes) > 0 ? round(min($validTimes), 2) : 0,
        'max_time_ms' => count($validTimes) > 0 ? round(max($validTimes), 2) : 0,
        'success' => $successCount,
        'failed' => $iterations - $successCount,
        'iterations' => array_map(fn($i) => [
            'time_ms' => $times[$i],
            'response_preview' => $responses[$i],
            'error' => $errors[$i],
            'resources' => $resources[$i],
        ], range(0, $iterations - 1)),
    ];
}
