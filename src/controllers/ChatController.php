<?php
class ChatController {

    public function handleMessage($userMessage) {
        // Add user message to chat history
        $_SESSION['chat'][] = ['role' => 'user', 'text' => $userMessage];

        // Generate bot response (placeholder logic)
        $botResponse = $this->generateBotResponse($userMessage);

        // Add bot response to chat history
        $_SESSION['chat'][] = ['role' => 'bot', 'text' => $botResponse];
    }

    private function generateBotResponse($userMessage) {
        // Placeholder for AI response generation logic
        return "You said: " . $userMessage;
    }

    public function clearChat() {
        // Clear the chat history
        $_SESSION['chat'] = [];
    }

}
?>