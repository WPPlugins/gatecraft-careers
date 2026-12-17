<?php
declare(strict_types=1);

namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;

/*
 * The only file that reads $_GET, $_POST and $_SERVER. Everything is sanitised for its type as it is read.
 * Form fields are read only after the nonce has been verified, as the first step of post_field(), so no value from an
 * unverified form ever reaches the plugin. $_FILES is read here too from phase 4 (resume uploads).
 */

const NONCE_ACTION = 'gccareers';
const NONCE_FIELD = '_gccnonce';

/** True when the request carries a valid plugin nonce. */
function nonce_ok(): bool
{
    if (!isset($_POST[NONCE_FIELD])) {
        return false;
    }
    return (bool)wp_verify_nonce(sanitize_text_field(wp_unslash($_POST[NONCE_FIELD])), NONCE_ACTION);
}

/**
 * One submitted form field, sanitised for its type. Null when the nonce is not valid or the field was not sent.
 *   line   one line of text, sanitize_text_field(), at most $max characters
 *   text   several lines, sanitize_textarea_field(), at most $max characters
 *   email  sanitize_email(), then is_email(); an address that is not valid comes back as ''
 *   int    a whole number
 *   flag   1 when the field is sent and not empty, else 0
 *   list   an array field (rows[0][label]=...), every leaf sanitize_textarea_field() and cut to $max characters
 */
function post_field(string $key, string $type = 'line', int $max = 200)
{
    // 1. The nonce, on its own. Nothing is read without it.
    if (!isset($_POST[NONCE_FIELD])) {
        return null;
    }
    if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST[NONCE_FIELD])), NONCE_ACTION)) {
        return null;
    }

    // 2. Only then the field.
    if ($type === 'flag') return empty($_POST[$key]) ? 0 : 1;
    if ($type === 'list') {
        if (!isset($_POST[$key]) || !is_array($_POST[$key])) return null;
        $clean = map_deep(wp_unslash($_POST[$key]), 'sanitize_textarea_field');
        return map_deep($clean, fn($v) => mb_substr((string)$v, 0, $max));
    }
    if (!isset($_POST[$key]) || !is_string($_POST[$key])) return null;
    switch ($type) {
        case 'line':
            return mb_substr(sanitize_text_field(wp_unslash($_POST[$key])), 0, $max);
        case 'text':
            return mb_substr(sanitize_textarea_field(wp_unslash($_POST[$key])), 0, $max);
        case 'email':
            $v = sanitize_email(wp_unslash($_POST[$key]));
            return is_email($v) ? $v : '';
        case 'int':
            return (int)sanitize_text_field(wp_unslash($_POST[$key]));
    }
    return null;
}

/** A request header or server value as plain text. */
function server(string $key): string
{
    return isset($_SERVER[$key]) ? sanitize_text_field(wp_unslash((string)$_SERVER[$key])) : '';
}

/** A query string value as plain text. Read-only uses: which screen to show, which page of a list. */
function get_str(string $key, int $max = 200): string
{
    return isset($_GET[$key]) && is_string($_GET[$key]) ? mb_substr(sanitize_text_field(wp_unslash($_GET[$key])), 0, $max) : '';
}

function get_int(string $key, int $default = 0): int
{
    $v = get_str($key, 12);
    return $v !== '' && ctype_digit($v) ? (int)$v : $default;
}

function method(): string
{
    return server('REQUEST_METHOD') === 'POST' ? 'POST' : 'GET';
}

/**
 * One uploaded file, after the nonce check. Null when nothing was chosen. Otherwise [tmp, name, size, error], where
 * error is a PHP upload error code (0 is fine) and tmp is a real upload of this request. The name is display text only.
 */
function post_file(string $key): ?array
{
    // 1. The nonce, on its own. Nothing is read without it.
    if (!isset($_POST[NONCE_FIELD])) {
        return null;
    }
    if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST[NONCE_FIELD])), NONCE_ACTION)) {
        return null;
    }

    // 2. Only then the file. PHP fills $_FILES itself (WordPress adds no slashes); is_uploaded_file() proves tmp is ours.
    if (!isset($_FILES[$key]) || !is_array($_FILES[$key]) || !isset($_FILES[$key]['error']) || is_array($_FILES[$key]['error'])) return null;
    $error = (int)$_FILES[$key]['error'];
    if ($error === UPLOAD_ERR_NO_FILE) return null;
    $tmp = isset($_FILES[$key]['tmp_name']) ? sanitize_text_field((string)$_FILES[$key]['tmp_name']) : '';
    if ($error === UPLOAD_ERR_OK && ($tmp === '' || !is_uploaded_file($tmp))) $error = UPLOAD_ERR_NO_FILE;
    $name = isset($_FILES[$key]['name']) ? mb_substr(sanitize_file_name(wp_unslash((string)$_FILES[$key]['name'])), 0, 100) : '';
    return ['tmp' => $tmp, 'name' => $name, 'size' => isset($_FILES[$key]['size']) ? (int)$_FILES[$key]['size'] : 0, 'error' => $error];
}

/** A cookie that holds a private-link token: 64 hex characters, or ''. */
function cookie_token(string $key): string
{
    if (!isset($_COOKIE[$key]) || !is_string($_COOKIE[$key])) return '';
    $v = sanitize_text_field(wp_unslash($_COOKIE[$key]));
    return preg_match('/^[a-f0-9]{64}$/', $v) ? $v : '';
}

/** A token from the query string (the link in an email): 64 hex characters, or ''. */
function get_token(string $key): string
{
    $v = get_str($key, 64);
    return preg_match('/^[a-f0-9]{64}$/', $v) ? $v : '';
}
