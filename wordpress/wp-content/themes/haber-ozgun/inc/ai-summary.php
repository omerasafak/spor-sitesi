<?php
if (!defined('ABSPATH')) exit;

function ho_summary($id) {
    $saved = get_post_meta($id, 'ho_sum', true);
    if (is_array($saved) && !empty($saved['pts'])) return $saved;

    $title = get_the_title($id);
    $body  = trim(wp_strip_all_tags(get_post_field('post_content', $id)));

    if (defined('HO_GEMINI_KEY') && HO_GEMINI_KEY && !get_transient('ho_ai_fail')) {
        $pts = ho_ai_points($title, $body);
        if ($pts) {
            $out = ['pts' => $pts, 'ai' => true];
            update_post_meta($id, 'ho_sum', $out); // bir kez üretilir, tekrar çağrı yapılmaz
            return $out;
        }
        set_transient('ho_ai_fail', 1, 300); // hata/limit olursa 5 dk dene(me)
    }
    return ['pts' => ho_extract_points($title, $body), 'ai' => false];
}

function ho_extract_points($title, $body) {
    $sent = preg_split('/(?<=[.!?…])\s+/u', $body, -1, PREG_SPLIT_NO_EMPTY);
    $pts  = [];
    foreach (array_slice($sent, 0, 3) as $s) $pts[] = wp_trim_words($s, 22, '…');
    if (!$pts && $title) $pts[] = $title;
    return $pts;
}

function ho_gemini_call($prompt) {
    $model = (defined('HO_GEMINI_MODEL') && HO_GEMINI_MODEL) ? HO_GEMINI_MODEL : 'gemini-2.5-flash';
    $r = wp_remote_post('https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent', [
        'timeout' => 20,
        'headers' => ['x-goog-api-key' => HO_GEMINI_KEY, 'content-type' => 'application/json'],
        'body'    => wp_json_encode([
            'contents' => [['parts' => [['text' => $prompt]]]],
            'generationConfig' => ['temperature' => 0.2, 'maxOutputTokens' => 600],
        ]),
    ]);
    if (is_wp_error($r)) return ['ok' => false, 'text' => '', 'msg' => 'Bağlantı hatası: ' . $r->get_error_message()];

    $code = wp_remote_retrieve_response_code($r);
    $d    = json_decode(wp_remote_retrieve_body($r), true);
    if ($code !== 200) {
        $m = $d['error']['message'] ?? 'bilinmeyen hata';
        return ['ok' => false, 'text' => '', 'msg' => "HTTP $code · $m (model: $model)"];
    }
    $txt = $d['candidates'][0]['content']['parts'][0]['text'] ?? '';
    return ['ok' => $txt !== '', 'text' => $txt, 'msg' => $txt !== '' ? "Çalışıyor. Model yanıtı: $txt" : 'Yanıt boş geldi.'];
}

function ho_ai_points($title, $body) {
    $prompt = "Aşağıdaki haber başlığı ve özetine dayanarak Türkçe, tam olarak 3 maddelik kısa bir özet yaz. "
            . "Her madde tek cümle olsun ve en fazla 20 kelime içersin. Metinde olmayan bilgi ekleme. "
            . "Yanıtta sadece her satırı '- ' ile başlayan 3 satır olsun.\n\nBaşlık: {$title}\n\nÖzet: {$body}";
    $r = ho_gemini_call($prompt);
    if (!$r['ok']) return [];
    preg_match_all('/^\s*[-•*]\s*(.+)$/mu', $r['text'], $m);
    return array_slice(array_map('sanitize_text_field', $m[1] ?? []), 0, 3);
}

// Yönetici testi: siteadresi/?ho_ai_test=1
add_action('init', function () {
    if (isset($_GET['ho_ai_test']) && current_user_can('manage_options')) {
        delete_transient('ho_ai_fail');
        if (!defined('HO_GEMINI_KEY') || !HO_GEMINI_KEY) wp_die('HO_GEMINI_KEY tanımlı değil. wp-config.php dosyasını kontrol edin.');
        $r = ho_gemini_call('Sadece "çalışıyor" yaz.');
        wp_die(esc_html($r['msg']), 'Yapay zekâ testi');
    }
});