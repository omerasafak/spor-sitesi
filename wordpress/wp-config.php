<?php define('HO_LIVE_EMBED', 'https://www.youtube.com/embed/live_stream?channel=UCBgTP2LOFVPmq15W-RH-WXA');
define('WP_HOME', 'http://localhost:8888/wordpress');
define('WP_SITEURL', 'http://localhost:8888/wordpress');


/**
 * WordPress için başlangıç ayar dosyası.
 *
 * Bu dosya kurulum sırasında wp-config.php dosyasının oluşturulabilmesi için
 * kullanılır. İsterseniz bu dosyayı kopyalayıp, ismini "wp-config.php" olarak değiştirip,
 * değerleri girerek de kullanabilirsiniz.
 *
 * Bu dosya şu ayarları içerir:
 * 
 * * Veritabanı ayarları
 * * Gizli anahtarlar
 * * Veritabanı tablo ön eki
 * * ABSPATH
 * 
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/
 *
 * @package WordPress
 */

// ** Veritabanı ayarları - Bu bilgileri servis sağlayıcınızdan alabilirsiniz ** //
/** WordPress için kullanılacak veritabanının adı */
define( 'DB_NAME', 'fitarena' );

/** Veritabanı kullanıcısı */
define( 'DB_USER', 'root' );

/** Veritabanı parolası */
define( 'DB_PASSWORD', 'root' );

/** Veritabanı sunucusu */
define( 'DB_HOST', 'localhost:8889' );

/** Yaratılacak tablolar için veritabanı karakter seti. */
define( 'DB_CHARSET', 'utf8mb4' );

/** Veritabanı karşılaştırma tipi. Herhangi bir şüpheniz varsa bu değeri değiştirmeyin. */
define( 'DB_COLLATE', '' );

/**#@+
 * Eşsiz doğrulama anahtarları ve tuzlar.
 *
 * Her anahtar farklı bir karakter kümesi olmalı!
 * {@link http://api.wordpress.org/secret-key/1.1/salt WordPress.org secret-key service} servisini kullanarak yaratabilirsiniz.
 * 
 * Çerezleri geçersiz kılmak için istediğiniz zaman bu değerleri değiştirebilirsiniz.
 * Bu tüm kullanıcıların tekrar giriş yapmasını gerektirecektir.
 *
 * @since 2.6.0
 */
define( 'AUTH_KEY',         '>o<sO^_Tg>j&zYyd>~6so4w!|BHIR!AH86PL8ICQLILbNZsG~k=-[yJKp4jz {_T' );
define( 'SECURE_AUTH_KEY',  '(+pCu-~}K;$#t)`hNxLGKdX.Y6m4p5f3B&mOfZVQ(j+q9e-,K=`H+Ig| Ux/yFjj' );
define( 'LOGGED_IN_KEY',    '~:%0D^Ar(qnvl0W9iOQQs[qQZ*lw8vyl9B2~2EX=2r`*KWAm1f+JM_0{+<*K8v~3' );
define( 'NONCE_KEY',        '=ub3B8d&Z%F4_}2;`F,Rqo<5{A@a!^o:^0GQ7^((^V*@j,Sr4;Y`MkKNF.buWS^F' );
define( 'AUTH_SALT',        'u7$M~%6p4HF]di,sRo_<e8U+8dsPP$)C ?=dVz.LpG7f8,6n|sVL-gU/AyC&g!e$' );
define( 'SECURE_AUTH_SALT', '8a4tK[hbZkZkl[R4?Qt_Ih7S4Wa`[(HK2+%1xvP}CFQ#4RQG.^:yD>#C?EP`x#(3' );
define( 'LOGGED_IN_SALT',   'U^nc,JQD<Ap*ie>[)!7<IR%s#8AeaQZha<{8A^;0]#U7JBVw.%-(gY:IXn_R] Xa' );
define( 'NONCE_SALT',       'ME`_}Ut>lP |/feOPN`Lu12T$aPT73Md=am_kSljLN~x?;m!z(dF!-}3:kaiB:bl' );

/**#@-*/

/**
 * WordPress veritabanı tablo ön eki.
 *
 * Tüm kurulumlara ayrı bir önek vererek bir veritabanına birden fazla kurulum yapabilirsiniz.
 * Sadece rakamlar, harfler ve alt çizgi lütfen.
 *
 * Kurulum sırasında veritabanı tabloları belirtilen önek ile oluşturulur. 
 * WordPress kurulduktan sonra bu değeri değiştirmek, sitenin kurulmamış
 * olduğunu düşünmesine neden olur.
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/#table-prefix
 */
$table_prefix = 'wp_';

/**
 * Geliştiriciler için: WordPress hata ayıklama modu.
 *
 * Bu değeri true olarak ayarlayıp geliştirme sırasında hataların ekrana
 * basılmasını sağlayabilirsiniz. Tema ve eklenti geliştiricilerinin geliştirme
 * aşamasında WP_DEBUG kullanmalarını önemle tavsiye ederiz.
 * 
 * Hata ayıklama için kullanabilecek diğer sabitler ile ilgili daha fazla bilgiyi
 * belgelerden edinebilirsiniz.
 * 
 * @link https://developer.wordpress.org/advanced-administration/debug/debug-wordpress/
 */

/* Her türlü özel değeri bu satı ile "Hepsi bu kadar" yazan satır arasına ekleyebilirsiniz. */

define('HO_GEMINI_KEY', 'BURAYA_API_ANAHTARI');
define('HO_GEMINI_MODEL', 'gemini-3.5-flash-lite');

define('HO_TTS_VOICE', 'Charon');

define('HO_TTS_MODEL', 'gemini-2.5-flash-preview-tts');

define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);
/* Hepsi bu kadar. Mutlu bloglamalar! */

/** WordPress dizini için mutlak yol. */
if ( ! defined( 'ABSPATH' ) ) {
    define( 'ABSPATH', __DIR__ . '/' );
}

/** WordPress değişkenlerini ve yollarını kurar. */
require_once ABSPATH . 'wp-settings.php';


define('CONCATENATE_SCRIPTS', false);