<?php
// AJAX endpoint for saving user language and theme preferences

session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../config/dbConnection.php';
require_once __DIR__ . '/../src/models/User.php';

// Require authentication
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

// Get POST data
$language = $_POST['language'] ?? 'ENG';
$theme = $_POST['theme'] ?? 'light';

// Validate inputs
if (!in_array($language, ['NO', 'ENG'])) $language = 'ENG';
if (!in_array($theme, ['light', 'dark'])) $theme = 'light';

// Update database
$userModel = new User();
$success = $userModel->updatePreferences($_SESSION['user_id'], $language, $theme);

if ($success) {
    // Update session
    $_SESSION['language_preference'] = $language;
    $_SESSION['theme_preference'] = $theme;
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Failed to update preferences']);
}
