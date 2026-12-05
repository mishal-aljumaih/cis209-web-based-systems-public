/**
 * Project: Rakeeza Physio & Rehab Web System
 * Tier: Presentation Layer / Chatbot Client Logic
 * Description: Interactive controller for WhatsApp-style button-based guest chatbot.
 *              Fetches nodes from api.php, renders chat bubbles, and manages navigation.
 */

(function () {
    'use strict';

    function initChatbot() {
        const launcher = document.querySelector('.chat-launcher');
        const widget = document.querySelector('.chat-widget');
        const fullscreenContainer = document.querySelector('.chat-fullscreen-container');

        // Target root could be the floating widget or the fullscreen container
        const chatRoot = widget || fullscreenContainer;
        if (!chatRoot) return;

        const bodyEl = chatRoot.querySelector('.chat-widget__body');
        const optionsEl = chatRoot.querySelector('.chat-widget__options');
        const apiUrl = chatRoot.dataset.apiUrl || '/public/chat/api.php';
        const currentLang = document.documentElement.getAttribute('lang') || 'ar';

        let currentNodeId = 1;
        let historyStack = [];
        let isTyping = false;

        // Toggle Widget
        if (launcher && widget) {
            launcher.addEventListener('click', function (e) {
                e.preventDefault();
                toggleChat();
            });

            // Close button inside header
            const closeBtn = widget.querySelector('[data-chat-action="close"]');
            if (closeBtn) {
                closeBtn.addEventListener('click', function () {
                    setChatOpen(false);
                });
            }
        }

        // Restart button inside header
        const restartBtn = chatRoot.querySelector('[data-chat-action="restart"]');
        if (restartBtn) {
            restartBtn.addEventListener('click', function () {
                restartChat();
            });
        }

        function setChatOpen(open) {
            if (!widget) return;
            if (open) {
                widget.classList.add('chat-widget--open');
                if (launcher) launcher.setAttribute('aria-expanded', 'true');
                // If body is empty, load root
                if (!bodyEl.querySelector('.chat-bubble')) {
                    loadNode(1, false);
                } else {
                    scrollToBottom();
                }
            } else {
                widget.classList.remove('chat-widget--open');
                if (launcher) launcher.setAttribute('aria-expanded', 'false');
            }
        }

        function toggleChat() {
            if (!widget) return;
            const isOpen = widget.classList.contains('chat-widget--open');
            setChatOpen(!isOpen);
        }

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

        function appendBotBubble(text, time) {
            const bubble = document.createElement('div');
            bubble.className = 'chat-bubble chat-bubble--bot';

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
            typing.id = 'chat-typing-indicator';
            typing.innerHTML = `
                <span class="chat-typing__dot"></span>
                <span class="chat-typing__dot"></span>
                <span class="chat-typing__dot"></span>
            `;
            bodyEl.appendChild(typing);
            scrollToBottom();
        }

        function hideTypingIndicator() {
            const typing = document.getElementById('chat-typing-indicator');
            if (typing) typing.remove();
        }

        function renderOptions(data) {
            optionsEl.innerHTML = '';

            const btnGroup = document.createElement('div');
            btnGroup.className = 'chat-btn-group';

            // 1. If leaf node with action_url, render primary action link
            if (data.node.action_url && data.node.node_type === 'link') {
                const actionBtn = document.createElement('a');
                actionBtn.className = 'chat-btn-option chat-btn-option--action';
                actionBtn.href = data.node.action_url;
                if (data.node.action_url.startsWith('http')) {
                    actionBtn.target = '_blank';
                    actionBtn.rel = 'noopener noreferrer';
                }
                const icon = data.node.action_url.includes('maps.google') ? '📍 ' : '↗ ';
                actionBtn.textContent = icon + (data.nav_labels.open_link || 'الانتقال للرابط');
                btnGroup.appendChild(actionBtn);
            }

            // 2. Child option buttons
            if (Array.isArray(data.options) && data.options.length > 0) {
                data.options.forEach(opt => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'chat-btn-option';
                    btn.dataset.nodeId = opt.id;
                    btn.dataset.title = opt.title;

                    const titleSpan = document.createElement('span');
                    titleSpan.textContent = opt.title;
                    btn.appendChild(titleSpan);

                    const arrow = document.createElement('span');
                    arrow.textContent = currentLang === 'ar' ? '←' : '→';
                    arrow.style.opacity = '0.6';
                    btn.appendChild(arrow);

                    btn.addEventListener('click', function () {
                        if (isTyping) return;
                        appendUserBubble(opt.title);
                        loadNode(opt.id, true);
                    });

                    btnGroup.appendChild(btn);
                });
            }

            optionsEl.appendChild(btnGroup);

            // 3. Navigation controls: Back & Main Menu (if not root)
            if (!data.is_root) {
                const navRow = document.createElement('div');
                navRow.className = 'chat-nav-row';

                // Back button
                const backBtn = document.createElement('button');
                backBtn.type = 'button';
                backBtn.className = 'chat-btn-nav';
                backBtn.textContent = '🔙 ' + (data.nav_labels.back || 'رجوع');
                backBtn.addEventListener('click', function () {
                    if (isTyping) return;
                    handleBack(data.node.parent_id);
                });
                navRow.appendChild(backBtn);

                // Main menu button
                const homeBtn = document.createElement('button');
                homeBtn.type = 'button';
                homeBtn.className = 'chat-btn-nav';
                homeBtn.textContent = '🏠 ' + (data.nav_labels.main_menu || 'الرئيسية');
                homeBtn.addEventListener('click', function () {
                    if (isTyping) return;
                    loadNode(1, true);
                });
                navRow.appendChild(homeBtn);

                optionsEl.appendChild(navRow);
            }

            // 4. Smart Assistant Login CTA Box
            if (data.smart_assistant) {
                const cta = document.createElement('a');
                cta.className = 'chat-smart-cta';
                cta.href = data.smart_assistant.url;

                const header = document.createElement('div');
                header.className = 'chat-smart-cta__header';
                header.innerHTML = `<span>${data.smart_assistant.label}</span> <span class="chat-smart-cta__badge">PRO</span>`;

                const desc = document.createElement('div');
                desc.className = 'chat-smart-cta__desc';
                desc.textContent = data.smart_assistant.hint;

                cta.appendChild(header);
                cta.appendChild(desc);
                optionsEl.appendChild(cta);
            }
        }

        function handleBack(parentId) {
            if (historyStack.length > 0) {
                historyStack.pop(); // Remove current
                const prevId = historyStack.pop() || parentId || 1;
                loadNode(prevId, false);
            } else if (parentId) {
                loadNode(parentId, false);
            } else {
                loadNode(1, false);
            }
        }

        function restartChat() {
            historyStack = [];
            bodyEl.innerHTML = '';
            loadNode(1, false);
        }

        function loadNode(nodeId, pushHistory) {
            if (isTyping) return;
            isTyping = true;
            showTypingIndicator();

            if (pushHistory) {
                historyStack.push(currentNodeId);
            }
            currentNodeId = nodeId;

            const url = `${apiUrl}?node_id=${encodeURIComponent(nodeId)}&lang=${encodeURIComponent(currentLang)}`;

            fetch(url, {
                headers: { 'Accept': 'application/json' },
                cache: 'no-store'
            })
                .then(res => {
                    if (!res.ok) throw new Error('Network error: ' + res.status);
                    return res.json();
                })
                .then(data => {
                    // Small simulated typing delay for pleasant conversational feel
                    setTimeout(() => {
                        hideTypingIndicator();
                        isTyping = false;
                        if (data && data.status === 'success') {
                            appendBotBubble(data.node.message, data.timestamp);
                            renderOptions(data);
                        } else {
                            appendBotBubble(currentLang === 'ar' ? 'عذراً، حدث خطأ في استرجاع المعلومات.' : 'Sorry, failed to retrieve info.');
                        }
                    }, 280);
                })
                .catch(err => {
                    hideTypingIndicator();
                    isTyping = false;
                    appendBotBubble(currentLang === 'ar' ? 'تعذر الاتصال بالخدمة حالياً.' : 'Connection error. Please try again.');
                });
        }

        // Auto-load root node if fullscreen container
        if (fullscreenContainer) {
            loadNode(1, false);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initChatbot);
    } else {
        initChatbot();
    }
})();
