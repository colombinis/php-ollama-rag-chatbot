# Repository: php-ollama-rag-chatbot

MVP chatbot with RAG (Retrieval Augmented Generation) using plain PHP 8.1+ + Ollama. Zero framework dependencies — no Laravel, no Composer packages at runtime. Uses raw `curl_*` for HTTP, PDO+SQLite for vector storage, and PHP's built-in server. Part of portfolio brand "PHP + IA aplicada".

## Quick Start

```bash
docker compose up --build    # PHP 8 CLI on http://localhost:8000 (OLLAMA_MOCK=false by default)
# Or manually from src/:
cd src && php ingest.php && php -S localhost:8000 -t public
```

## Structure

```
├── docker-compose.yml         ← Root compose: mounts src/ → /app/, serves public/ on :8000
├── docker/
│   └── Dockerfile_php8cli     ← PHP 8 CLI + Xdebug (pdo_mysql, xdebug)
├── src/                       ← All PHP source code
│   ├── app/
│   │   ├── Helpers.php        ← env() helper (reads $_SERVER + getenv — loaded via require_once)
│   │   └── Services/
│   │       ├── OllamaClient.php   ← HTTP client for Ollama (raw curl)
│   │       ├── VectorStore.php    ← SQLite + cosine similarity search
│   │       └── RagService.php     ← RAG pipeline orchestrator
│   ├── config/ollama.php          ← Config (reads env vars via custom env())
│   ├── database/                  ← SQLite vectors.sqlite (auto-created, gitignored)
│   ├── ingest.php                 ← CLI: index knowledge-base/*.md into vector store
│   ├── knowledge-base/*.md        ← RAG source documents (3 markdown files)
│   ├── public/index.php           ← Single-file router (switch(true) pattern)
│   └── resources/views/chat.php  ← Raw HTML+PHP
├── .gitignore                   ← Ignores vendor/, vectors.sqlite, .env, IDE files
├── .vscode/launch.json        ← Xdebug: pathMapping /app → ${workspaceRoot}/src
└── AGENTS.md
```

## Key Gotchas

- **Zero runtime dependencies.** All HTTP calls use raw `curl_*` functions. No `vendor/` directory exists at runtime. Services are loaded via `require_once` in `index.php` and `ingest.php`.
- **Mock mode defaults differ.** Locally: `OLLAMA_MOCK=true` (no Ollama needed). Docker: `OLLAMA_MOCK=false` (expects Ollama on `localhost:11434` via `network_mode: "host"`).
- **No test framework.** `src/tests/` is empty. No PHPUnit, no test runner.
- **The mock parsing in `config/ollama.php`** uses `filter_var(env('OLLAMA_MOCK') ?? true, FILTER_VALIDATE_BOOLEAN)` — the `?? true` means when the env var is set to string `"false"`, it passes `"false"` to `filter_var` which correctly returns `false`. But if the env var is unset, the `?? true` fallback produces `true`.

## Commands

```bash
# Setup (from src/)
cd src && composer setup

# Ingest knowledge base into vector store
cd src && php ingest.php

# Start dev server (mock mode ON by default)
cd src && php -S localhost:8000 -t public

# Start dev server with real Ollama
cd src && OLLAMA_MOCK=false php -S localhost:8000 -t public

# Docker (mock OFF — expects Ollama running on host)
docker compose up --build

# Via composer scripts (from src/)
cd src && composer serve    # start dev server
cd src && composer ingest   # ingest knowledge base
cd src && composer reset    # re-ingest and print confirmation
```

## Environment Variables

| Variable | Default (local) | Default (Docker) | Description |
|----------|-----------------|-------------------|-------------|
| `OLLAMA_MOCK` | `true` | `false` | Use mock responses (no Ollama required) |
| `OLLAMA_MODEL` | `llama3.2` | `llama3.2` | Chat model |
| `OLLAMA_EMBEDDING_MODEL` | `nomic-embed-text` | `nomic-embed-text` | Embedding model (384 dims) |
| `OLLAMA_BASE_URL` | `http://localhost:11434` | `http://localhost:11434` | Ollama API endpoint |

## API Endpoints

| Method | Route | Description |
|--------|-------|-------------|
| `GET` | `/` or `/chat` | Chat UI |
| `POST` | `/api/chat` | RAG query (`{"question": "..."}`) |
| `GET` | `/api/health` | System status (Ollama, docs, mode) |
| `GET` | `/api/speed` | Benchmark: Ollama vs llama.cpp (requires both running) |
| `POST` | `/api/ingest` | Re-ingest knowledge base (JSON response) |
| `GET` | `/reset` | Re-ingest + redirect to `/` |

## Conventions

- Services live in `src/app/Services/` — constructors read `src/config/ollama.php` directly (no DI container).
- The router in `src/public/index.php` uses a `switch(true)` pattern — add new routes there.
- `src/database/` is for the SQLite file only — auto-created, do not commit.
- `src/knowledge-base/` contains RAG source documents — edit `.md` files and re-run `php ingest.php`.
- Docker Xdebug maps `/app` (container) → `src/` (host) — see `.vscode/launch.json`.
- All UI, prompts, and doc comments are in **Spanish** (es-AR).
- The `knowledge-base/*.md` files are RAG source documents — they mention Laravel as content, not as this project's framework.
