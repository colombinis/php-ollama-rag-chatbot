<?php
require_once __DIR__ . '/../app/Helpers.php';
require_once __DIR__ . '/../app/Services/OllamaClient.php';
putenv('OLLAMA_CLIENT_TIMEOUT=' . ($_SERVER['OLLAMA_CLIENT_TIMEOUT'] ?? getenv('OLLAMA_CLIENT_TIMEOUT') ?? ''));
$_SERVER['OLLAMA_CLIENT_TIMEOUT'] = $_SERVER['OLLAMA_CLIENT_TIMEOUT'] ?? getenv('OLLAMA_CLIENT_TIMEOUT') ?? '';
$client = new \App\Services\OllamaClient();
$ref = new ReflectionClass($client);
$prop = $ref->getProperty('timeout');
$prop->setAccessible(true);
echo "Parsed timeout: " . $prop->getValue($client) . PHP_EOL;
