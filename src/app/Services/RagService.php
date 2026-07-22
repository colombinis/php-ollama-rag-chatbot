<?php

namespace App\Services;

/**
 * RagService — Orchestrates the Retrieval Augmented Generation flow.
 *
 * 1. Embed the user's question
 * 2. Retrieve relevant document chunks from VectorStore
 * 3. Build prompt with context + question
 * 4. Send to Ollama for generation
 *
 * Pattern: In Laravel, esto sería un Service class inyectado via container.
 * Vanilla PHP: se instancia directamente en el constructor.
 */
class RagService
{
    private OllamaClient $ollama;
    private VectorStore $vectorStore;

    public function __construct()
    {
        $this->ollama = new OllamaClient();
        $this->vectorStore = new VectorStore();
    }

    /**
     * Run the full RAG pipeline: query → embed → retrieve → generate
     *
     * @return array ['answer' => string, 'sources' => string[], 'score' => float]
     */
    public function ask(string $question): array
    {
        // 1. Embed the question
        $queryEmbedding = $this->ollama->embed($question);

        // 2. Retrieve relevant chunks
        $chunks = $this->vectorStore->search($queryEmbedding, 3);

        if (empty($chunks)) {
            // Fallback: no documents ingested yet
            return [
                'answer' => $this->ollama->chat([
                    ['role' => 'system', 'content' => 'Eres un asistente experto en PHP, Ollama y e-commerce con IA.'],
                    ['role' => 'user', 'content' => $question],
                ]),
                'sources' => [],
                'score' => 0,
            ];
        }

        // 3. Build context from retrieved chunks
        $context = implode("\n\n---\n\n", array_map(
            fn($c) => "[{$c['title']}]: {$c['content']}",
            $chunks
        ));

        $sources = array_unique(array_map(fn($c) => $c['title'], $chunks));

        // 4. Generate answer with context
        $systemPrompt = <<<PROMPT
Eres un asistente técnico experto en PHP, Ollama y e-commerce con inteligencia artificial.
Usa SOLO la información del contexto provisto para responder. Si no encontrás la respuesta en el contexto, decí que no tenés esa información en tu base de conocimiento.

Contexto disponible:
{$context}

Respondé en español, claro y conciso. Incluí referencias a las fuentes cuando sea relevante.
PROMPT;

        $answer = $this->ollama->chat([
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $question],
        ]);

        return [
            'answer' => $answer,
            'sources' => array_values($sources),
            'score' => round($chunks[0]['score'] ?? 0, 4),
        ];
    }
}
