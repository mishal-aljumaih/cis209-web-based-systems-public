/**
 * Project: Rakeeza Physio & Rehab Web System
 * Tier: Presentation Layer / Smart Chat Client Controller
 * Description: Client logic for Layer A (MySQL) + Layer B (Gemini AI) hybrid assistant.
 *              Handles POST requests with CSRF, character countdown, and typing simulation.
 */

(function () {
    'use strict';

    function initSmartChat() {
        const chatRoot = document.getElementById('rakeeza-smart-chat');
        if (!chatRoot) return;

        const bodyEl = chatRoot.querySelector('.chat-widget__body');
        const formEl = chatRoot.querySelector('#smart-chat-form');
        const inputEl = chatRoot.querySelector('#smart-chat-input');
        const charCountEl = chatRoot.querySelector('#smart-char-count');
        const quotaBadgeEl = chatRoot.querySelector('#smart-quota-badge');
        const quickChips = chatRoot.querySelectorAll('.smart-quick-chip');
        const apiUrl = chatRoot.dataset.apiUrl || '/public/chat/smart_api.php';
        const csrfToken = chatRoot.dataset.csrf || '';
        const currentLang = document.documentElement.getAttribute('lang') || 'ar';
        const isAr = (currentLang === 'ar');

        let isSubmitting = false;

        function scrollToBottom() {
            if (!bodyEl) return;
            requestAnimationFrame(() => {
                bodyEl.scrollTop = bodyEl.scrollHeight;
            });
        }

        function formatTime() {
            const now = new Date();
            const h = String(now.getHours()).padStart(2, '0');
            const m = String(now.getMinutes()).padStart(2, '0');
            return `${h}:${m}`;
        }

        function appendUserBubble(text) {
            const bubble = document.createElement('div');
            bubble.className = 'chat-bubble chat-bubble--user';

            const p = document.createElement('div');
            p.className = 'chat-bubble__text';
            p.textContent = text;

            const footer = document.createElement('div');
            footer.className = 'chat-bubble__footer';
            footer.innerHTML = `<span>${formatTime()}</span>`;

            bubble.appendChild(p);
            bubble.appendChild(footer);
            bodyEl.appendChild(bubble);
            scrollToBottom();
        }

        function appendBotBubble(text, layer, time) {
            const bubble = document.createElement('div');
            bubble.className = 'chat-bubble chat-bubble--bot';

            // Optional layer badge
            if (layer) {
                const badge = document.createElement('span');
                badge.className = 'chat-bubble__badge';
                if (layer === 'keyword') {
                    badge.textContent = isAr ? '🔍 بيانات العيادة (Layer A)' : '🔍 Clinic Data (Layer A)';
                    badge.classList.add('chat-bubble__badge--keyword');
                } else if (layer === 'gemini') {
                    badge.textContent = isAr ? '✨ استشارة ذكية (Layer B)' : '✨ AI Consultation (Layer B)';
                    badge.classList.add('chat-bubble__badge--gemini');
                } else {
                    badge.textContent = isAr ? 'ℹ️ نظام الدعم' : 'ℹ️ System';
                }
                bubble.appendChild(badge);
            }

            const p = document.createElement('div');
            p.className = 'chat-bubble__text';
            p.textContent = text;

            const footer = document.createElement('div');
            footer.className = 'chat-bubble__footer';
            footer.innerHTML = `<span>${time || formatTime()}</span>`;

            bubble.appendChild(p);
            bubble.appendChild(footer);
            bodyEl.appendChild(bubble);
            scrollToBottom();
        }

        function showTypingIndicator() {
            const typing = document.createElement('div');
            typing.className = 'chat-typing';
            typing.id = 'smart-typing-indicator';
            typing.innerHTML = `
                <span class="chat-typing__dot"></span>
                <span class="chat-typing__dot"></span>
                <span class="chat-typing__dot"></span>
            `;
            bodyEl.appendChild(typing);
            scrollToBottom();
        }

        function hideTypingIndicator() {
            const typing = document.getElementById('smart-typing-indicator');
            if (typing) typing.remove();
        }

        // Character counter
        if (inputEl && charCountEl) {
            inputEl.addEventListener('input', function () {
                const len = inputEl.value.length;
                charCountEl.textContent = `${len} / 500`;
                if (len > 500) {
                    charCountEl.style.color = 'var(--clr-danger, #EF4444)';
                } else {
                    charCountEl.style.color = '';
                }
            });
        }

        // Quick chip clicks
        quickChips.forEach(chip => {
            chip.addEventListener('click', function () {
                const prompt = chip.dataset.prompt || chip.textContent.trim();
                if (inputEl) {
                    inputEl.value = prompt;
                    inputEl.focus();
                    if (charCountEl) charCountEl.textContent = `${prompt.length} / 500`;
                }
            });
        });

        // Form submit
        if (formEl) {
            formEl.addEventListener('submit', function (e) {
                e.preventDefault();
                if (isSubmitting) return;

                const text = inputEl ? inputEl.value.trim() : '';
                if (!text) return;

                if (text.length > 500) {
                    alert(isAr ? 'الرسالة تتجاوز 500 حرف.' : 'Message exceeds 500 characters.');
                    return;
                }

                appendUserBubble(text);
                inputEl.value = '';
                if (charCountEl) charCountEl.textContent = '0 / 500';

                isSubmitting = true;
                showTypingIndicator();

                const formData = new FormData();
                formData.append('message', text);
                formData.append('csrf_token', csrfToken);

                fetch(apiUrl, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-CSRF-Token': csrfToken
                    }
                })
                    .then(res => res.json())
                    .then(data => {
                        hideTypingIndicator();
                        isSubmitting = false;

                        if (data && data.status === 'success') {
                            appendBotBubble(data.reply, data.layer, data.timestamp);
                            if (data.usage && quotaBadgeEl) {
                                quotaBadgeEl.textContent = isAr
                                    ? `الرسائل المتبقية: ${data.usage.remaining} من ${data.usage.limit}`
                                    : `Remaining messages: ${data.usage.remaining} of ${data.usage.limit}`;
                            }
                        } else {
                            const err = data.message || (isAr ? 'تعذر الحصول على الرد.' : 'Error getting reply.');
                            appendBotBubble(err, 'fallback');
                        }
                    })
                    .catch(() => {
                        hideTypingIndicator();
                        isSubmitting = false;
                        appendBotBubble(
                            isAr ? 'تعذر الاتصال بالخادم. يرجى التحقق من اتصالك والمحاولة لاحقاً.' : 'Connection error. Please try again.',
                            'fallback'
                        );
                    });
            });
        }

        // Initial scroll
        scrollToBottom();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initSmartChat);
    } else {
        initSmartChat();
    }
})();
