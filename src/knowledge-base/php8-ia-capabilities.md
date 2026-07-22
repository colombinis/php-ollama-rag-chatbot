# PHP 8 para Aplicaciones con IA

PHP 8 introdujo características que facilitan el desarrollo de aplicaciones con IA.

## Características clave

### Named Arguments
Permiten pasar parámetros a funciones sin importar el orden, ideal para wrappers de APIs:

```php
$response = $ollama->chat(
    model: 'llama3.2',
    messages: [['role' => 'user', 'content' => 'Hola']],
    stream: false,
);
```

### Fibers (PHP 8.1)
Ejecución asíncrona sin librerías externas. Útil para llamadas concurrentes a LLMs:

```php
$fiber = new Fiber(function() use ($ollama) {
    return $ollama->embed($text);
});
$fiber->start();
// Hacer otras cosas mientras se genera el embedding
$embedding = $fiber->resume();
```

### Readonly Properties (PHP 8.1/8.2)
Inmutabilidad para DTOs que representan requests/responses de IA:

```php
readonly class ChatResponse {
    public function __construct(
        public string $answer,
        public array $sources,
        public float $confidence,
    ) {}
}
```

## PHP vs Python para IA

Python domina el entrenamiento de modelos, pero PHP es excelente como orquestador en aplicaciones web. Patrón recomendado:

- **Frontend** → Inertia / Livewire / PHP templates
- **Controller** → Valida request, llama a servicio de IA
- **Service** → Orquesta llamadas a Ollama/OpenAI
- **Queue** → Procesa tareas pesadas en background
- **Cache** → Almacena embeddings para reducir latencia
