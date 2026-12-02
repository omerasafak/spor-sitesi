<?php
if (!defined('ABSPATH')) exit;

function ho_tts_enabled() { return defined('HO_GEMINI_KEY') && HO_GEMINI_KEY; }

/* Ham PCM ses verisine WAV başlığı ekle */
function ho_pcm_to_wav($pcm, $rate = 24000) {
    $len = strlen($pcm);
    return 'RIFF' . pack('V', 36 + $len) . 'WAVEfmt ' . pack('VvvVVvv', 16, 1, 1, $rate, $rate * 2, 2, 16) . 'data' . pack('V', $len) . $pcm;
}

/* Gemini'den ses iste */
function ho_tts_call($text, $model, $voice) {
    if (get_transient('ho_tts_cool')) return ['ok' => false, 'msg' => 'Önceki hata nedeniyle kısa süre bekleniyor'];

    $prompt = 'Bir haber spikeri gibi, net, sakin ve akıcı bir tonla Türkçe oku: ' . $text;
    $r = wp_remote_post('https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent', [
        'timeout' => 60,
        'headers' => ['x-goog-api-key' => HO_GEMINI_KEY, 'content-type' => 'application/json'],
        'body'    => wp_json_encode([
            'contents' => [['parts' => [['text' => $prompt]]]],
            'generationConfig' => [
                'responseModalities' => ['AUDIO'],
                'speechConfig' => ['voiceConfig' => ['prebuiltVoiceConfig' => ['voiceName' => $voice]]],
            ],
        ]),
    ]);

    if (is_wp_error($r)) {
        set_transient('ho_tts_cool', 1, 120);
        return ['ok' => false, 'msg' => 'Bağlantı hatası: ' . $r->get_error_message()];
    }
    $code = wp_remote_retrieve_response_code($r);
    $d    = json_decode(wp_remote_retrieve_body($r), true);
    if ($code !== 200) {
        set_transient('ho_tts_cool', 1, 120);
        return ['ok' => false, 'msg' => "HTTP $code · " . ($d['error']['message'] ?? 'bilinmeyen hata') . " (model: $model)"];
    }
    $part = $d['candidates'][0]['content']['parts'][0]['inlineData'] ?? null;
    if (!$part || empty($part['data'])) return ['ok' => false, 'msg' => 'Yanıtta ses verisi yok'];

    $bin = base64_decode($part['data']);
    if (substr($bin, 0, 4) === 'RIFF') return ['ok' => true, 'wav' => $bin, 'msg' => 'ok'];
    $rate = 24000;
    if (preg_match('/rate=(\d+)/', $part['mimeType'] ?? '', $m)) $rate = (int) $m[1];
    return ['ok' => true, 'wav' => ho_pcm_to_wav($bin, $rate), 'msg' => 'ok'];
}

/* Haber için ses dosyası üret ya da önbellekten ver */
function ho_tts_make($id) {
    $p = get_post($id);
    if (!$p) return ['ok' => false, 'msg' => 'Haber bulunamadı'];

    $text  = trim(wp_strip_all_tags($p->post_title) . '. ' . wp_strip_all_tags($p->post_content));
    $text  = mb_substr($text, 0, 1200);
    $model = (defined('HO_TTS_MODEL') && HO_TTS_MODEL) ? HO_TTS_MODEL : 'gemini-2.5-flash-preview-tts';
    $voice = (defined('HO_TTS_VOICE') && HO_TTS_VOICE) ? HO_TTS_VOICE : 'Kore';

    $up = wp_upload_dir();
    $dir = $up['basedir'] . '/ho-tts';
    wp_mkdir_p($dir);
    $name = $id . '-' . substr(md5($text . $voice . $model), 0, 10) . '.wav';
    $file = "$dir/$name";
    $url  = $up['baseurl'] . '/ho-tts/' . $name;

    if (file_exists($file) && filesize($file) > 1000) return ['ok' => true, 'url' => $url, 'msg' => 'Önbellekten'];

    $r = ho_tts_call($text, $model, $voice);
    if (!$r['ok']) return $r;
    file_put_contents($file, $r['wav']);
    return ['ok' => true, 'url' => $url, 'msg' => 'Üretildi (' . round(strlen($r['wav']) / 1024) . ' KB)'];
}

add_action('wp_ajax_ho_tts', 'ho_tts_ajax');
add_action('wp_ajax_nopriv_ho_tts', 'ho_tts_ajax');
function ho_tts_ajax() {
    if (!ho_tts_enabled()) wp_send_json_error('kapalı');
    $id = (int) ($_POST['id'] ?? 0);
    $p  = get_post($id);
    if (!$p || $p->post_type !== 'post' || $p->post_status !== 'publish') wp_send_json_error('geçersiz haber');
    @set_time_limit(90);
    $r = ho_tts_make($id);
    if (!$r['ok']) { update_option('ho_tts_lasterr', $r['msg'], false); wp_send_json_error($r['msg']); }
    wp_send_json_success(['url' => $r['url']]);
}

/* Sayfaya ayarları ver */
add_action('wp_footer', function () {
    if (!is_singular('post') || !ho_tts_enabled()) return;
    echo '<script>window.HO_TTS=' . wp_json_encode(['on' => true, 'id' => get_queried_object_id(), 'ajax' => admin_url('admin-ajax.php')]) . ';</script>';
}, 5);

/* Yönetici: ?ho_tts_test=1 (son haber için dene) ve ?ho_tts_warm=1 (son 5 haberi önceden üret) */
add_action('init', function () {
    if (!current_user_can('manage_options')) return;
    if (isset($_GET['ho_tts_test']) || isset($_GET['ho_tts_warm'])) {
        delete_transient('ho_tts_cool');
        if (!ho_tts_enabled()) wp_die('HO_GEMINI_KEY tanımlı değil, wp-config.php dosyasını kontrol edin.');
        @set_time_limit(300);
        $n   = isset($_GET['ho_tts_warm']) ? 5 : 1;
        $ids = get_posts(['numberposts' => $n, 'fields' => 'ids']);
        $out = [];
        foreach ($ids as $id) {
            $r = ho_tts_make($id);
            $out[] = esc_html(get_the_title($id)) . ' → ' . esc_html($r['msg']) .
                     (!empty($r['ok']) && $n === 1 ? '<br><audio controls src="' . esc_url($r['url']) . '"></audio>' : '');
            if (empty($r['ok'])) break;
        }
        wp_die(implode('<br><br>', $out) ?: 'Haber yok', 'Ses testi');
    }
});