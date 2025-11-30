<?php
/**
 * Language Helper
 * 
 * This file provides translation functionality for the application.
 * Include this file at the top of any page that needs translations.
 */

// Global variable to hold translations
$GLOBALS['translations'] = [];

/**
 * Load the language file based on user preference
 * Call this after session_start() and before using __()
 */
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

/**
 * Translation function
 * 
 * @param string $key The translation key
 * @param array $replacements Optional array of replacements for placeholders
 * @return string The translated string, or the key if not found
 */
function __($key, $replacements = []) {
    // Get translation or return key if not found
    $text = $GLOBALS['translations'][$key] ?? $key;
    
    // Replace any placeholders
    foreach ($replacements as $placeholder => $value) {
        $text = str_replace(':' . $placeholder, $value, $text);
    }
    
    return $text;
}

/**
 * Echo translation (convenience function)
 * 
 * @param string $key The translation key
 * @param array $replacements Optional array of replacements
 */
function _e($key, $replacements = []) {
    echo __($key, $replacements);
}

/**
 * Get current language code
 * 
 * @return string 'ENG' or 'NO'
 */
function getCurrentLanguage() {
    return $_SESSION['language_preference'] ?? 'ENG';
}

/**
 * Get HTML lang attribute value
 * 
 * @return string 'en' or 'no'
 */
function getHtmlLang() {
    $lang = $_SESSION['language_preference'] ?? 'ENG';
    return ($lang === 'NO') ? 'no' : 'en';
}
