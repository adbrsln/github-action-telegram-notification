<?php
// Secure your bot token
define('BOT_TOKEN', 'xxxxxxxxx');
define('API_URL', 'https://api.telegram.org/bot' . BOT_TOKEN . '/');
define('SECRET_TOKEN', 'xxxxxxxx'); // Must match what you sent to setWebhook

//===========
/// SAMPLE
//===========

// curl -X POST "https://bot.xxxxxxxx.com/webhook.php" -H "Content-Type: application/json" -H "X-Telegram-Bot-Api-Secret-Token: xxxxxxx" -d '{"chat_id": "xxxxxxx", "message": "Test notification from terminal!"}'

// ==========================================
// SECURITY: VALIDATE SECRET TOKEN
// ==========================================
$headers = getallheaders();
$incomingToken = isset($headers['X-Telegram-Bot-Api-Secret-Token']) ? $headers['X-Telegram-Bot-Api-Secret-Token'] : '';

// Fallback check if getallheaders() is restricted on your server architecture
if (empty($incomingToken) && isset($_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'])) {
    $incomingToken = $_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'];
}

// Drop any unauthorized requests immediately
if ($incomingToken !== SECRET_TOKEN) {
    header('HTTP/1.1 403 Forbidden');
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized. Secret token missing or invalid.']);
    exit;
}

// ==========================================
// PAYLOAD PROCESSING
// ==========================================
$content = file_get_contents("php://input");
$update = json_decode($content, true);

// Safely ensure the parsed JSON is an array to prevent fatal TypeErrors
if (is_array($update)) {

    // WORKFLOW 1: Telegram User Interactions (e.g., /start)
    if (isset($update['message']) && is_array($update['message'])) {
        $chatId = isset($update['message']['chat']['id']) ? $update['message']['chat']['id'] : null;
        $text = isset($update['message']['text']) ? trim($update['message']['text']) : '';

        if ($text === '/start' && $chatId) {
            // Escaping the Chat ID for MarkdownV2 formatting safely
            sendTelegramMessage($chatId, "Welcome\\! Your Chat ID is: `{$chatId}`\\. Use this ID to route your system alerts\\.", "MarkdownV2");
        }
        exit;
    }

    // WORKFLOW 2: System Alert Triggers (e.g., Your terminal curl command)
    if (isset($update['chat_id']) && isset($update['message'])) {
        $status = sendTelegramMessage(
            $update['chat_id'], 
            $update['message'], 
            "Markdown"
        );
        
        header('Content-Type: application/json');
        echo json_encode(['success' => $status]);
        exit;
    }
}

// Fallback response if the payload hit the script but matched no logic rules
header('HTTP/1.1 400 Bad Request');
echo json_encode(['error' => 'Invalid payload structure.']);

// ==========================================
// HELPER: TELEGRAM API CURL SENDER
// ==========================================
function sendTelegramMessage($chatId, $message, $parseMode = '') {
    $url = API_URL . "sendMessage";
    
    $payload = [
        'chat_id' => $chatId,
        'text' => $message
    ];
    
    if ($parseMode) {
        $payload['parse_mode'] = $parseMode;
    }

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    
    $result = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return $httpCode === 200;
}