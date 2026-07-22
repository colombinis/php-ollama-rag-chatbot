<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>PHP + Ollama RAG Chatbot</title>
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;background:#f5f5f5;height:100vh;display:flex;flex-direction:column}
header{background:#1a1a2e;color:#fff;padding:1rem 2rem;display:flex;align-items:center;gap:1rem}
header h1{font-size:1.25rem;font-weight:600}
header .badge{background:#e94560;color:#fff;font-size:.75rem;padding:.25rem .75rem;border-radius:999px}
header .status{background: #16213e;padding:.5rem 1rem;border-radius:8px;font-size:.8rem;margin-left:auto}
header .status .dot{display:inline-block;width:8px;height:8px;border-radius:50%;margin-right:.5rem}
.dot.online{background:#4ade80}
.dot.offline{background:#f87171}
.container{flex:1;max-width:800px;margin:0 auto;width:100%;display:flex;flex-direction:column;padding:1rem}
.chat-messages{flex:1;overflow-y:auto;padding:1rem 0;display:flex;flex-direction:column;gap:1rem}
.message{max-width:80%;padding:.75rem 1rem;border-radius:12px;line-height:1.5;font-size:.9rem}
.user{background:#1a1a2e;color:#fff;align-self:flex-end;border-bottom-right-radius:4px}
.assistant{background:#fff;color:#333;align-self:flex-start;border-bottom-left-radius:4px;box-shadow:0 1px 3px rgba(0,0,0,.1)}
.assistant .sources{font-size:.75rem;color:#666;margin-top:.5rem;padding-top:.5rem;border-top:1px solid #eee}
.assistant .sources strong{color:#1a1a2e}
.thinking{background:#fff;color:#999;align-self:flex-start;font-style:italic;border-bottom-left-radius:4px;box-shadow:0 1px 3px rgba(0,0,0,.1)}
.input-area{display:flex;gap:.5rem;padding:1rem 0}
.input-area input{flex:1;padding:.75rem 1rem;border:1px solid #ddd;border-radius:8px;font-size:.9rem;outline:none}
.input-area input:focus{border-color:#1a1a2e}
.input-area button{background:#1a1a2e;color:#fff;border:none;padding:.75rem 1.5rem;border-radius:8px;font-weight:600;cursor:pointer}
.input-area button:hover{background:#16213e}
.info-bar{background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:.75rem 1rem;margin-bottom:1rem;font-size:.8rem;color:#92400e}
</style>
</head>
<body>
<header>
<h1>🧠 PHP + Ollama RAG</h1>
<span class="badge">MVP Demo</span>
<?php $status = $ollamaStatus ?? 'checking'; ?>
<div class="status">
  <span class="dot <?= $status === 'online' ? 'online' : 'offline' ?>"></span>
  Ollama: <?= $status === 'online' ? 'Connected' : ($status === 'checking' ? 'Checking...' : 'Offline (Mock Mode)') ?>
</div>
</header>
<div class="container">
  <div class="info-bar">
    <strong>💡 Demo:</strong> Preguntá sobre PHP, Ollama o e-commerce. El bot responde usando RAG con documentos pre-ingeridos.
    <a href="/reset" style="color:#92400e;margin-left:.5rem;" onclick="return confirm('Re-ingestar documentos?')">↻ Re-ingestar</a>
  </div>
  <div class="chat-messages" id="messages">
    <div class="message assistant">
      👋 Hola! Soy un asistente RAG con PHP + Ollama. Preguntame sobre PHP, Ollama, o cómo integrar IA en aplicaciones web.
      <div class="sources">
        <strong>📚 Fuentes:</strong> Documentación de PHP, Ollama, artículos sobre IA+PHP
      </div>
    </div>
  </div>
  <div class="input-area">
    <input type="text" id="question" placeholder="Ej: ¿Cómo integro Ollama con PHP?" autofocus>
    <button onclick="ask()">Enviar</button>
  </div>
</div>
<script>
const messages = document.getElementById('messages');
const input = document.getElementById('question');
function addMessage(text, type, sources) {
  const div = document.createElement('div');
  div.className = 'message ' + type;
  div.textContent = text;
  if (sources && type === 'assistant') {
    const src = document.createElement('div');
    src.className = 'sources';
    src.innerHTML = '<strong>📚 Fuentes:</strong> ' + sources.join(', ');
    div.appendChild(src);
  }
  messages.appendChild(div);
  messages.scrollTop = messages.scrollHeight;
}
function addThinking() {
  const div = document.createElement('div');
  div.className = 'message thinking';
  div.id = 'thinking';
  div.textContent = '🤔 Pensando...';
  messages.appendChild(div);
  messages.scrollTop = messages.scrollHeight;
}
function removeThinking() {
  const t = document.getElementById('thinking');
  if (t) t.remove();
}
async function ask() {
  const q = input.value.trim();
  if (!q) return;
  addMessage(q, 'user');
  input.value = '';
  addThinking();
  try {
    const r = await fetch('/api/chat', {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({question: q})
    });
    const data = await r.json();
    removeThinking();
    if (data.error) {
      addMessage('❌ ' + data.error, 'assistant');
    } else {
      addMessage(data.answer, 'assistant', data.sources || []);
    }
  } catch(e) {
    removeThinking();
    addMessage('❌ Error de conexión: ' + e.message, 'assistant');
  }
}
input.addEventListener('keypress', e => { if (e.key === 'Enter') ask(); });
</script>
</body>
</html>
