# Integración de IA en Aplicaciones Laravel

Laravel es un framework PHP moderno que permite integrar Inteligencia Artificial de forma elegante mediante servicios y providers.

## Usando Ollama con Laravel

Ollama permite ejecutar LLMs localmente (Llama 3, Mistral, CodeLlama, etc.) y exponerlos via API REST en `http://localhost:11434`.

Para integrarlo en Laravel:

1. Crear un service class `app/Services/OllamaService.php` que use Guzzle para comunicarse con la API
2. Usar el service en controladores o jobs
3. Para producción, considerar colas (queues) ya que las llamadas a LLMs pueden tomar varios segundos

Ejemplo de estructura:

```php
namespace App\Services;

use Illuminate\Support\Facades\Http;

class OllamaService
{
    public function chat(string $prompt, string $model = 'llama3.2'): string
    {
        $response = Http::post('http://localhost:11434/api/chat', [
            'model' => $model,
            'messages' => [['role' => 'user', 'content' => $prompt]],
            'stream' => false,
        ]);

        return $response->json('message.content', '');
    }

    public function embed(string $text): array
    {
        $response = Http::post('http://localhost:11434/api/embeddings', [
            'model' => 'nomic-embed-text',
            'prompt' => $text,
        ]);

        return $response->json('embedding', []);
    }
}
```

## Aplicaciones prácticas

- Generación de descripciones de productos e-commerce
- Chatbots de soporte con RAG (Retrieval Augmented Generation)
- Moderación de contenido generado por usuarios
- Traducción y adaptación de contenido automática
- Análisis de sentimiento en reseñas
