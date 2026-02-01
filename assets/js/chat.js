/**
 * Chat JavaScript for AdminLTE
 * Handles chat functionality and API interactions
 */

$(document).ready(function() {
    'use strict';
    
    const chatForm = $('#chatForm');
    const messageInput = $('#messageInput');
    const chatMessages = $('#chatMessages');
    const sendBtn = $('#sendBtn');
    let conversationHistory = [];
    let isProcessing = false;
    
    // Auto-resize textarea
    messageInput.on('input', function() {
        this.style.height = 'auto';
        this.style.height = Math.min(this.scrollHeight, 200) + 'px';
        
        // Trigger character count update
        if (typeof updateCharCount === 'function') {
            updateCharCount();
        }
    });
    
    // Scroll to bottom
    function scrollToBottom() {
        chatMessages.scrollTop(chatMessages[0].scrollHeight);
    }
    
    // Add message to UI with markdown support
    function addMessageToUI(role, content, isError = false) {
        const messageDiv = $('<div>').addClass(`message ${role} ${isError ? 'error' : ''}`);
        
        const contentDiv = $('<div>').addClass('message-content');
        
        // Render markdown for assistant messages
        if (role === 'assistant' && typeof MarkdownRenderer !== 'undefined') {
            contentDiv.html(MarkdownRenderer.render(content));
        } else {
            contentDiv.html($('<p>').text(content));
        }
        
        const timeDiv = $('<div>').addClass('message-time').text(new Date().toLocaleString());
        
        messageDiv.append(contentDiv).append(timeDiv);
        
        // Remove welcome message if exists
        chatMessages.find('.welcome-message').remove();
        
        chatMessages.append(messageDiv);
        scrollToBottom();
        
        // Highlight code blocks
        highlightCodeBlocks(messageDiv);
    }
    
    // Syntax highlighting for code blocks
    function highlightCodeBlocks(container) {
        container.find('pre.code-block code').each(function() {
            $(this).addClass('highlighted');
            const copyBtn = $('<button>').addClass('copy-code-btn').text('Copy');
            copyBtn.on('click', function() {
                navigator.clipboard.writeText($(this).siblings('code').text());
                $(this).text('Copied!');
                setTimeout(() => $(this).text('Copy'), 2000);
            });
            $(this).parent().css('position', 'relative').append(copyBtn);
        });
    }
    
    // Add typing indicator
    function addTypingIndicator() {
        const typingId = 'typing-' + Date.now();
        const messageDiv = $('<div>').attr('id', typingId).addClass('message assistant typing');
        const contentDiv = $('<div>').addClass('message-content').html('<p>Thinking...</p>');
        messageDiv.append(contentDiv);
        chatMessages.append(messageDiv);
        scrollToBottom();
        return typingId;
    }
    
    // Remove typing indicator
    function removeTypingIndicator(id) {
        $('#' + id).remove();
    }
    
    // Set form disabled state
    function setFormDisabled(disabled) {
        isProcessing = disabled;
        messageInput.prop('disabled', disabled);
        sendBtn.prop('disabled', disabled);
        
        if (disabled) {
            sendBtn.html('<i class="fas fa-spinner fa-spin"></i> Sending...');
            sendBtn.addClass('disabled');
        } else {
            sendBtn.html('<i class="fas fa-paper-plane"></i> Send');
            sendBtn.removeClass('disabled');
        }
    }
    
    // Handle form submission
    chatForm.on('submit', async function(e) {
        e.preventDefault();
        
        if (isProcessing) return;
        
        const message = messageInput.val().trim();
        if (!message) return;
        
        // Add user message to UI
        addMessageToUI('user', message);
        
        // Clear input
        messageInput.val('');
        messageInput.css('height', 'auto');
        
        // Update character count
        if (typeof updateCharCount === 'function') {
            updateCharCount();
        }
        
        // Disable form
        setFormDisabled(true);
        
        // Add typing indicator
        const typingId = addTypingIndicator();
        
        try {
            // Get CSRF token
            const csrfToken = $('input[name="csrf_token"]').val();
            
            // Prepare conversation history for API
            const historyForAPI = conversationHistory.map(msg => ({
                role: msg.role,
                content: msg.content
            }));
            
            // Add current message to history
            historyForAPI.push({
                role: 'user',
                content: message
            });
            
            // Get current session ID
            let currentSessionId = $('#currentSessionId').val() || null;
            if (currentSessionId === '') currentSessionId = null;
            
            console.log('Sending message with session_id:', currentSessionId);
            
            // Make API request
            const response = await fetch('api/chat.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    message: message,
                    history: historyForAPI,
                    session_id: currentSessionId,
                    csrf_token: csrfToken
                })
            });
            
            const data = await response.json();
            
            console.log('API Response:', data);
            
            // Remove typing indicator
            removeTypingIndicator(typingId);
            
            if (data.success) {
                // Add assistant response to UI
                addMessageToUI('assistant', data.message);
                
                // Update session ID if returned from server
                if (data.session_id) {
                    const currentSessionId = $('#currentSessionId').val();
                    $('#currentSessionId').val(data.session_id);
                    
                    // If this is the first message and no session ID was set, reload to show history
                    if (!currentSessionId || currentSessionId === '') {
                        // Small delay to ensure message is saved, then reload
                        setTimeout(() => {
                            window.location.href = 'chat.php?session_id=' + data.session_id;
                        }, 1000);
                        return; // Don't continue processing
                    }
                    
                    // Update URL without reload if session ID changed
                    const urlParams = new URLSearchParams(window.location.search);
                    if (urlParams.get('session_id') !== data.session_id.toString()) {
                        urlParams.set('session_id', data.session_id);
                        window.history.replaceState({}, '', 'chat.php?' + urlParams.toString());
                    }
                }
                
                // Show success toast
                if (typeof showToast !== 'undefined') {
                    showToast('Message sent successfully!', 'success', 2000);
                }
                
                // Update conversation history
                conversationHistory.push({
                    role: 'user',
                    content: message
                });
                conversationHistory.push({
                    role: 'assistant',
                    content: data.message
                });
                
                // Reload sidebar sessions if function exists
                if (typeof loadSessions === 'function') {
                    setTimeout(loadSessions, 500);
                }
            } else {
                // Show error message
                addMessageToUI('assistant', 'Error: ' + data.message, true);
                
                // Show error toast
                if (typeof showToast !== 'undefined') {
                    showToast('Error: ' + data.message, 'error', 4000);
                }
            }
            
        } catch (error) {
            console.error('Chat error:', error);
            removeTypingIndicator(typingId);
            addMessageToUI('assistant', 'An error occurred. Please try again.', true);
        } finally {
            setFormDisabled(false);
            messageInput.focus();
        }
    });
    
    // Scroll on page load
    scrollToBottom();
});
