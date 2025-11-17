<?php
/**
 * Simple Markdown to HTML converter
 * Handles basic formatting that Gemini typically uses
 */
function formatAIMessage($text) {
    // Trim leading/trailing whitespace
    $text = trim($text);
    
    // Escape HTML first
    $text = htmlspecialchars($text);
    
    // Headers: ## Header (process BEFORE other * patterns)
    $text = preg_replace('/^### (.+)$/m', '<h4>$1</h4>', $text);
    $text = preg_replace('/^## (.+)$/m', '<h3>$1</h3>', $text);
    $text = preg_replace('/^# (.+)$/m', '<h2>$1</h2>', $text);
    
    // Bullet points: * item or - item (process BEFORE italic)
    $text = preg_replace('/^[\*\-] (.+)$/m', '<li>$1</li>', $text);
    
    // Wrap consecutive <li> in <ul>
    $text = preg_replace('/(<li>.*?<\/li>\s*)+/s', '<ul>$0</ul>', $text);
    
    // Bold: **text** 
    $text = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $text);
    
    // Italic: *text* (single asterisk, not at start of line)
    $text = preg_replace('/(?<!^)(?<!\*)\*(?!\*)([^*\n]+?)\*(?!\*)/m', '<em>$1</em>', $text);
    
    // Code: `code`
    $text = preg_replace('/`(.+?)`/', '<code>$1</code>', $text);
    
    // Convert line breaks to <br>
    $text = nl2br($text);
    
    // Remove excessive <br> tags (more than 2 consecutive)
    $text = preg_replace('/(<br\s*\/?>){3,}/', '<br><br>', $text);
    
    return $text;
}
