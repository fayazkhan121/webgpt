/**
 * Advanced Features JavaScript
 * Chat sessions, search, export, quick prompts, etc.
 */

$(document).ready(function() {
    'use strict';
    
    const csrfToken = $('input[name="csrf_token"]').val();
    let currentSessionId = null;
    
    // Load chat sessions - make it globally accessible
    window.loadSessions = function() {
        $.ajax({
            url: 'api/sessions.php',
            method: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    const sessionsList = $('#chatSessionsList');
                    sessionsList.empty();
                    
                    if (response.sessions.length === 0) {
                        sessionsList.append('<li class="nav-item"><span class="nav-link text-muted">No chats yet</span></li>');
                    } else {
                        response.sessions.forEach(session => {
                            const isActive = currentSessionId && currentSessionId == session.id;
                            const li = $('<li>').addClass('nav-item');
                            const a = $('<a>').addClass('nav-link' + (isActive ? ' active' : ''))
                                .attr('href', 'chat.php?session_id=' + session.id)
                                .data('session-id', session.id)
                                .html(`<i class="far fa-circle nav-icon"></i><p>${session.title || 'Untitled'}</p><span class="badge badge-info right">${session.message_count || 0}</span>`);
                            
                            li.append(a);
                            sessionsList.append(li);
                        });
                    }
                }
            }
        });
    };
    
    // Load specific session
    function loadSession(sessionId) {
        currentSessionId = sessionId;
        window.location.href = 'chat.php?session_id=' + sessionId;
    }
    
    // New Chat
    $('#newChatBtn').on('click', function(e) {
        e.preventDefault();
        $.ajax({
            url: 'api/sessions.php',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({
                csrf_token: csrfToken,
                title: 'New Chat'
            }),
            success: function(response) {
                if (response.success) {
                    if (typeof showToast !== 'undefined') {
                        showToast('New chat created!', 'success');
                    }
                    setTimeout(() => {
                        window.location.href = 'chat.php';
                    }, 500);
                }
            },
            error: function() {
                if (typeof showToast !== 'undefined') {
                    showToast('Failed to create new chat', 'error');
                }
            }
        });
    });
    
    // Toggle chat sessions list
    $('#chatSessionsToggle').on('click', function(e) {
        e.preventDefault();
        $('#chatSessionsList').slideToggle();
        $(this).find('.right').toggleClass('fa-angle-left fa-angle-down');
    });
    
    // Search functionality
    $('#searchBtn').on('click', function() {
        $('#searchBar').slideToggle();
        $('#searchInput').focus();
    });
    
    $('#closeSearchBtn').on('click', function() {
        $('#searchBar').slideUp();
        $('#searchInput').val('');
        $('.search-highlight').removeClass('search-highlight');
    });
    
    $('#searchInput').on('input', function() {
        const query = $(this).val().toLowerCase();
        if (query === '') {
            $('.search-highlight').removeClass('search-highlight');
            return;
        }
        
        $('.message-content').each(function() {
            const text = $(this).text().toLowerCase();
            const html = $(this).html();
            
            if (text.includes(query)) {
                const regex = new RegExp(`(${query})`, 'gi');
                $(this).html(html.replace(regex, '<span class="search-highlight">$1</span>'));
            }
        });
    });
    
    // Export chat
    $('#exportBtn').on('click', function() {
        const format = prompt('Export format:\n1. JSON\n2. TXT\n\nEnter 1 or 2:', '1');
        if (format) {
            let url = 'api/export.php?format=' + (format === '1' ? 'json' : 'txt');
            if (currentSessionId) {
                url += '&session_id=' + currentSessionId;
            }
            if (typeof showToast !== 'undefined') {
                showToast('Exporting chat history...', 'info');
            }
            window.location.href = url;
        }
    });
    
    // Clear chat
    $('#clearChatBtn').on('click', function() {
        if (confirm('Are you sure you want to clear this chat? This action cannot be undone.')) {
            $('#chatMessages').empty();
            $('#chatMessages').html('<div class="welcome-message"><h2>Welcome to Web GPT</h2><p>Start a conversation by typing a message below.</p></div>');
            if (typeof showToast !== 'undefined') {
                showToast('Chat cleared successfully', 'success');
            }
        }
    });
    
    // Quick Prompts - Modal
    $('#promptsToggle').on('click', function() {
        $('#promptsModal').modal('show');
    });
    
    $('.prompt-btn').on('click', function() {
        const prompt = $(this).data('prompt');
        const currentText = $('#messageInput').val();
        $('#messageInput').val(prompt + (currentText ? ' ' + currentText : ''));
        $('#messageInput').focus();
        $('#promptsModal').modal('hide');
    });
    
    // Toggle API key visibility
    $('#toggleApiKey').on('click', function() {
        const input = $('#api_key');
        const icon = $(this).find('i');
        if (input.attr('type') === 'password') {
            input.attr('type', 'text');
            icon.removeClass('fa-eye').addClass('fa-eye-slash');
        } else {
            input.attr('type', 'password');
            icon.removeClass('fa-eye-slash').addClass('fa-eye');
        }
    });
    
    // Character counter - will be handled by inline script in chat.php
    // This is kept for backward compatibility
    if (typeof window.updateCharCount === 'function') {
        $(document).on('input keyup paste', '#messageInput', function() {
            window.updateCharCount();
        });
    }
    
    // Copy message functionality
    $(document).on('click', '.copy-message-btn', function() {
        const message = $(this).closest('.message').find('.message-content').text();
        navigator.clipboard.writeText(message).then(() => {
            $(this).html('<i class="fas fa-check"></i>');
            setTimeout(() => {
                $(this).html('<i class="fas fa-copy"></i>');
            }, 2000);
        });
    });
    
    // Add copy button to messages
    function addMessageActions() {
        $('.message').each(function() {
            if ($(this).find('.message-actions').length === 0) {
                const actions = $('<div>').addClass('message-actions');
                const copyBtn = $('<button>').addClass('message-action-btn copy-message-btn')
                    .html('<i class="fas fa-copy"></i>')
                    .attr('title', 'Copy message');
                actions.append(copyBtn);
                $(this).append(actions);
            }
        });
    }
    
    // Initialize
    window.loadSessions();
    addMessageActions();
    
    // Re-add actions when new messages are added
    const observer = new MutationObserver(function() {
        addMessageActions();
    });
    
    const chatMessages = document.getElementById('chatMessages');
    if (chatMessages) {
        observer.observe(chatMessages, { childList: true, subtree: true });
    }
});
