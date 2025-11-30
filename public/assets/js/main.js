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
            button.textContent = __('change_password');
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

// Helper function to get translation
function __(key) {
    return (window.i18n && window.i18n[key]) || key;
}

// Toggle password change form
function togglePasswordChange() {
    const form = document.getElementById('password-change-form');
    const button = document.querySelector('.change-password-btn');
    
    if (form.style.display === 'none') {
        form.style.display = 'block';
        button.textContent = __('hide_password');
    } else {
        form.style.display = 'none';
        button.textContent = __('change_password');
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
    
    // Attach AJAX handler to chat form
    const chatForm = document.querySelector('.input-area form');
    if (chatForm) {
        console.log('Chat form found, attaching event listener');
        
        chatForm.addEventListener('submit', function(e) {
            console.log('Form submit event triggered');
            sendMessage(e);
        }, true);
        
        // Handle Enter key in textarea
        const textarea = chatForm.querySelector('textarea[name="message"]');
        if (textarea) {
            console.log('Textarea found');
            textarea.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    console.log('Enter key pressed, triggering submit');
                    const submitEvent = new Event('submit', { 
                        bubbles: true, 
                        cancelable: true 
                    });
                    chatForm.dispatchEvent(submitEvent);
                }
            });
        }
    } else {
        console.log('Chat form NOT found');
    }
});

// Handle message sending via AJAX
function sendMessage(event) {
    console.log('sendMessage called');
    event.preventDefault();
    event.stopPropagation();
    
    const form = event.target;
    const textarea = form.querySelector('textarea[name="message"]');
    const userMessage = textarea.value.trim();
    
    console.log('User message:', userMessage);
    
    if (!userMessage) return;
    
    const messagesContainer = document.querySelector('.messages-container');
    
    // Add user message immediately
    const userMessageDiv = document.createElement('div');
    userMessageDiv.className = 'message user';
    userMessageDiv.innerHTML = `<div class="message-content">${escapeHtml(userMessage).replace(/\n/g, '<br>')}</div>`;
    messagesContainer.appendChild(userMessageDiv);
    
    // Clear textarea
    textarea.value = '';
    textarea.style.height = 'auto';
    
    // Add loading indicator
    const loadingDiv = document.createElement('div');
    loadingDiv.className = 'message assistant loading';
    loadingDiv.innerHTML = `<div class="message-content"><div class="loading-dots"><span></span><span></span><span></span></div></div>`;
    messagesContainer.appendChild(loadingDiv);
    scrollToBottom(messagesContainer);
    
    console.log('Sending AJAX request...');
    
    const formData = new FormData();
    formData.append('message', userMessage);
    
    fetch('send_message.php', { method: 'POST', body: formData })
        .then(response => {
            console.log('Response received:', response.status);
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            // Get text first to debug JSON issues
            return response.text().then(text => {
                console.log('Raw response:', text);
                try {
                    return JSON.parse(text);
                } catch (e) {
                    console.error('JSON parse error:', e);
                    console.error('Response text:', text);
                    throw new Error('Invalid JSON response: ' + text.substring(0, 100));
                }
            });
        })
        .then(data => {
            console.log('Data received:', data);
            
            // Remove loading indicator if it still exists
            if (loadingDiv && loadingDiv.parentNode) {
                loadingDiv.remove();
            }
            
            if (data.success && data.formatted_response) {
                const aiMessageDiv = document.createElement('div');
                aiMessageDiv.className = 'message assistant';
                
                // Build message content with metadata
                let messageHtml = `<div class="message-content">${data.formatted_response}</div>`;
                
                // Add metadata display if available
                if (data.metadata) {
                    console.log('Metadata received:', data.metadata);
                    const metadataHtml = createMetadataHtml(data.metadata);
                    if (metadataHtml) {
                        messageHtml += metadataHtml;
                    }
                }
                
                aiMessageDiv.innerHTML = messageHtml;
                messagesContainer.appendChild(aiMessageDiv);
                
                // Add event listener for metadata toggle
                const metadataToggle = aiMessageDiv.querySelector('.metadata-toggle');
                if (metadataToggle) {
                    metadataToggle.addEventListener('click', function() {
                        const content = this.nextElementSibling;
                        const arrow = this.querySelector('.arrow');
                        content.classList.toggle('show');
                        this.classList.toggle('expanded');
                    });
                }
                
                scrollToBottom(messagesContainer);
                console.log('AI message added successfully');
            } else {
                console.error('Response missing formatted_response:', data);
                const errorDiv = document.createElement('div');
                errorDiv.className = 'message assistant';
                errorDiv.innerHTML = `<div class="message-content" style="color: #dc3545;">Error: ${data.error || 'No response received'}</div>`;
                messagesContainer.appendChild(errorDiv);
                scrollToBottom(messagesContainer);
            }
        })
        .catch(error => {
            console.error('Fetch error:', error);
            
            // Remove loading indicator if it still exists
            if (loadingDiv && loadingDiv.parentNode) {
                loadingDiv.remove();
            }
            
            const errorDiv = document.createElement('div');
            errorDiv.className = 'message assistant';
            errorDiv.innerHTML = `<div class="message-content" style="color: #dc3545;">Error: Unable to get response. ${error.message}</div>`;
            messagesContainer.appendChild(errorDiv);
            scrollToBottom(messagesContainer);
        });
    
    return false;
}
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Save user preferences
function savePreferences() {
    const language = document.getElementById('language_pref').value;
    const theme = document.getElementById('theme_pref').value;
    
    fetch('save_preferences.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `language=${language}&theme=${theme}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Store flag to show notification after reload
            sessionStorage.setItem('preferencesUpdated', 'true');
            // Reload page to apply language/theme changes
            location.reload();
        } else {
            alert('Error saving preferences: ' + (data.error || 'Unknown error'));
        }
    })
    .catch(error => {
        alert('Error: ' + error.message);
    });
}

// Check for preferences update notification on page load
document.addEventListener('DOMContentLoaded', function() {
    if (sessionStorage.getItem('preferencesUpdated') === 'true') {
        sessionStorage.removeItem('preferencesUpdated');
        // Get translated message
        const message = __('preferences_saved');
        // Show toast notification
        const toast = document.createElement('div');
        toast.textContent = message;
        toast.style.cssText = 'position:fixed;top:20px;left:50%;transform:translateX(-50%);background:#21808d;color:#fff;padding:14px 28px;border-radius:8px;font-weight:500;font-size:14px;text-align:center;box-shadow:0 4px 12px rgba(0,0,0,0.15);z-index:10000;';
        document.body.appendChild(toast);
        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transition = 'opacity 0.5s';
            setTimeout(() => toast.remove(), 500);
        }, 3000);
    }
});

// Show notification toast
function showNotification(message) {
    console.log('showNotification called:', message);
    const notification = document.createElement('div');
    notification.className = 'notification-toast';
    notification.textContent = message;
    notification.style.cssText = 'position:fixed;bottom:20px;left:50%;transform:translateX(-50%);background:#21808d;color:#fff;padding:12px 24px;border-radius:8px;font-weight:500;box-shadow:0 4px 6px rgba(0,0,0,0.1);z-index:10000;';
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.opacity = '0';
        notification.style.transition = 'opacity 0.3s';
        setTimeout(() => notification.remove(), 300);
    }, 2000);
}
function createMetadataHtml(metadata) {
    if (!metadata) return '';
    
    const hasSearch = metadata.searchQueries && metadata.searchQueries.length > 0;
    const hasSources = metadata.sources && metadata.sources.length > 0;
    const hasTokens = metadata.tokens && metadata.tokens.total > 0;
    
    if (!hasSearch && !hasSources && !hasTokens) return '';
    
    let sectionsHtml = '';
    
    if (hasTokens) {
        sectionsHtml += `
            <div class="metadata-section">
                <h4>📊 Token Usage</h4>
                <div class="token-stats">
                    <div class="token-stat">
                        <span class="label">Prompt:</span>
                        <span class="value">${metadata.tokens.prompt.toLocaleString()}</span>
                    </div>
                    <div class="token-stat">
                        <span class="label">Response:</span>
                        <span class="value">${metadata.tokens.response.toLocaleString()}</span>
                    </div>
                    <div class="token-stat">
                        <span class="label">Total:</span>
                        <span class="value">${metadata.tokens.total.toLocaleString()}</span>
                    </div>
                </div>
            </div>
        `;
    }
    
    if (hasSearch) {
        const queriesHtml = metadata.searchQueries
            .map(q => `<li>"${escapeHtml(q)}"</li>`)
            .join('');
        sectionsHtml += `
            <div class="metadata-section">
                <h4>🔍 Search Queries</h4>
                <ul>${queriesHtml}</ul>
            </div>
        `;
    }
    
    if (hasSources) {
        const sourcesHtml = metadata.sources
            .map(s => `<li><a href="${escapeHtml(s.uri)}" target="_blank" rel="noopener">${escapeHtml(s.title)}</a></li>`)
            .join('');
        sectionsHtml += `
            <div class="metadata-section">
                <h4>📚 Sources</h4>
                <ul>${sourcesHtml}</ul>
            </div>
        `;
    }
    
    const toggleText = hasSearch ? '🔍 Search & Details' : '📊 Details';
    
    return `
        <div class="message-metadata">
            <button class="metadata-toggle">
                <span>${toggleText}</span>
                <span class="arrow">▼</span>
            </button>
            <div class="metadata-content">
                ${sectionsHtml}
            </div>
        </div>
    `;
}

// Auto-resize textarea as user types
function autoResizeTextarea(textarea) {
    // Reset height to auto to get the correct scrollHeight
    textarea.style.height = 'auto';
    // Set height to scrollHeight (content height)
    textarea.style.height = Math.min(textarea.scrollHeight, 200) + 'px';
}

// Initialize textarea auto-resize
document.addEventListener('DOMContentLoaded', function() {
    const textarea = document.querySelector('.input-container textarea');
    if (textarea) {
        // Auto-resize on input
        textarea.addEventListener('input', function() {
            autoResizeTextarea(this);
        });
        
        // Reset height after form submit
        const form = document.getElementById('chat-form');
        if (form) {
            form.addEventListener('submit', function() {
                setTimeout(() => {
                    textarea.style.height = 'auto';
                }, 0);
            });
        }
    }
});