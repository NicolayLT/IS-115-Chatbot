<?php
// Translation helper functions for multi-language support

$GLOBALS['translations'] = [];

// Load language file based on user session preference
function loadLanguage() {
    // Determine language from session, default to English
    $lang = $_SESSION['language_preference'] ?? 'ENG';
    
    // Map preference to filename
    $langFile = ($lang === 'NO') ? 'no.php' : 'en.php';
    $langPath = __DIR__ . '/lang/' . $langFile;
    
    // Load the language file
    if (file_exists($langPath)) {
        $GLOBALS['translations'] = require $langPath;
    } else {
        // Fallback to English
        $GLOBALS['translations'] = require __DIR__ . '/lang/en.php';
    }
}

// Get translated string by key, with optional placeholder replacements
function __($key, $replacements = []) {
    // Get translation or return key if not found
    $text = $GLOBALS['translations'][$key] ?? $key;
    
    // Replace any placeholders
    foreach ($replacements as $placeholder => $value) {
        $text = str_replace(':' . $placeholder, $value, $text);
    }
    
    return $text;
}

// Echo translated string directly
function _e($key, $replacements = []) {
    echo __($key, $replacements);
}

// Get current language code (ENG or NO)
function getCurrentLanguage() {
    return $_SESSION['language_preference'] ?? 'ENG';
}

// Get HTML lang attribute value (en or no)
function getHtmlLang() {
    $lang = $_SESSION['language_preference'] ?? 'ENG';
    return ($lang === 'NO') ? 'no' : 'en';
}