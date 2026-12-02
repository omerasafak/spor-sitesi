<?php
if (!defined('ABSPATH')) exit;

/**
 * CANLI PİYASA VERİSİ
 * Kaynak: Truncgil Finans (https://finans.truncgil.com/v4/today.json) — serbest piyasa döviz, altın, BIST 100.
 * Bitcoin: CoinGecko (more.php içindeki ho_crypto). Sunucu tarafında 30 sn önbelleğe alınır;
 * tarayıcılar /wp-json/ho/v1/market adresinden 30 sn'de bir günceller. Kaynak çökerse son bilinen değerler "eski veri" uyarısıyla gösterilir.
 */

/** [kod listesi, etiket, grup, ondalık, önek] — kaynakta olmayan kalem otomatik atlanır */
function ho_market_defs() {
    return [
        [['USD'],                 'Dolar',        'doviz', 4, ''],
        [['EUR'],                 'Euro',         'doviz', 4, ''],
        [['GBP'],                 'Sterlin',      'doviz', 4, ''],
        [['GRA', 'GRAMALTIN'],    'Gram Altın',   'altin', 2, ''],
        [['CEYREKALTIN'],         'Çeyrek Altın', 'altin', 2, ''],
        [['ONS', 'XAUUSD'],       'Ons Altın',    'altin', 2, '$'],
        [['GUMUS'],               'Gümüş',        'altin', 2, ''],
        [['XU100'],               'BIST 100',     'borsa', 2, ''],
    ];
}

function ho_market_groups() {
    return ['doviz' => 'Döviz', 'altin' => 'Altın', 'borsa' => 'Borsa', 'kripto' => 'Kripto'];
}

function ho_num($v) {
    if ($v === null || $v === '') return null;
    if (is_numeric($v)) return (float) $v;
    $s = preg_replace('/[%\s]/', '', (string) $v);
    if (strpos($s, ',') !== false) { $s = str_replace('.', '', $s); $s = str_replace(',', '.', $s); }
    return is_numeric($s) ? (float) $s : null;
}

/** Kaynağı çeker; sağlayıcı arada yarım gövde döndürebildiği için bir kez daha dener. */
function ho_market_fetch() {
    for ($try = 0; $try < 2; $try++) {
        $r = wp_remote_get('https://finans.truncgil.com/v4/today.json', [
            'timeout' => 7,
            'user-agent' => 'Mozilla/5.0 (compatible; HaberOzgun/0.3; +' . home_url('/') . ')',
        ]);
        if (is_wp_error($r) || wp_remote_retrieve_response_code($r) !== 200) continue;
        $d = json_decode(wp_remote_retrieve_body($r), true);
        if (is_array($d) && isset($d['USD'])) return $d;
    }
    return null;
}

function ho_market_format($v, $dec) { return number_format($v, $dec, ',', '.'); }

/** Ham veriyi ekranda gösterilecek biçime çevirir (yön, % değişim, biçimli fiyat). */
function ho_market_item($key, $label, $group, $dec, $prefix, $v, $c) {
    $dir = ($c === null || abs($c) < 0.005) ? 'flat' : ($c > 0 ? 'up' : 'dn');
    return [
        'k' => $key, 'label' => $label, 'group' => $group,
        'v' => $v, 'vf' => $prefix . ho_market_format($v, $dec),
        'c' => $c, 'dir' => $dir,
        'cf' => $c === null ? '' : ($dir === 'up' ? '▲ ' : ($dir === 'dn' ? '▼ ' : '')) . '%' . number_format(abs($c), 2, ',', '.'),
    ];
}

function ho_market($force = false) {
    if (!$force) { $c = get_transient('ho_market'); if ($c !== false) return $c; }

    $items = [];
    $d = ho_market_fetch();
    $stamp = '';
    if ($d) {
        foreach (ho_market_defs() as $def) {
            foreach ($def[0] as $code) {
                if (!isset($d[$code]) || !is_array($d[$code])) continue;
                $v = ho_num($d[$code]['Selling'] ?? ($d[$code]['Buying'] ?? null));
                if ($v === null || $v <= 0) break;
                $items[] = ho_market_item($code, $def[1], $def[2], $def[3], $def[4], $v, ho_num($d[$code]['Change'] ?? null));
                break;
            }
        }
        $stamp = (string) ($d['Update_Date'] ?? '');
    }

    // Bitcoin (CoinGecko, mevcut ho_crypto kullanılır)
    if (function_exists('ho_crypto')) {
        $cg = ho_crypto();
        if (!empty($cg['bitcoin']['usd'])) {
            $items[] = ho_market_item('BTC', 'Bitcoin', 'kripto', 0, '$', (float) $cg['bitcoin']['usd'], ho_num($cg['bitcoin']['usd_24h_change'] ?? null));
        }
    }

    // Şeritte görünme sırası (en çok takip edilenler solda)
    $order = ['USD', 'EUR', 'GBP', 'GRA', 'CEYREKALTIN', 'XU100', 'BTC', 'ONS', 'GUMUS'];
    usort($items, function ($a, $b) use ($order) {
        $x = array_search($a['k'], $order); $y = array_search($b['k'], $order);
        return ($x === false ? 99 : $x) <=> ($y === false ? 99 : $y);
    });

    $time = (preg_match('/(\d{2}:\d{2})/', $stamp, $m)) ? $m[1] : wp_date('H:i');
    $out = ['items' => $items, 'time' => $time, 'stale' => false, 'ts' => time()];

    if ($d && $items) {
        set_transient('ho_market', $out, 30);
        update_option('ho_market_last', $out, false);
        return $out;
    }
    // Kaynak yanıt vermedi: son bilinen değerleri "eski" işaretiyle göster
    $last = get_option('ho_market_last', []);
    if (!empty($last['items'])) {
        $last['stale'] = true;
        set_transient('ho_market', $last, 20);
        return $last;
    }
    set_transient('ho_market', ['items' => [], 'time' => '', 'stale' => true, 'ts' => time()], 15);
    return ['items' => [], 'time' => '', 'stale' => true, 'ts' => time()];
}

/* ---------- REST: canlı güncelleme ---------- */
add_action('rest_api_init', function () {
    register_rest_route('ho/v1', '/market', [
        'methods' => 'GET', 'permission_callback' => '__return_true',
        'callback' => function () {
            $m = ho_market();
            $resp = rest_ensure_response([
                'items' => array_map(function ($i) {
                    return ['k' => $i['k'], 'vf' => $i['vf'], 'cf' => $i['cf'], 'dir' => $i['dir']];
                }, $m['items']),
                'time' => $m['time'], 'stale' => $m['stale'],
            ]);
            $resp->header('Cache-Control', 'no-cache, max-age=0');
            return $resp;
        },
    ]);
});

/* ---------- Görünüm: üst şerit ---------- */
function ho_market_item_html($i, $with_label = true) {
    return '<span class="mk__it ' . esc_attr($i['dir']) . '" data-k="' . esc_attr($i['k']) . '">' .
        '<span class="mk__k">' . esc_html($i['label']) . '</span>' .
        '<span class="mk__row"><b class="mk__v">' . esc_html($i['vf']) . '</b>' .
        '<span class="mk__c">' . esc_html($i['cf']) . '</span></span></span>';
}

function ho_market_bar() {
    $m = ho_market();
    echo '<div class="mk" id="mk-bar" role="region" aria-label="Canlı piyasa verileri"><div class="wrap mk__in">';
    echo '<span class="mk__label"><i class="dot"></i>Piyasalar</span><div class="mk__list">';
    if ($m['items']) {
        foreach ($m['items'] as $i) echo ho_market_item_html($i);
    } else {
        echo '<span class="mk__it flat"><span class="mk__k">Piyasa verisi şu an alınamadı</span></span>';
    }
    echo '</div><span class="mk__time" data-mk-time>' . ($m['time'] ? ($m['stale'] ? 'Eski veri · ' : '') . esc_html($m['time']) : '') . '</span>';
    echo '</div></div>';
}

/* ---------- Görünüm: yan panel (tablo) ---------- */
function ho_market_panel() {
    $m = ho_market();
    echo '<div class="mkp" id="mk-panel">';
    if (!$m['items']) { echo '<p class="muted">Piyasa verisi şu an alınamadı.</p></div>'; return; }
    $groups = ho_market_groups();
    foreach ($groups as $g => $gname) {
        $rows = array_filter($m['items'], function ($i) use ($g) { return $i['group'] === $g; });
        if (!$rows) continue;
        echo '<div class="mkp__g"><h4>' . esc_html($gname) . '</h4>';
        foreach ($rows as $i) {
            echo '<div class="mkp__r mk__it ' . esc_attr($i['dir']) . '" data-k="' . esc_attr($i['k']) . '">' .
                '<span class="mkp__n">' . esc_html($i['label']) . '</span>' .
                '<b class="mk__v">' . esc_html($i['vf']) . '</b>' .
                '<span class="mk__c">' . esc_html($i['cf']) . '</span></div>';
        }
        echo '</div>';
    }
    echo '<p class="muted mkp__foot"><span data-mk-time>' . ($m['stale'] ? 'Eski veri · ' : 'Güncelleme ') . esc_html($m['time']) .
         '</span> · Kaynak: Truncgil Finans, CoinGecko. Veriler bilgi amaçlıdır, yatırım tavsiyesi değildir.</p></div>';
}

// Eski şablonlarla uyumluluk (önceki TCMB tabanlı fonksiyonun yerine)
function ho_rates_html() { ho_market_panel(); }
