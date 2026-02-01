/**
 * Advanced UI Enhancements
 * Additional interactive features
 */

(function() {
    'use strict';
    
    // Scroll to bottom button
    function initScrollToBottom() {
        const chatMessages = document.getElementById('chatMessages');
        if (!chatMessages) return;
        
        const scrollBtn = document.createElement('button');
        scrollBtn.className = 'scroll-to-bottom';
        scrollBtn.innerHTML = '↓';
        scrollBtn.title = 'Scroll to bottom';
        scrollBtn.onclick = () => {
            chatMessages.scrollTo({ top: chatMessages.scrollHeight, behavior: 'smooth' });
        };
        
        document.body.appendChild(scrollBtn);
        
        chatMessages.addEventListener('scroll', () => {
            const isAtBottom = chatMessages.scrollHeight - chatMessages.scrollTop <= chatMessages.clientHeight + 100;
            scrollBtn.classList.toggle('visible', !isAtBottom);
        });
    }
    
    // Character counter for input
    function initCharCounter() {
        const messageInput = document.getElementById('messageInput');
        if (!messageInput) return;
        
        const counter = document.createElement('div');
        counter.className = 'input-char-count';
        counter.textContent = '0 / 10000';
        
        const wrapper = messageInput.closest('.input-wrapper');
        if (wrapper) {
            wrapper.appendChild(counter);
            
            messageInput.addEventListener('input', () => {
                const length = messageInput.value.length;
                counter.textContent = `${length} / 10000`;
                counter.style.color = length > 9000 ? 'var(--error)' : 'var(--text-tertiary)';
            });
        }
    }
    
    // Copy message functionality
    function initCopyButtons() {
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('copy-message-btn')) {
                const message = e.target.closest('.message');
                const content = message.querySelector('.message-content');
                const text = content.textContent || content.innerText;
                
                navigator.clipboard.writeText(text).then(() => {
                    e.target.textContent = 'Copied!';
                    setTimeout(() => {
                        e.target.textContent = 'Copy';
                    }, 2000);
                });
            }
        });
    }
    
    // Keyboard shortcuts
    function initKeyboardShortcuts() {
        document.addEventListener('keydown', (e) => {
            // Ctrl/Cmd + K for new chat
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault();
                const newChatBtn = document.getElementById('newChatBtn');
                if (newChatBtn) newChatBtn.click();
            }
            
            // Escape to close modals
            if (e.key === 'Escape') {
                const modals = document.querySelectorAll('.modal.active');
                modals.forEach(modal => modal.classList.remove('active'));
            }
        });
    }
    
    // Smooth scroll behavior
    function initSmoothScroll() {
        const chatMessages = document.getElementById('chatMessages');
        if (chatMessages) {
            chatMessages.style.scrollBehavior = 'smooth';
        }
    }
    
    // Initialize all enhancements
    document.addEventListener('DOMContentLoaded', () => {
        initScrollToBottom();
        initCharCounter();
        initCopyButtons();
        initKeyboardShortcuts();
        initSmoothScroll();
    });
    
})();
