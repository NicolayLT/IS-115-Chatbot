<?php
session_start();

if (!isset($_SESSION['chat'])) {
    $_SESSION['chat'] = [];
}

// Handle clearing chat log
if (isset($_POST['clear'])) {
    $_SESSION['chat'] = [];
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['user']) && !isset($_POST['clear'])) {
    $userInput = trim($_POST['user']);
    $_SESSION['chat'][] = ['role' => 'user', 'text' => $userInput];

    // Replace with your real API endpoint and key
    $apiUrl = 'https://api.example.com/v1/chat';
    $apiKey = 'YOUR_API_KEY';

    $postData = [
        'messages' => $_SESSION['chat']
    ];
    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $apiKey
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));

    $response = curl_exec($ch);
    curl_close($ch);

    $responseData = json_decode($response, true);

    $answer = $responseData['choices'][0]['message']['content'] ?? 'No answer received.';
    $_SESSION['chat'][] = ['role' => 'assistant', 'text' => $answer];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>AI Chatbot</title>
</head>
<body>
    <h1>AI Chatbot</h1>

    <div id="chatbox" style="border:1px solid #ccc; padding:10px; max-width:600px; margin-bottom:1em;">
        <?php foreach ($_SESSION['chat'] as $msg): ?>
            <div class="<?php echo htmlspecialchars($msg['role']); ?>" style="margin-bottom:0.5em;">
                <strong><?php echo ucfirst(htmlspecialchars($msg['role'])); ?>:</strong>
                <?php echo nl2br(htmlspecialchars($msg['text'])); ?>
            </div>
        <?php endforeach; ?>
    </div>

    <form method="post" style="max-width: 600px;">
        <input type="text" name="user" placeholder="Type your message..." required autocomplete="off" style="width:80%;" autofocus />
        <button type="submit">Send</button>
        <button type="submit" name="clear" value="1" style="margin-left:10px; background:#f44336; color:#fff;">Clear Chat</button>
    </form>
</body>
</html>
