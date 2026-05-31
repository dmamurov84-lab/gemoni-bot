<?php

// 1. Sozlamalar
define('TELEGRAM_TOKEN', '8487091073:AAEUr1_2WGsZ_Vb8ucDPbRmOrElVSUhWA88');
define('GEMINI_API_KEY', 'AQ.Ab8RN6LaESyCwwKJTFg6XSygbMIRg1GtXZ8RAzfn-TmGj_zBSQ');

// 2. Telegramdan kelgan xabarni qabul qilish
$content = file_get_contents("php://input");
$update = json_decode($content, true);

if (!$update) {
    exit; // Agar so'rov Telegramdan kelmagan bo'lsa, kodni to'xtatamiz
}

$chat_id = $update['message']['chat']['id'];
$user_text = $update['message']['text'];

// /start komandasi uchun javob
if ($user_text == "/start") {
    sendTelegramMessage($chat_id, "Salom! Men Gemini sun'iy intellekt botiman. Menga istalgan savolingizni berishingiz mumkin!");
    exit;
}

// 3. Gemini API ga so'rov yuborish
$gemini_url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent?key=" . GEMINI_API_KEY;

$data = [
    "contents" => [
        [
            "parts" => [
                ["text" => $user_text]
            ]
        ]
    ]
];

$options = [
    "http" => [
        "header"  => "Content-Type: application/json\r\n",
        "method"  => "POST",
        "content" => json_encode($data),
        "ignore_errors" => true
    ]
];

$context  = stream_context_create($options);
$response = file_get_contents($gemini_url, false, $context);
$response_data = json_decode($response, true);

// Gemini javobini ajratib olish
if (isset($response_data['candidates'][0]['content']['parts'][0]['text'])) {
    $reply = $response_data['candidates'][0]['content']['parts'][0]['text'];
} else {
    $reply = "Kechirasiz, hozirda javob berishda xatolik yuz berdi.";
}

// 4. Javobni foydalanuvchiga qaytarish
sendTelegramMessage($chat_id, $reply);

// Telegramga xabar yuborish funksiyasi
function sendTelegramMessage($chat_id, $text) {
    $telegram_url = "https://api.telegram.org/bot" . TELEGRAM_TOKEN . "/sendMessage";
    $post_fields = [
        'chat_id' => $chat_id,
        'text' => $text
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $telegram_url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $post_fields);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_exec($ch);
    curl_close($ch);
}
