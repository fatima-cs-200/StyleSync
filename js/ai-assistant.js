/* ============================================================
   STYLESYNC — AI STYLIST CHAT WIDGET LOGIC
   File: js/ai-assistant.js
   Connects to: api/ai-assistant.php (Groq-powered)
   ============================================================ */

const AI_API = (typeof API_BASE !== 'undefined' ? API_BASE : 'http://localhost/stylesync/api');
const AIAssistant = {
  isOpen: false,
  history: [],       // [{role, content}]
  isLoading: false,

  // ── Init: inject HTML + bind events ──────────────────────
  init() {
    this.injectMarkup();
    this.bindEvents();
  },

  injectMarkup() {
    const fab = document.createElement('button');
    fab.className = 'ai-fab';
    fab.id = 'aiFab';
    fab.setAttribute('aria-label', 'Open AI Stylist');
    fab.innerHTML = `
      <span class="ai-fab-pulse"></span>
      <span class="ai-fab-badge"></span>
      ✦
    `;

    const panel = document.createElement('div');
    panel.className = 'ai-chat-panel';
    panel.id = 'aiChatPanel';
    panel.innerHTML = `
      <div class="ai-chat-header">
        <div class="ai-avatar">✦</div>
        <div class="ai-chat-title-wrap">
          <div class="ai-chat-title">AI Stylist</div>
          <div class="ai-chat-status"><span class="ai-status-dot"></span> Online — Powered by AI</div>
        </div>
        <button class="ai-chat-close" id="aiChatClose">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
        </button>
      </div>
      <div class="ai-chat-body" id="aiChatBody">
        <div class="ai-welcome" id="aiWelcome">
          <div class="ai-welcome-icon">✦</div>
          <h4>Hello, I'm your AI Stylist</h4>
          <p>Ask me anything — outfit ideas, color pairing, or what to wear for an occasion. I'll recommend real pieces from our collection.</p>
          <div class="ai-suggestions">
            <button class="ai-suggestion-chip" data-prompt="What should I wear to a beach wedding?">What should I wear to a beach wedding?</button>
            <button class="ai-suggestion-chip" data-prompt="Suggest an outfit for a first date.">Suggest an outfit for a first date</button>
            <button class="ai-suggestion-chip" data-prompt="What goes well with a black leather jacket?">What pairs with a black leather jacket?</button>
          </div>
        </div>
      </div>
      <div class="ai-chat-footer">
        <div class="ai-chat-input-row">
          <input type="text" id="aiChatInput" placeholder="Ask about styling, outfits, colors..." autocomplete="off">
          <button class="ai-chat-send" id="aiChatSend">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"/></svg>
          </button>
        </div>
        <div class="ai-chat-footnote">AI may occasionally be imperfect — verify product details</div>
      </div>
    `;

    document.body.appendChild(fab);
    document.body.appendChild(panel);
  },

  bindEvents() {
    document.getElementById('aiFab').addEventListener('click', () => this.toggle());
    document.getElementById('aiChatClose').addEventListener('click', () => this.close());

    const input = document.getElementById('aiChatInput');
    const sendBtn = document.getElementById('aiChatSend');

    sendBtn.addEventListener('click', () => this.sendMessage());
    input.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' && !this.isLoading) this.sendMessage();
    });

    document.getElementById('aiChatBody').addEventListener('click', (e) => {
      const chip = e.target.closest('.ai-suggestion-chip');
      if (chip) {
        const prompt = chip.dataset.prompt;
        document.getElementById('aiChatInput').value = prompt;
        this.sendMessage();
      }
    });
  },

  toggle() {
    this.isOpen ? this.close() : this.open();
  },

  open() {
    this.isOpen = true;
    document.getElementById('aiChatPanel').classList.add('open');
    document.getElementById('aiFab').classList.add('hidden-fab');
    setTimeout(() => document.getElementById('aiChatInput')?.focus(), 300);
  },

  close() {
    this.isOpen = false;
    document.getElementById('aiChatPanel').classList.remove('open');
    document.getElementById('aiFab').classList.remove('hidden-fab');
  },

  async sendMessage() {
    const input = document.getElementById('aiChatInput');
    const message = input.value.trim();
    if (!message || this.isLoading) return;

    // Remove welcome screen on first message
    const welcome = document.getElementById('aiWelcome');
    if (welcome) welcome.remove();

    this.appendUserMessage(message);
    input.value = '';
    this.history.push({ role: 'user', content: message });

    this.showTyping();
    this.isLoading = true;
    document.getElementById('aiChatSend').disabled = true;

    try {
      const res = await fetch(`${AI_API}/ai-assistant.php?action=chat`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ message, history: this.history.slice(-6) }),
      });
      const data = await res.json();

      this.hideTyping();

      if (!data.success) {
        this.appendError(data.message || 'Something went wrong. Please try again.');
        return;
      }

      this.appendAssistantMessage(data.data.reply, data.data.products || []);
      this.history.push({ role: 'assistant', content: data.data.reply });

    } catch (err) {
      this.hideTyping();
      this.appendError('Connection error. Please check your network and try again.');
    } finally {
      this.isLoading = false;
      document.getElementById('aiChatSend').disabled = false;
    }
  },

  appendUserMessage(text) {
    const body = document.getElementById('aiChatBody');
    const div = document.createElement('div');
    div.className = 'ai-msg ai-msg-user';
    div.innerHTML = `
      <div class="ai-msg-avatar">You</div>
      <div class="ai-msg-bubble">${this.escapeHtml(text)}</div>
    `;
    body.appendChild(div);
    this.scrollToBottom();
  },

  appendAssistantMessage(text, products = []) {
    const body = document.getElementById('aiChatBody');
    const div = document.createElement('div');
    div.className = 'ai-msg ai-msg-assistant';

    let productsHTML = '';
    if (products.length > 0) {
      productsHTML = `<div class="ai-product-cards">${products.map(p => `
        <div class="ai-product-card" onclick="window.openProductFromAI && window.openProductFromAI(${p.id})">
          <img src="${p.image}" alt="${this.escapeHtml(p.name)}" loading="lazy">
          <div class="ai-product-card-info">
            <div class="ai-product-card-name">${this.escapeHtml(p.name)}</div>
            <div class="ai-product-card-price">$${parseFloat(p.price).toFixed(2)}</div>
          </div>
        </div>`).join('')}</div>`;
    }

    div.innerHTML = `
      <div class="ai-msg-avatar">✦</div>
      <div style="flex:1">
        <div class="ai-msg-bubble">${this.escapeHtml(text)}</div>
        ${productsHTML}
      </div>
    `;
    body.appendChild(div);
    this.scrollToBottom();
  },

  appendError(msg) {
    const body = document.getElementById('aiChatBody');
    const div = document.createElement('div');
    div.className = 'ai-error-msg';
    div.innerHTML = `<span>⚠</span> <span>${this.escapeHtml(msg)}</span>`;
    body.appendChild(div);
    this.scrollToBottom();
  },

  showTyping() {
    const body = document.getElementById('aiChatBody');
    const div = document.createElement('div');
    div.className = 'ai-msg ai-msg-assistant';
    div.id = 'aiTypingIndicator';
    div.innerHTML = `
      <div class="ai-msg-avatar">✦</div>
      <div class="ai-typing"><span></span><span></span><span></span></div>
    `;
    body.appendChild(div);
    this.scrollToBottom();
  },

  hideTyping() {
    document.getElementById('aiTypingIndicator')?.remove();
  },

  scrollToBottom() {
    const body = document.getElementById('aiChatBody');
    body.scrollTop = body.scrollHeight;
  },

  escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
  },

  // ── Public method: get a styling tip for a specific product ──
  // Call this from your product modal: AIAssistant.getProductTip(productId, containerEl)
  async getProductTip(productId, triggerBtn, resultEl) {
    triggerBtn.classList.add('loading');
    resultEl.classList.remove('visible');

    try {
      const res = await fetch(`${AI_API}/ai-assistant.php?action=outfit-tip`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ product_id: productId }),
      });
      const data = await res.json();

      if (!data.success) {
        resultEl.innerHTML = `<div class="ai-tip-result-label">⚠ AI Stylist</div>${this.escapeHtml(data.message || 'Could not generate tip right now.')}`;
        resultEl.classList.add('visible');
        return;
      }

      let productsHTML = '';
      if (data.data.products && data.data.products.length > 0) {
        productsHTML = `<div class="ai-product-cards" style="margin-top:12px">${data.data.products.map(p => `
          <div class="ai-product-card" onclick="window.openProductFromAI && window.openProductFromAI(${p.id})">
            <img src="${p.image}" alt="${this.escapeHtml(p.name)}" loading="lazy">
            <div class="ai-product-card-info">
              <div class="ai-product-card-name">${this.escapeHtml(p.name)}</div>
              <div class="ai-product-card-price">$${parseFloat(p.price).toFixed(2)}</div>
            </div>
          </div>`).join('')}</div>`;
      }

      resultEl.innerHTML = `
        <div class="ai-tip-result-label">✦ AI Stylist Says</div>
        ${this.escapeHtml(data.data.tip)}
        ${productsHTML}
      `;
      resultEl.classList.add('visible');

    } catch (err) {
      resultEl.innerHTML = `<div class="ai-tip-result-label">⚠ AI Stylist</div>Connection error — please try again.`;
      resultEl.classList.add('visible');
    } finally {
      triggerBtn.classList.remove('loading');
    }
  },
};

// ── Auto-init when DOM is ready ─────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  AIAssistant.init();
});
