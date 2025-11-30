<?php
// Integrates with Last.fm API to fetch track, artist, and recommendation data

class MusicController {
    private $apiKey;
    private $baseUrl = "http://ws.audioscrobbler.com/2.0/";
    
    // Load Last.fm API key from environment
    public function __construct() {
        if (!isset($_ENV['LASTFM_API_KEY'])) {
            if (file_exists(__DIR__ . '/../../.env')) {
                require_once __DIR__ . '/../../config/envLoader.php';
                loadEnv(__DIR__ . '/../../.env');
            }
        }
        $this->apiKey = $_ENV['LASTFM_API_KEY'] ?? null;
    }
    
    // Fetch detailed info for a specific track
    public function getTrackInfo($track, $artist, $autocorrect = 1) {
        if (!$this->apiKey) {
            return null;
        }
        
        $params = [
            'method' => 'track.getInfo',
            'track' => $track,
            'artist' => $artist,
            'autocorrect' => $autocorrect,
            'api_key' => $this->apiKey,
            'format' => 'json'
        ];
        
        return $this->makeRequest($params);
    }
    
    // Fetch detailed info for an artist
    public function getArtistInfo($artist, $autocorrect = 1) {
        if (!$this->apiKey) {
            return null;
        }
        
        $params = [
            'method' => 'artist.getInfo',
            'artist' => $artist,
            'autocorrect' => $autocorrect,
            'api_key' => $this->apiKey,
            'format' => 'json'
        ];
        
        return $this->makeRequest($params);
    }
    
    // Get tracks similar to a given track
    public function getSimilarTracks($track, $artist, $limit = 5, $autocorrect = 1) {
        if (!$this->apiKey) {
            return null;
        }
        
        $params = [
            'method' => 'track.getSimilar',
            'track' => $track,
            'artist' => $artist,
            'autocorrect' => $autocorrect,
            'api_key' => $this->apiKey,
            'format' => 'json',
            'limit' => $limit
        ];
        
        return $this->makeRequest($params);
    }
    
    // Get artists similar to a given artist
    public function getSimilarArtists($artist, $limit = 5, $autocorrect = 1) {
        if (!$this->apiKey) {
            return null;
        }
        
        $params = [
            'method' => 'artist.getSimilar',
            'artist' => $artist,
            'autocorrect' => $autocorrect,
            'api_key' => $this->apiKey,
            'format' => 'json',
            'limit' => $limit
        ];
        
        return $this->makeRequest($params);
    }
    
    // Get most popular tracks by an artist
    public function getArtistTopTracks($artist, $limit = 10, $autocorrect = 1) {
        if (!$this->apiKey) {
            return null;
        }
        
        $params = [
            'method' => 'artist.getTopTracks',
            'artist' => $artist,
            'autocorrect' => $autocorrect,
            'api_key' => $this->apiKey,
            'format' => 'json',
            'limit' => $limit
        ];
        
        return $this->makeRequest($params);
    }
    
    // Send HTTP request to Last.fm API
    private function makeRequest($params) {
        $url = $this->baseUrl . '?' . http_build_query($params);
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_USERAGENT, 'MusicChatbot/1.0');
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        
        if (curl_errno($ch)) {
            error_log("Last.fm API Error: " . curl_error($ch));
            curl_close($ch);
            return null;
        }
        
        curl_close($ch);
        
        if ($httpCode !== 200) {
            error_log("Last.fm API returned HTTP " . $httpCode . " for method: " . ($params['method'] ?? 'unknown'));
            return null;
        }
        
        $data = json_decode($response, true);
        
        // Check for API errors in response
        if (isset($data['error'])) {
            error_log("Last.fm API Error ({$params['method']}): " . ($data['message'] ?? 'Unknown error'));
            return null;
        }
        
        return $data;
    }
    
    // Format track data as readable text for AI context
    public function formatTrackForAI($trackData) {
        if (!isset($trackData['track'])) {
            return null;
        }
        
        $track = $trackData['track'];
        $formatted = "Track Info:\n";
        $formatted .= "- Song: " . ($track['name'] ?? 'Unknown') . "\n";
        $formatted .= "- Artist: " . ($track['artist']['name'] ?? 'Unknown') . "\n";
        
        if (isset($track['album']['title'])) {
            $formatted .= "- Album: " . $track['album']['title'] . "\n";
        }
        
        if (isset($track['duration']) && $track['duration'] > 0) {
            $minutes = floor($track['duration'] / 60000);
            $seconds = str_pad(floor(($track['duration'] % 60000) / 1000), 2, '0', STR_PAD_LEFT);
            $formatted .= "- Duration: {$minutes}:{$seconds}\n";
        }
        
        if (isset($track['toptags']['tag']) && is_array($track['toptags']['tag'])) {
            $tags = array_slice(array_column($track['toptags']['tag'], 'name'), 0, 5);
            if (!empty($tags)) {
                $formatted .= "- Genres: " . implode(', ', $tags) . "\n";
            }
        }
        
        if (isset($track['playcount'])) {
            $formatted .= "- Plays: " . number_format($track['playcount']) . "\n";
        }
        
        return $formatted;
    }
    
    // Format artist data as readable text for AI context
    public function formatArtistForAI($artistData) {
        if (!isset($artistData['artist'])) {
            return null;
        }
        
        $artist = $artistData['artist'];
        $formatted = "Artist Info:\n";
        $formatted .= "- Name: " . ($artist['name'] ?? 'Unknown') . "\n";
        
        if (isset($artist['bio']['summary'])) {
            $summary = strip_tags($artist['bio']['summary']);
            // Limit bio length
            $summary = substr($summary, 0, 300);
            $formatted .= "- Bio: " . $summary . "...\n";
        }
        
        if (isset($artist['stats']['listeners'])) {
            $formatted .= "- Listeners: " . number_format($artist['stats']['listeners']) . "\n";
        }
        
        if (isset($artist['tags']['tag']) && is_array($artist['tags']['tag'])) {
            $tags = array_slice(array_column($artist['tags']['tag'], 'name'), 0, 5);
            $formatted .= "- Genres: " . implode(', ', $tags) . "\n";
        }
        
        return $formatted;
    }
}
