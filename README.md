# 🧠 Ollama RAG Chatbot (PHP)

**RAG Chatbot en PHP puro** — PoC de Retrieval Augmented Generation con Ollama, sin framework.

[![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4?logo=php)](https://php.net)
[![Ollama](https://img.shields.io/badge/Ollama-local-19a974?logo=ollama)](https://ollama.ai)
[![SQLite](https://img.shields.io/badge/SQLite-vector--store-003B57?logo=sqlite)](https://sqlite.org)

## 📋 Descripción

### ¿Qué es?

Un chatbot que usa **RAG (Retrieval Augmented Generation)** para responder preguntas usando un LLM local (Ollama) en una aplicación PHP pura, sin dependencias de framework. Los documentos se indexan como vectores en SQLite y se recuperan por similitud coseno para contextualizar las respuestas.

### ¿Para qué sirve?

| Caso de uso | Descripción |
|-------------|-------------|
| **Chatbot de soporte** | Responde consultas frecuentes de clientes usando un catálogo de productos personalizado. Libera al equipo de WhatsApp para tareas de mayor valor. |
| **Búsqueda semántica** | Encuentra productos relacionados según la **intención del usuario**, no por keywords. "Algo para usar cuando hace frío" devuelve abrigos, no resultados vacíos. |
| **Aprendizaje guiado** | Responde preguntas sobre material de estudio en plataformas LMS, filtrando mensajes que necesitan intervención humana. |

### Pipeline RAG

```
Pregunta → Embedding (nomic-embed-text) → Búsqueda semántica (cosine similarity)
→ Contexto + Prompt → Respuesta generada (llama3.2)
```

## 🏗️ Arquitectura

```
php-ollama-rag-chatbot/
├── docker-compose.yml
├── docker/
│   └── Dockerfile_php8cli     # PHP 8 CLI + Xdebug
├── src/                       # Todo el código fuente
│   ├── app/
│   │   ├── Helpers.php        # Función env() custom
│   │   └── Services/
│   │       ├── OllamaClient.php    # HTTP client (curl, NO Guzzle)
│   │       ├── VectorStore.php     # SQLite + cosine similarity
│   │       └── RagService.php      # Orquestador del pipeline RAG
│   ├── config/
│   │   └── ollama.php         # Configuración (modelo, endpoint, mock)
│   ├── database/              # vectors.sqlite (auto-generado, gitignored)
│   ├── ingest.php             # Script CLI para ingerir documentos
│   ├── knowledge-base/        # Documentos fuente (.md)
│   ├── public/
│   │   └── index.php          # Entry point / router
│   ├── resources/
│   │   └── views/
│   │       └── chat.php       # UI del chat (HTML+PHP)
│   └── composer.json
├── .gitignore
└── README.md
```

### Flujo RAG

```mermaid
sequenceDiagram
    participant User as Usuario
    participant PHP as PHP Backend
    participant VS as Vector Store (SQLite)
    participant LLM as Ollama (Local)
    
    User->>PHP: Pregunta (ej: "¿Cómo integro IA con PHP?")
    PHP->>LLM: POST /api/embeddings (pregunta)
    LLM-->>PHP: Vector embedding (384 dims)
    PHP->>VS: Búsqueda cosine similarity
    VS-->>PHP: Top 3 chunks relevantes
    PHP->>PHP: Construye prompt con contexto
    PHP->>LLM: POST /api/chat (prompt + contexto)
    LLM-->>PHP: Respuesta generada
    PHP-->>User: Respuesta + fuentes
```

## 📸 Demo

<!-- Reemplazar con screenshot o GIF del chat funcionando -->
<!-- Sugerencias: GIF del chat interactuando, screenshot de la UI con una pregunta/respuesta -->
```
[ Captura del chat en acción ]
```

## ⚡ Requisitos

**PHP 8.1+** con extensiones: `curl`, `sqlite3`, `mbstring`
**[Ollama](https://ollama.ai)** *(opcional — incluye mock mode)*

## 🚀 Inicio rápido

### Opción 1: Sin Ollama (mock mode)

No necesitás instalar nada más. El proyecto incluye un modo demo con respuestas simuladas.

```bash
# 1. Clonar el repositorio
git clone https://github.com/colombinis/php-ollama-rag-chatbot.git
cd php-ollama-rag-chatbot

# 2. Ingerir documentos de la base de conocimiento
php ingest.php

# 3. Iniciar servidor
php -S localhost:8000 -t public

# 4. Abrir en el navegador
# → http://localhost:8000
```

### Opción 2: Con Ollama (respuestas reales)

```bash
# Pre-requisito: Ollama instalado y corriendo en localhost:11434
ollama pull llama3.2
ollama pull nomic-embed-text

# Seguir los pasos de la Opción 1, pero antes de iniciar el servidor:
export OLLAMA_MOCK=false

# Luego iniciar
php -S localhost:8000 -t public
```

### Opción 3: Docker

```bash
# Desde la raíz del repositorio
docker compose up --build

# Abrir en el navegador
# → http://localhost:8000
```

> **Importante:** Docker corre con `OLLAMA_MOCK=false` por defecto. Necesitás Ollama corriendo en el host para que funcione. Si solo querés probar el mock, editá `docker-compose.yml` y cambiá `OLLAMA_MOCK=false` a `OLLAMA_MOCK=true`.

## 🔧 Modo Mock vs Ollama real

| | Mock mode (`OLLAMA_MOCK=true`) | Ollama real (`OLLAMA_MOCK=false`) |
|---|---|---|
| ¿Necesita Ollama? | No | Sí, en `localhost:11434` |
| Respuestas | Simuladas, contextuales | Generadas por el LLM |
| Embeddings | Pseudo-vector determinista | nomic-embed-text (384 dims) |
| Uso recomendado | Demo, desarrollo | Producción, testing real |

**Por defecto:** Mock mode está **activado** cuando corrés el servidor manualmente (`php -S`). En Docker está **desactivado**.

## 🧪 Endpoints

| Método | Ruta | Descripción |
|--------|------|-------------|
| `GET` | `/` o `/chat` | UI del chat |
| `POST` | `/api/chat` | Consulta RAG (body: `{"question": "..."}`) |
| `GET` | `/api/health` | Estado del sistema (Ollama, documentos, modo) |
| `GET` | `/api/speed` | Benchmark: Ollama vs llama.cpp (requiere ambos) |
| `POST` | `/api/ingest` | Re-ingerir base de conocimiento |
| `GET` | `/reset` | Re-ingerir + redirect a UI |

### Ejemplo API

```bash
curl -X POST http://localhost:8000/api/chat \
  -H 'Content-Type: application/json' \
  -d '{"question": "¿Cómo implemento RAG en PHP?"}'
```

Respuesta:
```json
{
  "answer": "RAG combina...",
  "sources": ["rag-php-guide"],
  "score": 0.8976
}
```

## 📚 Base de Conocimiento

Los documentos en `src/knowledge-base/` se ingieren con `php ingest.php`. Cada chunk recibe un embedding y se almacena en SQLite.

Para personalizar:

1. Agregar/editar archivos `.md` en `src/knowledge-base/`
2. Ejecutar `cd src && php ingest.php` para re-indexar
3. Cada documento se fragmenta por secciones (`##` heading)

## 🔄 Roadmap

### Fase 1 — Demo (actual)
- [x] Mock mode funcional sin dependencias externas
- [x] Pipeline RAG completo con Ollama
- [x] UI del chat con PHP vanilla
- [x] Docker compose

### Fase 2 — Producción
- [ ] PostgreSQL + pgvector en lugar de SQLite
- [ ] OpenAI API como fallback cuando Ollama no está disponible
- [ ] Rate limiting, logging, monitoreo
- [ ] Tests unitarios con PHPUnit
