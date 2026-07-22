<?php

namespace App\Services;

/**
 * VectorStore — SQLite-based vector storage with cosine similarity search.
 *
 * Stores document chunks with their embeddings for semantic retrieval.
 * Architecture simple: cada chunk tiene su embedding serializado como JSON.
 */
class VectorStore
{
    private \PDO $db;

    public function __construct(string $dbPath = null)
    {
        $dbPath = $dbPath ?? __DIR__ . '/../../database/vectors.sqlite';
        $this->db = new \PDO("sqlite:$dbPath");
        $this->db->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        $this->initSchema();
    }

    private function initSchema(): void
    {
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS documents (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                title TEXT NOT NULL,
                chunk_index INTEGER NOT NULL,
                content TEXT NOT NULL,
                embedding TEXT NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );
            CREATE INDEX IF NOT EXISTS idx_title ON documents(title);
        ");
    }

    /**
     * Store a document chunk with its embedding
     */
    public function storeChunk(string $title, int $chunkIndex, string $content, array $embedding): void
    {
        $stmt = $this->db->prepare(
            "INSERT INTO documents (title, chunk_index, content, embedding) VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([$title, $chunkIndex, $content, json_encode($embedding)]);
    }

    /**
     * Delete all documents (for re-ingestion)
     */
    public function clear(): void
    {
        $this->db->exec("DELETE FROM documents");
    }

    /**
     * Search for the most relevant chunks using cosine similarity
     *
     * @param array $queryEmbedding The embedding vector of the query
     * @param int $topK Number of results to return
     * @return array Chunks with content and similarity score
     */
    public function search(array $queryEmbedding, int $topK = 3): array
    {
        $stmt = $this->db->query("SELECT id, title, content, embedding FROM documents");
        $results = [];

        while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
            $docEmbedding = json_decode($row['embedding'], true);
            $score = $this->cosineSimilarity($queryEmbedding, $docEmbedding);
            $results[] = [
                'id' => $row['id'],
                'title' => $row['title'],
                'content' => $row['content'],
                'score' => $score,
            ];
        }

        // Sort by similarity (highest first)
        usort($results, fn($a, $b) => $b['score'] <=> $a['score']);

        return array_slice($results, 0, $topK);
    }

    /**
     * Cosine similarity between two vectors
     */
    private function cosineSimilarity(array $vecA, array $vecB): float
    {
        if (empty($vecA) || empty($vecB) || count($vecA) !== count($vecB)) {
            return 0.0;
        }

        $dotProduct = 0.0;
        $normA = 0.0;
        $normB = 0.0;

        for ($i = 0, $n = count($vecA); $i < $n; $i++) {
            $dotProduct += $vecA[$i] * $vecB[$i];
            $normA += $vecA[$i] * $vecA[$i];
            $normB += $vecB[$i] * $vecB[$i];
        }

        $denominator = sqrt($normA) * sqrt($normB);
        return $denominator > 0 ? $dotProduct / $denominator : 0.0;
    }

    /**
     * Check if any documents exist
     */
    public function hasDocuments(): bool
    {
        $stmt = $this->db->query("SELECT COUNT(*) FROM documents");
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Get document sources for display
     */
    public function getSources(): array
    {
        $stmt = $this->db->query("SELECT DISTINCT title FROM documents ORDER BY title");
        return $stmt->fetchAll(\PDO::FETCH_COLUMN);
    }
}
