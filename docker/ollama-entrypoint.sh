#!/bin/sh
set -e

echo "Starting ollama server in background..."
ollama serve &
SERVER_PID=$!

sleep 3

echo "Pulling llama3.2 model..."
ollama pull llama3.2

echo "Pulling nomic-embed-text model..."
ollama pull nomic-embed-text

echo "Models pulled. Keeping server running in foreground..."
wait $SERVER_PID