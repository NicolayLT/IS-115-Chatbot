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

// User Settings Modal
function openUserSettings() {
    const modal = document.getElementById('userSettingsModal');
    if (modal) {
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
    }
}

function closeUserSettings() {
    const modal = document.getElementById('userSettingsModal');
    if (modal) {
        modal.classList.remove('active');
        document.body.style.overflow = '';
        
        // Hide password change form and reset button text
        const form = document.getElementById('password-change-form');
        const button = document.querySelector('.change-password-btn');
        if (form && button) {
            form.style.display = 'none';
            button.textContent = 'Change Password';
            // Clear form fields
            form.querySelectorAll('input').forEach(input => input.value = '');
        }
    }
}

function switchModalPage(pageName) {
    // Hide all pages
    document.querySelectorAll('.modal-page').forEach(page => {
        page.classList.remove('active');
    });
    
    // Remove active from all nav items
    document.querySelectorAll('.modal-nav-item').forEach(item => {
        item.classList.remove('active');
    });
    
    // Show selected page
    const selectedPage = document.getElementById('modal-page-' + pageName);
    if (selectedPage) {
        selectedPage.classList.add('active');
    }
    
    // Add active to clicked nav item
    Event.currentTarget.classList.add('active');
}

function scrollToSection(sectionName) {
    // Remove active from all nav items
    document.querySelectorAll('.modal-nav-item').forEach(item => {
        item.classList.remove('active');
    });
    
    // Add active to clicked nav item
    event.currentTarget.classList.add('active');
    
    // Scroll to section
    const section = document.getElementById('section-' + sectionName);
    if (section) {
        section.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
    
    // Prevent default anchor behavior
    event.preventDefault();
}

// Close modal when clicking outside
window.addEventListener('click', function(event) {
    const modal = document.getElementById('userSettingsModal');
    if (event.target === modal) {
        closeUserSettings();
    }
});

// Close modal on Escape key
window.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeUserSettings();
    }
});

// Toggle password change form
function togglePasswordChange() {
    const form = document.getElementById('password-change-form');
    const button = document.querySelector('.change-password-btn');
    
    if (form.style.display === 'none') {
        form.style.display = 'block';
        button.textContent = 'Hide Password';
    } else {
        form.style.display = 'none';
        button.textContent = 'Change Password';
        // Clear form fields
        form.querySelectorAll('input').forEach(input => input.value = '');
    }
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