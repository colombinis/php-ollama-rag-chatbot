# RAG: Retrieval Augmented Generation en PHP

RAG es un patrón arquitectónico que combina recuperación de información con generación de texto mediante LLMs.

## Cómo funciona

1. **Indexación**: Fragmentar documentos en chunks y generar embeddings para cada uno
2. **Almacenamiento**: Guardar chunks + embeddings en un vector store (SQLite, ChromaDB, Pinecone)
3. **Búsqueda**: Al recibir una pregunta, generar su embedding y buscar chunks similares
4. **Generación**: Pasar los chunks relevantes como contexto al LLM junto con la pregunta

## Implementación en PHP

PHP no tiene bibliotecas nativas de embeddings como Python, pero puede usar:

- **Ollama API** para generar embeddings y chat (modelos como nomic-embed-text)
- **SQLite** como vector store simple (guardar embeddings como JSON)
- **Coseno similitud** implementado en PHP para búsqueda semántica

### Cosine Similarity en PHP

```php
function cosineSimilarity(array $a, array $b): float {
    $dot = 0; $normA = 0; $normB = 0;
    for ($i = 0; $i < count($a); $i++) {
        $dot += $a[$i] * $b[$i];
        $normA += $a[$i] * $a[$i];
        $normB += $b[$i] * $b[$i];
    }
    return $dot / (sqrt($normA) * sqrt($normB));
}
```

## Ventajas de RAG sobre Fine-tuning

- No requiere GPUs para entrenar
- La base de conocimiento se actualiza instantáneamente
- El LLM puede responder sobre documentos específicos sin alucinar
- Combinable con cualquier modelo de Ollama
