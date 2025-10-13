<?php

class ChatController
{
    public function handleMessage($userMessage)
    {
        // Add user message to chat
        $_SESSION['chat'][] = [
            'role' => 'user',
            'text' => $userMessage,
            'timestamp' => date('H:i')
        ];
        
        // Generate bot response (you can replace this with actual AI API call)
        $botResponse = $this->getBotResponse($userMessage);
        
        // Add bot response to chat
        $_SESSION['chat'][] = [
            'role' => 'assistant',
            'text' => $botResponse,
            'timestamp' => date('H:i')
        ];
    }
    
    public function clearChat()
    {
        $_SESSION['chat'] = [];
    }
    
    private function getBotResponse($userMessage)
    {
        // Simple mock responses - replace with your AI API integration
        $responses = [
            'hello' => 'Hello! How can I help you today?',
            'hi' => 'Hi there! What can I do for you?',
            'how are you' => 'I\'m doing great, thank you for asking! How can I assist you?',
            'bye' => 'Goodbye! Have a great day!',
            'help' => 'I\'m here to help! You can ask me anything.',
        ];
        
        $lowerMessage = strtolower(trim($userMessage));
        
        // Check for exact matches
        foreach ($responses as $key => $response) {
            if (strpos($lowerMessage, $key) !== false) {
                return $response;
            }
        }
        
        // Default response
        return 'I understand you said: "' . $userMessage . '". I\'m a simple chatbot. You can enhance me with AI capabilities!';
    }
}
