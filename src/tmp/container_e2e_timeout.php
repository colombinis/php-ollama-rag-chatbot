<?php
require_once __DIR__ . '/../app/Helpers.php';
require_once __DIR__ . '/../app/Services/OllamaClient.php';

// Force small timeout for test
putenv('OLLAMA_CLIENT_TIMEOUT=3s');
$_SERVER['OLLAMA_CLIENT_TIMEOUT'] = '3s';

$client = new \App\Services\OllamaClient();
$ref = new ReflectionClass($client);

// Override baseUrl to point to a slow endpoint
$baseProp = $ref->getProperty('baseUrl');
$baseProp->setAccessible(true);
$baseProp->setValue($client, 'https://httpbin.org');

// Ensure timeout property is set to 3
$timeoutProp = $ref->getProperty('timeout');
$timeoutProp->setAccessible(true);
$timeoutProp->setValue($client, 3);

// Invoke private call() with endpoint '/'
$call = $ref->getMethod('call');
$call->setAccessible(true);

try {
    $t0 = microtime(true);
    $call->invoke($client, '/delay/10', '{}');
    $t = microtime(true) - $t0;
    echo "call succeeded unexpectedly (elapsed: {$t}s)\n";
} catch (\Exception $e) {
    $t = microtime(true) - $t0;
    echo "error: " . $e->getMessage() . PHP_EOL;
    echo "elapsed: " . round($t, 2) . "s" . PHP_EOL;
}
