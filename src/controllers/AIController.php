<?php
// Handles Gemini API communication with Google Search grounding and Last.fm music data

class AIController {
    private $apiKey;
    private $apiEndpoint = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent";
    private $systemPrompt;
    private $musicController;
    private $lastResponseMetadata = null;
    
    // Load API key from environment and initialize music controller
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
    
    // Generate AI response with optional music context and search grounding
    public function getResponse($userMessage, $conversationHistory = []) {
        if (!$this->apiKey) {
            return "Error: AI service is currently unavailable.";
        }
        
        if (!$this->checkRateLimit()) {
            return "Please wait a moment before sending another message. (Rate limit)";
        }
        
        // Detect and fetch music data from Last.fm if relevant
        $musicContext = $this->detectAndFetchMusicData($userMessage);
        
        // Enhance message with Last.fm context if available
        $enhancedMessage = $userMessage;
        if ($musicContext) {
            $enhancedMessage .= "\n\n[Additional Context - Use naturally in your response]:\n" . $musicContext;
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
                'maxOutputTokens' => 4096
            ],
            'tools' => [
                ['googleSearch' => new \stdClass()]
            ],
        ];
        
        if ($this->systemPrompt) {
            $data['systemInstruction'] = [
                'parts' => [['text' => $this->systemPrompt]]
            ];
        }
        
        return $this->callAPI($data);
    }
    
    // Enforce 4-second delay between API calls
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
    
    // Convert chat history to Gemini API format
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
    
    // Send request to Gemini API via cURL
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
    
    // Extract text and metadata from API response
    private function parseResponse($response) {
        // Log full response for debugging
        error_log("Gemini API Response: " . substr($response, 0, 2000));
        
        $decoded = json_decode($response, true);
        
        if (!$decoded) {
            error_log("Failed to decode JSON response: " . json_last_error_msg());
            return "Error: Invalid response from AI service.";
        }
        
        if (isset($decoded['error'])) {
            $error = "API Error: " . $decoded['error']['message'];
            error_log($error);
            return $error;
        }
        
        $this->lastResponseMetadata = [
            'tokens' => [
                'prompt' => $decoded['usageMetadata']['promptTokenCount'] ?? 0,
                'response' => $decoded['usageMetadata']['candidatesTokenCount'] ?? 0,
                'total' => $decoded['usageMetadata']['totalTokenCount'] ?? 0
            ],
            'searchQueries' => [],
            'sources' => []
        ];
        
        if (!isset($decoded['candidates']) || empty($decoded['candidates'])) {
            if (isset($decoded['promptFeedback']['blockReason'])) {
                return "Your message was blocked: " . $decoded['promptFeedback']['blockReason'];
            }
            return "Error: No response generated. Please try rephrasing your question.";
        }
        
        $candidate = $decoded['candidates'][0];
        $finishReason = $candidate['finishReason'] ?? 'UNKNOWN';
        
        // Handle content blocking reasons FIRST - before trying to extract text
        if ($finishReason === 'SAFETY') {
            return "I can't respond to that due to content restrictions. Please try a different question.";
        }
        
        if ($finishReason === 'RECITATION') {
            return "I can't reproduce that content verbatim due to copyright. I can discuss the themes, meaning, or provide analysis instead. What would you like to know?";
        }
        
        if ($finishReason === 'PROHIBITED_CONTENT') {
            return "I can't provide that specific content due to policy restrictions. Try asking for a summary, analysis, or general information instead.";
        }
        
        // Extract grounding metadata FIRST (before checking text)
        $hasSearchResults = false;
        if (isset($candidate['groundingMetadata']) && !empty($candidate['groundingMetadata'])) {
            $grounding = $candidate['groundingMetadata'];
            error_log("Grounding metadata present. Keys: " . implode(', ', array_keys($grounding)));
            
            if (isset($grounding['webSearchQueries']) && !empty($grounding['webSearchQueries'])) {
                $this->lastResponseMetadata['searchQueries'] = $grounding['webSearchQueries'];
                $hasSearchResults = true;
                error_log("Search queries: " . json_encode($grounding['webSearchQueries']));
            }
            
            if (isset($grounding['groundingChunks'])) {
                foreach ($grounding['groundingChunks'] as $chunk) {
                    if (isset($chunk['web'])) {
                        $this->lastResponseMetadata['sources'][] = [
                            'title' => $chunk['web']['title'] ?? 'Unknown',
                            'uri' => $chunk['web']['uri'] ?? ''
                        ];
                    }
                }
            }
        } else {
            error_log("No grounding metadata in response");
        }
        
        // Try to extract text from content.parts
        if (isset($candidate['content']['parts']) && is_array($candidate['content']['parts']) && !empty($candidate['content']['parts'])) {
            $textParts = [];
            foreach ($candidate['content']['parts'] as $part) {
                if (isset($part['text']) && !empty(trim($part['text']))) {
                    $textParts[] = $part['text'];
                }
            }
            if (!empty($textParts)) {
                return implode("\n", $textParts);
            }
            
            // Parts exist but no text - log what's in there
            error_log("Parts exist but no text found. Parts: " . json_encode($candidate['content']['parts']));
        }
        
        // Content exists but has no parts or empty parts (common with grounding)
        // This happens when model does a search but doesn't generate text
        if ($finishReason === 'STOP') {
            // Check if we have grounding metadata - search was done but no response generated
            if ($hasSearchResults) {
                error_log("STOP with search but no text. Searches: " . json_encode($this->lastResponseMetadata['searchQueries']));
                return "I searched for information but couldn't formulate a response. Please try rephrasing your question or be more specific.";
            }
            
            error_log("STOP with empty content, no search. Candidate: " . json_encode($candidate));
            return "I couldn't generate a response for that question. Try asking something more specific about music!";
        }
        
        // Check if content is completely missing
        if (!isset($candidate['content'])) {
            error_log("No content field in candidate at all");
            return "The AI didn't generate any content. Please try rephrasing your question.";
        }
        
        // Fallback - log the full candidate for debugging
        error_log("Unhandled response structure. FinishReason: {$finishReason}, Candidate: " . json_encode($candidate));
        return "I couldn't generate a response for that. Please try a different question.";
    }
    
    public function isAvailable() {
        return $this->apiKey !== null;
    }
    
    public function getLastResponseMetadata() {
        return $this->lastResponseMetadata;
    }

    // Detect music queries and fetch Last.fm data if relevant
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
    
    // Parse user message to extract song/artist names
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