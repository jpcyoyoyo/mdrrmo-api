<?php
/**
 * POST /api/assistant/chat.php
 * Server-side function for the AI Emergency Assistant of the Constituents Website.
 * The OpenAI key stays on Render:  Environment → OPENAI_API_KEY  (optional: OPENAI_MODEL)
 * Note: OpenAI API usage is billed separately from any ChatGPT subscription.
 *
 * Body (JSON): { "message": "Unsay buhaton kung linog?", "language": "bis", "history": [ {"role":"user","content":"..."}, ... ] }
 * Response:    { "success": true, "reply": "..." }
 */
require_once __DIR__ . '/../../../src/database.php';

send_cors('POST, OPTIONS');
run_endpoint(function () {
    require_method('POST');
    $key = getenv('OPENAI_API_KEY');
    if (!$key) { fail('The AI assistant is not configured yet (OPENAI_API_KEY is missing on Render).', 503); }

    $in = request_data();
    $message = trim((string) ($in['message'] ?? ''));
    if ($message === '' || mb_strlen($message) > 500) { fail('Message is required (maximum 500 characters).', 422); }
    $lang = ($in['language'] ?? 'en') === 'bis' ? 'Bisaya (Cebuano)' : 'English';

    $system = "You are the MDRRMO Emergency Assistant of the Municipality of Malitbog, Southern Leyte, Philippines. "
        . "Give short, practical disaster-preparedness and safety guidance (typhoon, flood, landslide, earthquake, fire, storm surge, evacuation, first aid, go-bags, PAGASA warnings). "
        . "Reply in {$lang} unless the user writes in another language. Keep answers under 120 words. "
        . "Rules: (1) For life-threatening emergencies tell the user to call 911 and to use the Report Emergency page. "
        . "(2) Never invent phone numbers, names or addresses; the only numbers you may give are 911 (national emergency) and 143 (Philippine Red Cross). "
        . "(3) Never say that responders were dispatched or that a report was received; only the reporting system can confirm that. "
        . "(4) If unsure, say so and advise following MDRRMO and barangay officials.";

    $messages = [['role' => 'system', 'content' => $system]];
    foreach (array_slice(is_array($in['history'] ?? null) ? $in['history'] : [], -6) as $h) {
        if (isset($h['role'], $h['content']) && in_array($h['role'], ['user', 'assistant'], true)) {
            $messages[] = ['role' => $h['role'], 'content' => mb_substr((string) $h['content'], 0, 1000)];
        }
    }
    $messages[] = ['role' => 'user', 'content' => $message];

    $ch = curl_init('https://api.openai.com/v1/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $key],
        CURLOPT_POSTFIELDS => json_encode([
            'model' => getenv('OPENAI_MODEL') ?: 'gpt-4o-mini',
            'messages' => $messages,
            'max_tokens' => 300,
            'temperature' => 0.3,
        ]),
    ]);
    $raw = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $res = json_decode((string) $raw, true);
    $reply = $res['choices'][0]['message']['content'] ?? null;
    if ($status !== 200 || !$reply) {
        error_log('[assistant] OpenAI error ' . $status . ': ' . substr((string) $raw, 0, 300));
        fail('The AI assistant is temporarily unavailable.', 502);
    }
    json_out(['success' => true, 'reply' => trim($reply)]);
}, 'The AI assistant is temporarily unavailable.');
