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