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
    
    // Numbered lists: 1. item, 2. item, etc.
    $text = preg_replace('/^\d+\. (.+)$/m', '<li>$1</li>', $text);
    
    // Wrap consecutive <li> in <ul>
    $text = preg_replace('/(<li>.*?<\/li>\s*)+/s', '<ul>$0</ul>', $text);
    
    // Bold: **text** 
    $text = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $text);
    
    // Italic: *text* (single asterisk, not at start of line)
    $text = preg_replace('/(?<!^)(?<!\*)\*(?!\*)([^*\n]+?)\*(?!\*)/m', '<em>$1</em>', $text);
    
    // Code: `code`
    $text = preg_replace('/`(.+?)`/', '<code>$1</code>', $text);
    
    // Convert double line breaks to paragraph breaks
    // Split by double newlines to create paragraphs
    $paragraphs = preg_split('/\n{2,}/', $text);
    
    $formatted = [];
    foreach ($paragraphs as $para) {
        $para = trim($para);
        if (empty($para)) continue;
        
        // Don't wrap if it's already a block element (headers, lists)
        if (preg_match('/^<(h[2-4]|ul|ol|li)/', $para)) {
            $formatted[] = $para;
        } else {
            // Convert single line breaks within paragraph to <br>
            $para = str_replace("\n", '<br>', $para);
            $formatted[] = '<p>' . $para . '</p>';
        }
    }
    
    $text = implode("\n", $formatted);
    
    // Clean up any empty paragraphs
    $text = preg_replace('/<p>\s*<\/p>/', '', $text);
    
    // Fix any nested paragraph issues (ul inside p)
    $text = preg_replace('/<p>(<ul>.*?<\/ul>)<\/p>/s', '$1', $text);
    
    return $text;
}
