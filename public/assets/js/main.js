// Auto-scroll to bottom of chat when page loads
document.addEventListener('DOMContentLoaded', function() {
    const chatbox = document.getElementById('chatbox');
    scrollToBottom(chatbox);
    
    // Focus on input field
    const messageInput = document.getElementById('messageInput');
    if (messageInput) {
        messageInput.focus();
    }
});

// Function to scroll to bottom of chat
function scrollToBottom(element) {
    if (element) {
        element.scrollTop = element.scrollHeight;
    }
}

// Handle form submission
const chatForm = document.getElementById('chatForm');
if (chatForm) {
    chatForm.addEventListener('submit', function(e) {
        const messageInput = document.getElementById('messageInput');
        
        // Validate message input
        if (messageInput && messageInput.value.trim() === '') {
            e.preventDefault();
            messageInput.focus();
            return false;
        }
    });
}

// Add Enter key support
const messageInput = document.getElementById('messageInput');
if (messageInput) {
    messageInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            chatForm.submit();
        }
    });
}

// Auto-scroll on new messages
const chatbox = document.getElementById('chatbox');
if (chatbox) {
    const observer = new MutationObserver(function(mutations) {
        scrollToBottom(chatbox);
    });
    
    observer.observe(chatbox, {
        childList: true,
        subtree: true
    });
}
