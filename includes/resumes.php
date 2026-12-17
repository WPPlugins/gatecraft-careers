<?php
declare(strict_types=1);

namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;

/*
 * Resumes. Every upload is treated as hostile: it must prove it is a PDF three ways, carry no active content, and is then
 * stored under a random name with no extension in a private folder, encrypted when the site has a key. A resume never
 * has a public address: staff open it only through a checked download handler (phase 5).
 *
 * Encryption: libsodium secretstream (WordPress bundles sodium_compat) with a 32-byte key from wp-config.php:
 *   define('GCCAREERS_FILE_KEY', '<44 characters of base64>');
 * Without the key, files are stored as they are and the plugin's own screens say so.
 */

const RESUME_MAX_MB = 5;
const ENC_CHUNK = 8192;
const OPT_PRIVATE_DIR = 'gccareers_private_dir';
const FILE_MODE = 0640; // private files: only the PHP user that wrote them reads them (FS_CHMOD_FILE exists only after WP_Filesystem())
const KEEP_SECONDS = 7200; // a resume kept while the applicant fixes another field: as long as the form timer

/** The site's file key, or '' when none (or a broken one) is set. */
function file_key(): string
{
    if (!defined('GCCAREERS_FILE_KEY')) return '';
    $k = base64_decode((string)GCCAREERS_FILE_KEY, true);
    return is_string($k) && strlen($k) === SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES ? $k : '';
}

/** Direct file access, the only kind that can work during an anonymous upload. */
function fs(): \WP_Filesystem_Direct
{
    static $fs = null;
    if ($fs === null) {
        require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
        require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
        $fs = new \WP_Filesystem_Direct(null);
    }
    return $fs;
}

/**
 * uploads/gccareers-private/<random folder>/, with deny files at both levels. The random part is made once and kept in
 * an option, so nobody can guess where resumes are even where the server ignores .htaccess (nginx).
 */
function private_dir(): string
{
    $base = trailingslashit((string)wp_upload_dir(null, false)['basedir']) . 'gccareers-private/';
    $sub = (string)get_option(OPT_PRIVATE_DIR, '');
    if (!preg_match('/^[a-f0-9]{32}$/', $sub)) {
        $sub = bin2hex(random_bytes(16));
        update_option(OPT_PRIVATE_DIR, $sub, false);
    }
    $dir = $base . $sub . '/';
    $fs = fs();
    foreach ([$base, $dir] as $d) {
        if (!$fs->is_dir($d)) wp_mkdir_p($d);
        if (!$fs->exists($d . 'index.php')) $fs->put_contents($d . 'index.php', "<?php\n// Silence.\n", FILE_MODE);
        if (!$fs->exists($d . '.htaccess')) $fs->put_contents($d . '.htaccess', "Require all denied\nDeny from all\n", FILE_MODE);
    }
    return $dir;
}

/** The upload limit in bytes: the owner's choice, 1 to 5 MB. */
function resume_max_bytes(): int
{
    $mb = (int)settings()['resume_max_mb'];
    return max(1, min(RESUME_MAX_MB, $mb)) * 1024 * 1024;
}

/**
 * Check a file before it is stored. '' when it is a plain PDF, else a message for the applicant.
 * $name is the name the visitor's computer gave, $bytes the content.
 */
function resume_problem(string $bytes, string $name, string $tmpPath): string
{
    $notPdf = __('This file is not a PDF. Please choose a PDF file.', 'gatecraft-careers');
    $size = strlen($bytes);
    if ($size === 0) return __('This file is empty. Please choose your resume again.', 'gatecraft-careers');
    /* translators: %d: size limit in megabytes */
    if ($size > resume_max_bytes()) return sprintf(__('This file is larger than %d MB. Please choose a smaller PDF.', 'gatecraft-careers'), (int)(resume_max_bytes() / 1048576));
    // 1. The name must end in .pdf and WordPress must agree it is a PDF.
    if (!preg_match('/\.pdf$/i', $name)) return $notPdf;
    $wp = wp_check_filetype_and_ext($tmpPath, $name, ['pdf' => 'application/pdf']);
    if (($wp['type'] ?? '') !== 'application/pdf' || ($wp['ext'] ?? '') !== 'pdf') return $notPdf;
    // 2. The bytes themselves must say PDF.
    $finfo = new \finfo(FILEINFO_MIME_TYPE);
    if ($finfo->buffer($bytes) !== 'application/pdf') return $notPdf;
    // 3. A PDF starts with %PDF- and ends with %%EOF.
    if (!str_starts_with($bytes, '%PDF-') || !str_contains(substr($bytes, -1024), '%%EOF')) return $notPdf;
    // A web page wearing a PDF header: markup near the start, where a real PDF has only its header and first objects.
    if (preg_match('/<(?:!doctype|html|head|body|script|iframe|svg|object|embed)\b/i', substr($bytes, 0, 1024))) return $notPdf;
    // Active content. PDF names may hide letters as #xx, so those are decoded before the scan.
    // Accepted risk: content inside compressed streams is not unpacked; resumes are only ever downloaded, never shown inline.
    $plain = preg_replace_callback('/#([0-9a-fA-F]{2})/', fn($m) => chr((int)hexdec($m[1])), $bytes) ?? $bytes;
    if (preg_match('#/Encrypt\b#', $plain)) return __('This PDF is protected with a password. Please save it without protection and try again.', 'gatecraft-careers');
    if (preg_match('#/(JavaScript|JS|Launch|EmbeddedFiles?|RichMedia|XFA)\b#', $plain)) {
        return __('This PDF contains interactive content. Please save it as a plain PDF and try again.', 'gatecraft-careers');
    }
    return '';
}

/** Encrypt with the site key: a 24-byte header, then 8 KB chunks. */
function encrypt_bytes(string $plain, string $key): string
{
    [$state, $header] = sodium_crypto_secretstream_xchacha20poly1305_init_push($key);
    $out = $header;
    $chunks = $plain === '' ? [''] : str_split($plain, ENC_CHUNK); // str_split('') is [] on PHP 8.2+
    $last = count($chunks) - 1;
    foreach ($chunks as $i => $c) {
        $tag = $i === $last ? SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL : SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE;
        $out .= sodium_crypto_secretstream_xchacha20poly1305_push($state, $c, '', $tag);
    }
    return $out;
}

/** Decrypt, or null when the file was changed, cut short or the key is wrong. */
function decrypt_bytes(string $cipher, string $key): ?string
{
    $hl = SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES;
    if (strlen($cipher) < $hl) return null;
    try {
        $state = sodium_crypto_secretstream_xchacha20poly1305_init_pull(substr($cipher, 0, $hl), $key);
        $out = '';
        $done = false;
        foreach (str_split(substr($cipher, $hl), ENC_CHUNK + SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_ABYTES) as $c) {
            if ($done) return null;
            $r = sodium_crypto_secretstream_xchacha20poly1305_pull($state, $c);
            if ($r === false) return null;
            [$m, $tag] = $r;
            $out .= $m;
            $done = $tag === SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL;
        }
        return $done ? $out : null;
    } catch (\Throwable $e) {
        return null;
    }
}

/**
 * Store a checked PDF. Returns the new files row id. The file belongs to $appId, or, while the applicant fixes another
 * field, to nobody yet: then $keepToken is set and only its hash is stored.
 */
function store_resume(string $bytes, string $original, int $jobId, int $appId = 0, string $keepToken = ''): int
{
    global $wpdb;
    $key = file_key();
    $stored = bin2hex(random_bytes(32));
    $data = $key !== '' ? encrypt_bytes($bytes, $key) : $bytes;
    if (!fs()->put_contents(private_dir() . $stored, $data, FILE_MODE)) return 0;
    $wpdb->insert(tbl('files'), [
        'application_id' => $appId, 'job_id' => $jobId, 'keep_hash' => $keepToken !== '' ? token_hash($keepToken) : '',
        'file_name' => $stored, 'original' => mb_substr($original, 0, 100), 'size' => strlen($bytes),
        'sha256' => hash('sha256', $bytes), 'encrypted' => $key !== '' ? 1 : 0, 'created_at' => current_time('mysql', true),
    ], ['%d', '%d', '%s', '%s', '%s', '%d', '%s', '%d', '%s']);
    return (int)$wpdb->insert_id;
}

/** The plain bytes of a stored resume, or null when it is missing, changed or cannot be decrypted. */
function read_resume(array $file): ?string
{
    if (!preg_match('/^[a-f0-9]{64}$/', (string)$file['file_name'])) return null;
    $path = private_dir() . $file['file_name'];
    if (!fs()->exists($path)) return null;
    $data = (string)fs()->get_contents($path);
    if ((int)$file['encrypted'] === 1) {
        $key = file_key();
        $data = $key !== '' ? decrypt_bytes($data, $key) : null;
    }
    return $data !== null && hash_equals((string)$file['sha256'], hash('sha256', $data)) ? $data : null;
}

/** A resume kept for this job while the applicant fixed another field, or null. */
function kept_resume(string $keepToken, int $jobId): ?array
{
    global $wpdb;
    if (!preg_match('/^[a-f0-9]{64}$/', $keepToken)) return null;
    $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE keep_hash = %s AND application_id = 0 AND job_id = %d', tbl('files'), token_hash($keepToken), $jobId), ARRAY_A);
    if (!$row || strtotime((string)$row['created_at'] . ' UTC') < time() - KEEP_SECONDS) return null;
    return $row;
}

/** Give a kept resume to its application. */
function attach_resume(int $fileId, int $appId): void
{
    global $wpdb;
    $wpdb->update(tbl('files'), ['application_id' => $appId, 'keep_hash' => ''], ['id' => $fileId], ['%d', '%s'], ['%d']);
}

/** Delete files rows and the files themselves. */
function delete_file_rows(array $rows): void
{
    global $wpdb;
    foreach ($rows as $f) {
        if (preg_match('/^[a-f0-9]{64}$/', (string)$f['file_name'])) fs()->delete(private_dir() . $f['file_name']);
        $wpdb->delete(tbl('files'), ['id' => (int)$f['id']], ['%d']);
    }
}

function delete_resumes_of(int $appId): void
{
    global $wpdb;
    delete_file_rows((array)$wpdb->get_results($wpdb->prepare('SELECT id, file_name FROM %i WHERE application_id = %d', tbl('files'), $appId), ARRAY_A));
}

/** Daily: resumes kept for a form that was never sent again. */
function purge_kept_resumes(): void
{
    global $wpdb;
    $cut = gmdate('Y-m-d H:i:s', time() - KEEP_SECONDS);
    delete_file_rows((array)$wpdb->get_results($wpdb->prepare('SELECT id, file_name FROM %i WHERE application_id = 0 AND created_at < %s', tbl('files'), $cut), ARRAY_A));
}
add_action(CRON_DAILY, __NAMESPACE__ . '\\purge_kept_resumes');

// Without a key, the plugin's own screens say so (and only those).
add_action('admin_notices', function (): void {
    if (admin_page_slug() === '' || !current_user_can(CAP_MANAGE) || file_key() !== '') return;
    $msg = defined('GCCAREERS_FILE_KEY')
        ? __('The resume encryption key in wp-config.php is not valid, so new resumes are stored without encryption.', 'gatecraft-careers')
        : __('Resumes are stored without encryption until an encryption key is added to wp-config.php. They are still private and have no public address.', 'gatecraft-careers');
    echo '<div class="notice notice-warning"><p>' . esc_html($msg) . '</p></div>';
});
