<?php
// filepath: c:\Users\willi\Documents\Repos\IS-115-Chatbot\src\controllers\AIController.php

class AIController {
    private $apiKey;
    private $apiEndpoint = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent";
    private $systemPrompt;
    
    public function __construct() {
        if (!isset($_ENV['GEMINI_API_KEY'])) {
            if (file_exists(__DIR__ . '/../../.env')) {
                require_once __DIR__ . '/../../config/envLoader.php';
                loadEnv(__DIR__ . '/../../.env');
            }
        }
        $this->apiKey = $_ENV['GEMINI_API_KEY'] ?? null;
        $this->systemPrompt = trim(file_get_contents(__DIR__ . '/../../config/system_prompt.txt'));
        
        if (!$this->apiKey) {
            error_log("GEMINI_API_KEY not set in environment variables.");
        }
    }
    
    public function getResponse($userMessage, $conversationHistory = []) {
        if (!$this->apiKey) {
            return "Error: AI service is currently unavailable.";
        }
        
        if (!$this->checkRateLimit()) {
            return "Please wait a moment before sending another message. (Rate limit)";
        }
        
        $contents = $this->formatConversationHistory($conversationHistory);
        $contents[] = [
            'role' => 'user',
            'parts' => [['text' => $userMessage]]
        ];
        
        $data = [
            'contents' => $contents,
            'generationConfig' => [
                'temperature' => 0.7,
                'topK' => 40,
                'topP' => 0.95,
                'maxOutputTokens' => 1024
            ]
        ];
        
        // Add system instruction if available
        if ($this->systemPrompt) {
            $data['systemInstruction'] = [
                'parts' => [['text' => $this->systemPrompt]]
            ];
        }
        
        return $this->callAPI($data);
    }
    
    private function checkRateLimit() {
        if (!isset($_SESSION['last_api_call'])) {
            $_SESSION['last_api_call'] = 0;
        }
        
        $timeSinceLastCall = time() - $_SESSION['last_api_call'];
        
        if ($timeSinceLastCall < 4) {
            return false;
        }
        
        $_SESSION['last_api_call'] = time();
        return true;
    }
    
    private function formatConversationHistory($history) {
        $formatted = [];
        
        foreach ($history as $msg) {
            if ($msg['role'] === 'user') {
                $formatted[] = [
                    'role' => 'user',
                    'parts' => [['text' => $msg['message']]]
                ];
            } elseif ($msg['role'] === 'assistant') {
                $formatted[] = [
                    'role' => 'model',
                    'parts' => [['text' => $msg['message']]]
                ];
            }
        }
        
        return $formatted;
    }
    
    private function callAPI($data) {
        $url = $this->apiEndpoint . '?key=' . $this->apiKey;
        $jsonData = json_encode($data);
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        
        if (curl_errno($ch)) {
            $error = "Error: Unable to connect to AI service. " . curl_error($ch);
            error_log("cURL Error: " . curl_error($ch));
            curl_close($ch);
            return $error;
        }
        
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 429) {
            return "Rate limit exceeded. Please wait a moment before sending another message.";
        }
        
        if ($httpCode !== 200) {
            error_log("API Error (HTTP " . $httpCode . "): " . $response);
            return "Error: AI service returned an error (HTTP " . $httpCode . ")";
        }
        
        return $this->parseResponse($response);
    }
    
    private function parseResponse($response) {
        $decoded = json_decode($response, true);
        
        if (isset($decoded['error'])) {
            $error = "API Error: " . $decoded['error']['message'];
            error_log($error);
            return $error;
        }
        
        if (isset($decoded['candidates'][0]['content']['parts'][0]['text'])) {
            return $decoded['candidates'][0]['content']['parts'][0]['text'];
        }
        
        error_log("Unexpected API response: " . print_r($decoded, true));
        return "Error: Received unexpected response from AI service.";
    }
    
    public function isAvailable() {
        return $this->apiKey !== null;
    }
}