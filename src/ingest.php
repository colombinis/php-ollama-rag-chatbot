<?php

/**
 * Ingest script — CLI para ingerir documentos en el Vector Store
 *
 * Uso: php ingest.php
 *
 * Lee todos los archivos .md de knowledge-base/, los fragmenta en chunks,
 * genera embeddings via Ollama (o mock), y los almacena en SQLite.
 */

require_once __DIR__ . '/app/Helpers.php';
require_once __DIR__ . '/app/Services/OllamaClient.php';
require_once __DIR__ . '/app/Services/VectorStore.php';

use App\Services\OllamaClient;
use App\Services\VectorStore;

echo "🧠 PHP + Ollama RAG — Ingestor de documentos\n";
echo "=================================================\n\n";

$ollama = new OllamaClient();
$vectorStore = new VectorStore();

// Clear existing documents
$vectorStore->clear();
echo "✓ Base de conocimiento limpiada\n";

// Get all markdown files in knowledge-base directory
$kbDir = __DIR__ . '/knowledge-base';
$files = glob($kbDir . '/*.md');

if (empty($files)) {
    echo "❌ No se encontraron documentos en knowledge-base/\n";
    exit(1);
}

$totalChunks = 0;

foreach ($files as $filePath) {
    $title = basename($filePath, '.md');
    $content = file_get_contents($filePath);
    
    echo "📄 Procesando: {$title}...\n";
    
    // Simple chunking: split by heading (## or ###)
    $sections = preg_split('/^#{2,3}\s+/m', $content, -1, PREG_SPLIT_NO_EMPTY);
    
    foreach ($sections as $index => $section) {
        $section = trim($section);
        if (empty($section) || strlen($section) < 30) continue;
        
        echo "   → Chunk {$index}: " . substr($section, 0, 60) . "...\n";
        
        // Generate embedding
        echo "     ⏳ Generando embedding... ";
        $embedding = $ollama->embed($section);
        echo "✓ (" . count($embedding) . " dimensiones)\n";
        
        // Store
        $vectorStore->storeChunk($title, $index, $section, $embedding);
        $totalChunks++;
    }
}

echo "\n✅ Ingesta completada: {$totalChunks} chunks almacenados\n";
echo "📚 Fuentes disponibles:\n";
foreach ($vectorStore->getSources() as $source) {
    $count = 0; // We lost count after loop, skip
    echo "   • {$source}\n";
}
