/**
 * VoiceQuery AI — script.js
 * Pure browser app. No Node.js, no server.
 * Voice INPUT only (speech-to-text). No text-to-speech output.
 * Supports: OpenAI GPT-4o  |  Google Gemini 2.5 Flash
 */

// ─── PROVIDER & KEY MANAGEMENT ───────────────────────────────────────────────
const setupModal = document.getElementById('setupModal');
const appShell = document.getElementById('appShell');
const startBtn = document.getElementById('startBtn');
const changeKeyBtn = document.getElementById('changeKeyBtn');
const providerOpenAI = document.getElementById('providerOpenAI');
const providerGemini = document.getElementById('providerGemini');
const openaiField = document.getElementById('openaiField');
const geminiField = document.getElementById('geminiField');
const openaiKeyInput = document.getElementById('openaiKeyInput');
const geminiKeyInput = document.getElementById('geminiKeyInput');
const modalError = document.getElementById('modalError');
const headerProvider = document.getElementById('headerProvider');
const headerProviderLabel = document.getElementById('headerProviderLabel');
const footerLabel = document.getElementById('footerLabel');

let activeProvider = sessionStorage.getItem('vq_provider') || 'openai'; // 'openai' | 'gemini'
let OPENAI_KEY = sessionStorage.getItem('vq_openai_key') || '';
let GEMINI_KEY = sessionStorage.getItem('vq_gemini_key') || '';

// Auto-open app if we already have a key for the saved provider
if (activeProvider === 'openai' && OPENAI_KEY) showApp();
else if (activeProvider === 'gemini' && GEMINI_KEY) showApp();

// ── Provider toggle buttons ──
[providerOpenAI, providerGemini].forEach(btn => {
    btn.addEventListener('click', () => {
        activeProvider = btn.dataset.provider;
        providerOpenAI.classList.toggle('active', activeProvider === 'openai');
        providerGemini.classList.toggle('active', activeProvider === 'gemini');
        openaiField.style.display = activeProvider === 'openai' ? 'flex' : 'none';
        geminiField.style.display = activeProvider === 'gemini' ? 'flex' : 'none';
        modalError.textContent = '';
    });
});

// Set initial state
providerOpenAI.classList.toggle('active', activeProvider === 'openai');
providerGemini.classList.toggle('active', activeProvider === 'gemini');
openaiField.style.display = activeProvider === 'openai' ? 'flex' : 'none';
geminiField.style.display = activeProvider === 'gemini' ? 'flex' : 'none';
if (OPENAI_KEY) openaiKeyInput.value = OPENAI_KEY;
if (GEMINI_KEY) geminiKeyInput.value = GEMINI_KEY;

// ── Show/hide key buttons ──
document.querySelectorAll('.toggle-vis').forEach(btn => {
    btn.addEventListener('click', () => {
        const input = document.getElementById(btn.dataset.target);
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.innerHTML = show
            ? `<svg width="15" height="15" viewBox="0 0 24 24" fill="none">
          <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
          <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
          <line x1="1" y1="1" x2="23" y2="23" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
         </svg>`
            : `<svg width="15" height="15" viewBox="0 0 24 24" fill="none">
          <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" stroke="currentColor" stroke-width="2"/>
          <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="2"/>
         </svg>`;
    });
});

// ── Start / Save button ──
startBtn.addEventListener('click', () => {
    modalError.textContent = '';

    if (activeProvider === 'openai') {
        const key = openaiKeyInput.value.trim();
        if (!key) { shakeInput(openaiKeyInput); return; }
        if (!key.startsWith('sk-')) {
            modalError.textContent = 'OpenAI keys start with "sk-". Please check your key.';
            return;
        }
        OPENAI_KEY = key;
        sessionStorage.setItem('vq_openai_key', key);
    } else {
        const key = geminiKeyInput.value.trim();
        if (!key) { shakeInput(geminiKeyInput); return; }
        if (!key.startsWith('AIza')) {
            modalError.textContent = 'Gemini keys start with "AIza". Please check your key.';
            return;
        }
        GEMINI_KEY = key;
        sessionStorage.setItem('vq_gemini_key', key);
    }

    sessionStorage.setItem('vq_provider', activeProvider);
    showApp();
});

// Enter key submits modal
[openaiKeyInput, geminiKeyInput].forEach(inp => {
    inp.addEventListener('keydown', e => { if (e.key === 'Enter') startBtn.click(); });
});

// Change key button reopens modal
changeKeyBtn.addEventListener('click', () => {
    if (OPENAI_KEY) openaiKeyInput.value = OPENAI_KEY;
    if (GEMINI_KEY) geminiKeyInput.value = GEMINI_KEY;
    appShell.style.display = 'none';
    setupModal.style.display = 'flex';
});

function showApp() {
    setupModal.style.display = 'none';
    appShell.style.display = 'flex';
    updateProviderUI();
}

function updateProviderUI() {
    const isGemini = activeProvider === 'gemini';
    document.body.classList.toggle('gemini-mode', isGemini);
    headerProviderLabel.textContent = isGemini ? 'Gemini' : 'OpenAI';
    footerLabel.textContent = isGemini ? 'Powered by Gemini 2.5 Flash' : 'Powered by OpenAI GPT-4o';
    // Update user bubble label color for gemini
    const userLabel = document.querySelector('.bubble-row.user .bubble-label');
    if (userLabel) userLabel.style.color = isGemini ? 'rgba(79,158,255,0.45)' : '';
}

function shakeInput(el) {
    el.style.animation = 'none';
    el.offsetHeight;
    el.style.animation = 'shake 0.4s ease';
    el.style.borderColor = 'var(--error)';
    setTimeout(() => { el.style.borderColor = ''; el.style.animation = ''; }, 500);
}

// ─── STATE ────────────────────────────────────────────────────────────────────
let isListening = false;
let recognition = null;
let conversationHistory = [];

// ─── DOM ──────────────────────────────────────────────────────────────────────
const micBtn = document.getElementById('micBtn');
const micHint = document.getElementById('micHint');
const askBtn = document.getElementById('askBtn');
const questionInput = document.getElementById('questionInput');
const chatArea = document.getElementById('chatArea');
const clearBtn = document.getElementById('clearBtn');
const waveformContainer = document.getElementById('waveformContainer');

// ─── SPEECH RECOGNITION ───────────────────────────────────────────────────────
const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
const hasSpeech = !!SpeechRecognition;

let manualStop = false;
let finalBuffer = ''; // accumulates confirmed final words

if (!hasSpeech) {
    micBtn.disabled = true;
    micBtn.style.opacity = '0.35';
    micHint.textContent = 'Voice not supported — use Chrome or Edge';
} else {
    recognition = new SpeechRecognition();
    recognition.continuous = true;  // never auto-stop
    recognition.interimResults = true;
    recognition.lang = 'en-US';

    recognition.onstart = () => {
        isListening = true;
        manualStop = false;
        finalBuffer = '';
        micBtn.classList.add('active');
        waveformContainer.classList.add('active');
        micHint.textContent = 'Listening… click mic again to stop';
        questionInput.value = '';
        questionInput.placeholder = '';
        questionInput.readOnly = true; // lock while listening
    };

    recognition.onresult = (e) => {
        let interim = '';
        for (let i = e.resultIndex; i < e.results.length; i++) {
            const t = e.results[i][0].transcript;
            if (e.results[i].isFinal) {
                finalBuffer = (finalBuffer + ' ' + t).trim();
            } else {
                interim = t;
            }
        }
        // Show confirmed text + live interim preview
        questionInput.value = interim
            ? finalBuffer + (finalBuffer ? ' ' : '') + interim
            : finalBuffer;
    };

    recognition.onend = () => {
        // If browser cuts out mid-session (not manual), restart automatically after brief delay
        if (!manualStop && isListening) {
            setTimeout(() => {
                if (!manualStop && isListening) {
                    try { recognition.start(); } catch (_) { }
                }
            }, 200);
            return;
        }
        // Manual stop — drop final text into input for editing
        stopListening();
        questionInput.value = finalBuffer;
        questionInput.readOnly = false;
        if (finalBuffer) {
            // Focus input and place cursor at end so user can edit
            questionInput.focus();
            questionInput.setSelectionRange(questionInput.value.length, questionInput.value.length);
            micHint.textContent = 'Edit your message then press Send ↑';
        }
        finalBuffer = '';
    };

    recognition.onerror = (e) => {
        if (e.error === 'aborted') return; // expected on manual stop
        stopListening();
        questionInput.readOnly = false;
        const msgs = {
            'not-allowed': '🎙 Microphone access denied. Allow microphone in your browser settings.',
            'no-speech': '', // silence — just stop quietly
            'network': 'Network error during speech recognition.',
        };
        const msg = msgs[e.error];
        if (msg) showError(msg);
    };
}

function stopListening() {
    isListening = false;
    micBtn.classList.remove('active');
    waveformContainer.classList.remove('active');
    questionInput.placeholder = 'Ask anything…';
}

micBtn.addEventListener('click', () => {
    if (!hasSpeech) return;
    if (isListening) {
        manualStop = true;
        recognition.stop();
    } else {
        if (isListening) return; // already running, ignore
        finalBuffer = '';
        questionInput.value = '';
        questionInput.readOnly = true;
        micHint.textContent = 'Click mic to start speaking';
        try { recognition.start(); }
        catch (err) { showError('Could not start microphone: ' + err.message); }
    }
});

// ─── TEXT INPUT ───────────────────────────────────────────────────────────────
askBtn.addEventListener('click', () => {
    const text = questionInput.value.trim();
    if (text) {
        micHint.textContent = 'Click mic to start speaking';
        submitQuestion(text);
    }
});

questionInput.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        const text = questionInput.value.trim();
        if (text) {
            micHint.textContent = 'Click mic to start speaking';
            submitQuestion(text);
        }
    }
});

clearBtn.addEventListener('click', () => {
    conversationHistory = [];
    chatArea.innerHTML = '';
    chatArea.appendChild(createChatEmpty());
    clearBtn.style.display = 'none';
});

// ─── SUBMIT QUESTION ──────────────────────────────────────────────────────────
async function submitQuestion(text) {
    const empty = document.getElementById('chatEmpty');
    if (empty) empty.remove();
    clearBtn.style.display = 'flex';

    appendUserBubble(text);
    questionInput.value = '';
    askBtn.disabled = true;

    conversationHistory.push({ role: 'user', content: text });
    const loadingRow = appendLoadingBubble();

    try {
        const answer = activeProvider === 'gemini'
            ? await callGemini(conversationHistory)
            : await callOpenAI(conversationHistory);

        removeElement(loadingRow);
        appendAIBubble(answer);
        conversationHistory.push({ role: 'assistant', content: answer });
    } catch (err) {
        removeElement(loadingRow);
        showError(err.message);
        conversationHistory.pop();
    } finally {
        askBtn.disabled = false;
    }
}

// ─── OPENAI API ───────────────────────────────────────────────────────────────
async function callOpenAI(history) {
    const key = sessionStorage.getItem('vq_openai_key') || OPENAI_KEY;
    if (!key || !key.startsWith('sk-')) {
        throw new Error('No valid OpenAI key. Click "Keys" in the header to add it.');
    }

    let response;
    try {
        response = await fetch('https://api.openai.com/v1/chat/completions', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${key}`,
            },
            body: JSON.stringify({
                model: 'gpt-4o',
                messages: [
                    { role: 'system', content: 'You are a helpful, concise voice assistant. Give clear, conversational answers.' },
                    ...history,
                ],
                max_tokens: 600,
                temperature: 0.7,
            }),
        });
    } catch (_) {
        throw new Error('Network error — check your internet connection and try again.');
    }

    if (!response.ok) {
        const err = await response.json().catch(() => ({}));
        const msg = err.error?.message || `HTTP ${response.status}`;
        if (response.status === 401) throw new Error('Invalid OpenAI key (401). Click "Keys" to update it.');
        if (response.status === 429) throw new Error('OpenAI rate limit hit (429). Wait a moment and try again.');
        if (response.status === 403) throw new Error('OpenAI access denied (403). Check your account permissions.');
        throw new Error('OpenAI error: ' + msg);
    }

    const data = await response.json();
    const text = data.choices?.[0]?.message?.content?.trim();
    if (!text) throw new Error('OpenAI returned an empty response. Please try again.');
    return text;
}

// ─── GEMINI API ───────────────────────────────────────────────────────────────
async function callGemini(history) {
    const key = sessionStorage.getItem('vq_gemini_key') || GEMINI_KEY;
    if (!key || !key.startsWith('AIza')) {
        throw new Error('No valid Gemini key. Click "Keys" in the header to add it.');
    }

    // Convert conversation history to Gemini format
    // Gemini uses 'user' and 'model' roles (not 'assistant')
    const contents = history.map(msg => ({
        role: msg.role === 'assistant' ? 'model' : 'user',
        parts: [{ text: msg.content }],
    }));

    // Gemini doesn't support system role inline — prepend as user turn if needed
    const systemInstruction = {
        parts: [{ text: 'You are a helpful, concise voice assistant. Give clear, conversational answers. Keep responses reasonably brief unless detail is needed.' }]
    };

    let response;
    try {
        response = await fetch(
            `https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=${key}`,
            {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    system_instruction: systemInstruction,
                    contents,
                    generationConfig: {
                        maxOutputTokens: 600,
                        temperature: 0.7,
                    },
                }),
            }
        );
    } catch (_) {
        throw new Error('Network error — check your internet connection and try again.');
    }

    if (!response.ok) {
        const err = await response.json().catch(() => ({}));
        const msg = err.error?.message || `HTTP ${response.status}`;
        if (response.status === 400) throw new Error('Invalid Gemini request (400). Your API key may be wrong or the model unavailable.');
        if (response.status === 403) throw new Error('Gemini access denied (403). Check your API key at aistudio.google.com.');
        if (response.status === 429) throw new Error('Gemini rate limit hit (429). Wait a moment and try again.');
        throw new Error('Gemini error: ' + msg);
    }

    const data = await response.json();

    // Check for safety blocks
    const candidate = data.candidates?.[0];
    if (!candidate) throw new Error('Gemini returned no response. Please try again.');
    if (candidate.finishReason === 'SAFETY') {
        throw new Error('Gemini blocked this response due to safety filters. Please rephrase your question.');
    }

    const text = candidate.content?.parts?.[0]?.text?.trim();
    if (!text) throw new Error('Gemini returned an empty response. Please try again.');
    return text;
}

// ─── CHAT UI HELPERS ──────────────────────────────────────────────────────────
function createChatEmpty() {
    const el = document.createElement('div');
    el.className = 'chat-empty'; el.id = 'chatEmpty';
    el.innerHTML = `
    <svg width="36" height="36" viewBox="0 0 40 40" fill="none" opacity="0.25">
      <circle cx="20" cy="20" r="19" stroke="currentColor" stroke-width="1.5"/>
      <path d="M12 20 Q20 12 28 20 Q20 28 12 20Z" fill="currentColor"/>
    </svg>
    <p>Your conversation will appear here</p>`;
    return el;
}

function appendUserBubble(text) {
    const row = document.createElement('div');
    row.className = 'bubble-row user';
    const labelColor = activeProvider === 'gemini' ? 'rgba(79,158,255,0.4)' : 'rgba(126,255,196,0.4)';
    row.innerHTML = `
    <div class="bubble-label" style="text-align:right;color:${labelColor}">YOU</div>
    <div class="bubble">${escapeHtml(text)}</div>`;
    chatArea.appendChild(row);
    scrollChat();
}

function appendAIBubble(text) {
    const providerName = activeProvider === 'gemini' ? 'GEMINI' : 'GPT-4o';
    const row = document.createElement('div');
    row.className = 'bubble-row ai';
    row.innerHTML = `
    <div class="bubble-label">${providerName}</div>
    <div class="bubble">${formatText(text)}</div>
    <div class="bubble-actions">
      <button class="bubble-action-btn copy-btn" title="Copy answer">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none">
          <rect x="9" y="9" width="13" height="13" rx="2" stroke="currentColor" stroke-width="2"/>
          <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1" stroke="currentColor" stroke-width="2"/>
        </svg>
      </button>
    </div>`;

    // Copy
    row.querySelector('.copy-btn').addEventListener('click', async (e) => {
        try {
            await navigator.clipboard.writeText(text);
            const btn = e.currentTarget;
            const orig = btn.innerHTML;
            btn.innerHTML = `<svg width="14" height="14" viewBox="0 0 24 24" fill="none"><polyline points="20 6 9 17 4 12" stroke="var(--accent)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>`;
            setTimeout(() => { btn.innerHTML = orig; }, 1800);
        } catch (_) { }
    });

    chatArea.appendChild(row);
    scrollChat();
}

function appendLoadingBubble() {
    const providerName = activeProvider === 'gemini' ? 'GEMINI' : 'GPT-4o';
    const row = document.createElement('div');
    row.className = 'bubble-row ai';
    row.innerHTML = `
    <div class="bubble-label">${providerName}</div>
    <div class="bubble">
      <div class="dot-loader"><span></span><span></span><span></span></div>
    </div>`;
    chatArea.appendChild(row);
    scrollChat();
    return row;
}

function showError(msg) {
    const empty = document.getElementById('chatEmpty');
    if (empty) empty.remove();
    clearBtn.style.display = 'flex';
    const row = document.createElement('div');
    row.className = 'bubble-row ai';
    row.innerHTML = `
    <div class="bubble-label">ERROR</div>
    <div class="bubble error">${escapeHtml(msg)}</div>`;
    chatArea.appendChild(row);
    scrollChat();
}

function removeElement(el) { el?.parentNode?.removeChild(el); }
function scrollChat() { requestAnimationFrame(() => { chatArea.scrollTop = chatArea.scrollHeight; }); }
function escapeHtml(s) {
    return s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}
function formatText(s) {
    return escapeHtml(s)
        .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
        .replace(/`([^`]+)`/g, '<code style="background:rgba(126,255,196,0.1);padding:1px 6px;border-radius:4px;font-size:12px;font-family:var(--font-mono)">$1</code>')
        .replace(/\n/g, '<br>');
}