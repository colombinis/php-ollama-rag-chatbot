<?php

namespace App\Services;

/**
 * OllamaClient — HTTP client for Ollama API.
 *
 * Vanilla PHP using curl directly — no framework, no Guzzle, no composer dependencies.
 */
class OllamaClient
{
    private string $baseUrl;
    private string $model;
    private string $embeddingModel;
    private bool $mock;
    private int $timeout;

    public function __construct()
    {
        $config = require __DIR__ . '/../../config/ollama.php';
        $this->baseUrl = $config['base_url'];
        $this->model = $config['model'];
        $this->embeddingModel = $config['embedding_model'];
        $this->mock = $config['mock']===true;
        $timeout = $config['timeout'] ?? 60;
        if (is_string($timeout)) {
            if (preg_match('/^(\d+)s$/i', trim($timeout), $m)) {
                $timeout = (int) $m[1];
            } else {
                $timeout = (int) $timeout;
            }
        }
        $this->timeout = (int) $timeout;
    }

    /**
     * Generate a chat completion
     */
    public function chat(array $messages, ?float $temperature = null, ?int $maxTokens = null): string
    {
        if ($this->mock) {
            return $this->mockChat($messages);
        }

        $payload = json_encode([
            'model' => $this->model,
            'messages' => $messages,
            'stream' => false,
            'options' => [
                'temperature' => $temperature ?? 0.7,
                'num_predict' => $maxTokens ?? 512,
            ]
        ]);

        $result = $this->call('/api/chat', $payload);
        return $result['message']['content'] ?? 'Sin respuesta';
    }

    /**
     * Generate an embedding vector for a text string
     * Returns a float array of dimensionality matching the model
     */
    public function embed(string $text): array
    {
        if ($this->mock) {
            return $this->mockEmbed($text);
        }

        $payload = json_encode([
            'model' => $this->embeddingModel,
            'prompt' => $text,
        ]);

        $result = $this->call('/api/embeddings', $payload);
        return $result['embedding'] ?? [];
    }

    /**
     * Check if Ollama is reachable
     */
    public function ping(): bool
    {
        if ($this->mock) return false;
        $ch = curl_init($this->baseUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 3,
            CURLOPT_NOBODY => true,
        ]);
        curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        
        return $httpCode >= 200 && $httpCode < 400;
    }

    private function call(string $endpoint, string $payload): array
    {
        $ch = curl_init($this->baseUrl . $endpoint);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_TIMEOUT => $this->timeout,
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        

        if ($httpCode !== 200) {
            throw new \RuntimeException("Ollama API error: HTTP $httpCode");
        }

        $data = json_decode($response, true);
        if (!$data) {
            throw new \RuntimeException("Ollama API returned invalid JSON");
        }

        return $data;
    }

    /**
     * Mock responses for demo without Ollama installed
     */
    private function mockChat(array $messages): string
    {
        $lastMsg = end($messages)['content'] ?? '';

        // Detect questions and return contextual answers
        if (stripos($lastMsg, 'laravel') !== false && stripos($lastMsg, 'ollama') !== false) {
            return "Para integrar Ollama con PHP, creá un service class que use curl para comunicarse con la API de Ollama (http://localhost:11434). Es un patrón simple: un cliente HTTP que envía mensajes y recibe respuestas del LLM. Podés reutilizarlo en cualquier proyecto PHP sin frameworks.";
        }
        if (stripos($lastMsg, 'rag') !== false || stripos($lastMsg, 'embedding') !== false || stripos($lastMsg, 'vectores') !== false) {
            return "RAG (Retrieval Augmented Generation) combina dos pasos: 1) Buscás fragmentos relevantes en tu base de conocimiento usando similitud coseno entre embeddings, y 2) Se los pasás como contexto al LLM junto con la pregunta del usuario. En PHP podés guardar los embeddings en SQLite con una columna BLOB, calcular la similitud en PHP y usar Ollama para las dos etapas (embedding + generación).";
        }
        if (stripos($lastMsg, 'php') !== false || stripos($lastMsg, '8') !== false) {
            return "PHP 8 trajo mejoras clave para trabajar con IA: named arguments, readonly properties, union types, y sobre todo Fibers para async. Aunque PHP no es el lenguaje más común para ML, es excelente como orquestador: recibís la request, llamás a Ollama/OpenAI, procesás el resultado y respondés. Especialmente en e-commerce (WooCommerce, Magento), donde ya tenés todo el dominio modelado en PHP.";
        }
        if (stripos($lastMsg, 'magento') !== false || stripos($lastMsg, 'adobe commerce') !== false) {
            return "En Magento 2 podés integrar IA mediante observers/plugins. Por ejemplo: un módulo que genera descripciones de productos con OpenAI u Ollama cuando se guarda un producto. Usás el evento `catalog_product_save_after`, llamás al LLM con los atributos del producto, y actualizás la descripción automáticamente. Es un caso de uso directo para e-commerce con IA.";
        }
        if (stripos($lastMsg, 'hola') !== false || stripos($lastMsg, 'qui') !== false || stripos($lastMsg, 'ayuda') !== false) {
            return "¡Hola! Soy un demo de RAG (Retrieval Augmented Generation) construido con PHP y Ollama. Mi base de conocimiento incluye documentación sobre PHP 8, Ollama, y aplicaciones de IA en e-commerce. Preguntame lo que quieras y te respondo con fuentes concretas. 🚀";
        }

        return "Buena pregunta. El concepto es similar a cuando consultás una base de datos relacional: definís tu modelo de datos (los documentos), los indexás en un vector store (como SQLite con embeddings), y después hacés queries semánticas en lugar de SQL. El retrieval encuentra los chunks más relevantes y se los pasa al LLM como contexto para generar una respuesta precisa y fundamentada.";
    }

    /**
     * Mock embedding — returns a deterministic pseudo-vector
     */
    private function mockEmbed(string $text): array
    {
        // Generate a deterministic pseudo-embedding based on text hash
        $hash = md5($text);
        $dimensions = 384; // nomic-embed-text dimensionality
        $vec = [];
        for ($i = 0; $i < $dimensions; $i++) {
            $vec[] = (hexdec($hash[$i % 32]) / 15) - 0.5;
        }
        return $vec;
    }
}
