//js 
function editTitle(element) {
        const sessionId = element.getAttribute('data-session-id');
        const currentTitle = element.textContent.trim();
        
        // Create input field
        const input = document.createElement('input');
        input.type = 'text';
        input.value = currentTitle;
        input.maxLength = 30;
        input.className = 'chat-title-input';
        input.style.cssText = 'width: 100%; background: var(--color-background); color: var(--color-text); border: 1px solid var(--color-primary); padding: 4px 8px; border-radius: 4px; font-size: inherit; font-family: inherit; text-align: left; direction: ltr;';
        
        // Replace span with input
        element.replaceWith(input);
        input.focus();
        
        // Set cursor at the beginning
        setTimeout(() => {
            input.setSelectionRange(-1, -1);
            input.scrollLeft = 0;
        }, 0);
        
        // Save on Enter or blur
        const saveTitle = () => {
            const newTitle = input.value.trim();
            if (newTitle && newTitle !== currentTitle) {
                // Send update to server
                const form = document.createElement('form');
                form.method = 'POST';
                form.style.display = 'none';
                
                const sessionInput = document.createElement('input');
                sessionInput.type = 'hidden';
                sessionInput.name = 'update_title_session_id';
                sessionInput.value = sessionId;
                
                const titleInput = document.createElement('input');
                titleInput.type = 'hidden';
                titleInput.name = 'update_title';
                titleInput.value = newTitle;
                
                form.appendChild(sessionInput);
                form.appendChild(titleInput);
                document.body.appendChild(form);
                form.submit();
            } else {
                // Restore original
                const span = document.createElement('span');
                span.className = 'chat-title';
                span.setAttribute('data-session-id', sessionId);
                span.setAttribute('ondblclick', 'editTitle(this)');
                span.setAttribute('title', 'Double-click to edit');
                span.textContent = currentTitle;
                input.replaceWith(span);
            }
        };
        
        input.addEventListener('blur', saveTitle);
        input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                saveTitle();
            } else if (e.key === 'Escape') {
                // Restore original without saving
                const span = document.createElement('span');
                span.className = 'chat-title';
                span.setAttribute('data-session-id', sessionId);
                span.setAttribute('ondblclick', 'editTitle(this)');
                span.setAttribute('title', 'Double-click to edit');
                span.textContent = currentTitle;
                input.replaceWith(span);
            }
        });
}

// Auto-scroll chatbox to bottom on new messages
function scrollToBottom(element) {
    if (element) {
        element.scrollTop = element.scrollHeight;
    }
}

// Initialize auto-scroll when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    const messagesContainer = document.querySelector('.messages-container');
    
    if (messagesContainer) {
        // Scroll to bottom on page load
        scrollToBottom(messagesContainer);
        
        // Auto-scroll on new messages
        const observer = new MutationObserver(function(mutations) {
            scrollToBottom(messagesContainer);
        });
        
        observer.observe(messagesContainer, {
            childList: true,
            subtree: true
        });
    }
});