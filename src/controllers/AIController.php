<?php
// filepath: c:\Users\willi\Documents\Repos\IS-115-Chatbot\src\controllers\AIController.php

class AIController {
    private $apiKey;
    private $apiEndpoint = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent";
    private $systemPrompt;
    private $musicController;
    
    public function __construct() {
        if (!isset($_ENV['GEMINI_API_KEY'])) {
            if (file_exists(__DIR__ . '/../../.env')) {
                require_once __DIR__ . '/../../config/envLoader.php';
                loadEnv(__DIR__ . '/../../.env');
            }
        }
        $this->apiKey = $_ENV['GEMINI_API_KEY'] ?? null;
        $this->systemPrompt = trim(file_get_contents(__DIR__ . '/../../config/system_prompt.txt'));
        
        // Initialize MusicController
        require_once __DIR__ . '/MusicController.php';
        $this->musicController = new MusicController();
        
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
        
        // Detect and fetch music data if relevant
        $musicContext = $this->detectAndFetchMusicData($userMessage);
        
        // Enhance message with music context if available
        $enhancedMessage = $userMessage;
        if ($musicContext) {
            $enhancedMessage = $userMessage . "\n\n[Additional Context - Use naturally in your response]:\n" . $musicContext;
        }
        
        $contents = $this->formatConversationHistory($conversationHistory);
        $contents[] = [
            'role' => 'user',
            'parts' => [['text' => $enhancedMessage]]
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
    
    /**
     * Detect music-related queries and fetch relevant data from Last.fm
     */
    private function detectAndFetchMusicData($message) {
        $messageLower = strtolower($message);
        
        // Keywords that indicate music queries
        $musicKeywords = ['song', 'track', 'album', 'artist', 'music', 'band', 'singer', 'similar', 'recommendation', 'like'];
        $isMusicQuery = false;
        
        foreach ($musicKeywords as $keyword) {
            if (strpos($messageLower, $keyword) !== false) {
                $isMusicQuery = true;
                break;
            }
        }
        
        if (!$isMusicQuery) {
            return null;
        }
        
        // Extract song and artist information
        $extracted = $this->extractMusicInfo($message);
        
        if (!$extracted) {
            return null;
        }
        
        $musicData = "";
        
        // Fetch appropriate data based on what was extracted
        if (isset($extracted['artist']) && isset($extracted['track'])) {
            // Get track info
            $trackInfo = $this->musicController->getTrackInfo($extracted['track'], $extracted['artist']);
            if ($trackInfo) {
                $musicData .= $this->musicController->formatTrackForAI($trackInfo);
            }
            
            // Get similar tracks for recommendations
            $similarTracks = $this->musicController->getSimilarTracks($extracted['track'], $extracted['artist'], 5);
            if ($similarTracks && isset($similarTracks['similartracks']['track'])) {
                $musicData .= "\nSimilar Tracks:\n";
                foreach (array_slice($similarTracks['similartracks']['track'], 0, 5) as $track) {
                    $musicData .= "- " . $track['name'] . " by " . $track['artist']['name'] . "\n";
                }
            }
        } elseif (isset($extracted['artist'])) {
            // Get artist info
            $artistInfo = $this->musicController->getArtistInfo($extracted['artist']);
            if ($artistInfo) {
                $musicData .= $this->musicController->formatArtistForAI($artistInfo);
            }
            
            // Get top tracks
            $topTracks = $this->musicController->getArtistTopTracks($extracted['artist'], 5);
            if ($topTracks && isset($topTracks['toptracks']['track'])) {
                $musicData .= "\nTop Tracks:\n";
                foreach ($topTracks['toptracks']['track'] as $track) {
                    $musicData .= "- " . $track['name'] . "\n";
                }
            }
            
            // Get similar artists
            $similarArtists = $this->musicController->getSimilarArtists($extracted['artist'], 5);
            if ($similarArtists && isset($similarArtists['similarartists']['artist'])) {
                $musicData .= "\nSimilar Artists:\n";
                foreach ($similarArtists['similarartists']['artist'] as $artist) {
                    $musicData .= "- " . $artist['name'] . "\n";
                }
            }
        }
        
        return !empty($musicData) ? $musicData : null;
    }
    
    /**
     * Extract song/artist names from user message
     */
    private function extractMusicInfo($message) {
        // Patterns to extract track and artist
        $patterns = [
            // "song by artist" or "track by artist"
            '/(?:song|track)\s+["\']?([^"\']+?)["\']?\s+by\s+([^,.?!]+)/i',
            // "song - artist"
            '/["\']?([^"\']+?)["\']?\s+-\s+([^,.?!]+)/i',
            // "artist's song"
            '/([^"\']+?)\'s\s+(?:song|track)\s+["\']?([^"\']+?)["\']?/i',
            // Just artist name
            '/(?:artist|band|singer)\s+["\']?([^"\']+?)["\']?(?:\s|$|\.|\?|!)/i',
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $message, $matches)) {
                if (count($matches) === 3) {
                    // Song and artist found
                    return [
                        'track' => trim($matches[1]),
                        'artist' => trim($matches[2])
                    ];
                } elseif (count($matches) === 2) {
                    // Only artist found
                    return [
                        'artist' => trim($matches[1])
                    ];
                }
            }
        }
        
        // Fallback: look for quoted strings as potential song/artist names
        if (preg_match_all('/["\']([^"\']+)["\']/', $message, $matches)) {
            if (count($matches[1]) >= 2) {
                return [
                    'track' => trim($matches[1][0]),
                    'artist' => trim($matches[1][1])
                ];
            } elseif (count($matches[1]) === 1) {
                // Could be either song or artist - assume artist for broader recommendations
                return ['artist' => trim($matches[1][0])];
            }
        }
        
        return null;
    }
}