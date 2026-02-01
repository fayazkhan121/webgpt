/**
 * Custom JavaScript for Web GPT
 */

$(document).ready(function() {
    // Auto-resize textarea
    $('textarea').on('input', function() {
        this.style.height = 'auto';
        this.style.height = Math.min(this.scrollHeight, 200) + 'px';
    });
    
    // Scroll to bottom of chat
    function scrollToBottom() {
        const chatMessages = document.getElementById('chatMessages');
        if (chatMessages) {
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }
    }
    
    // Scroll on page load
    scrollToBottom();
    
    // Auto-scroll when new messages are added
    const observer = new MutationObserver(scrollToBottom);
    const chatMessages = document.getElementById('chatMessages');
    if (chatMessages) {
        observer.observe(chatMessages, { childList: true, subtree: true });
    }
});
