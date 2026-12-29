<?php
/**
 * JP News Daily - Lightweight Full-Page Cache Drop-in
 * Serves cached public HTML before WordPress connects to the database.
 * Strictly bypasses wp-admin, REST API, POST requests, query strings, and logged-in users.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( PHP_SAPI === 'cli' || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
    return;
}

$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( $_SERVER['REQUEST_METHOD'] ) : 'GET';
if ( $method !== 'GET' && $method !== 'HEAD' ) {
    return;
}

if ( ! empty( $_SERVER['QUERY_STRING'] ) ) {
    return;
}

$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/';
$path = parse_url( $uri, PHP_URL_PATH );
if ( ! is_string( $path ) || $path === '' ) {
    $path = '/';
}

// Bypass admin, login, REST API, cron, feeds, XML-RPC, and admin-ajax
if ( preg_match( '#^/(wp-admin|wp-login\.php|wp-json|xmlrpc\.php|wp-cron\.php|wp-signup\.php|wp-activate\.php)#i', $path ) ) {
    return;
}
if ( false !== stripos( $path, 'admin-ajax.php' ) ) {
    return;
}
if ( preg_match( '#/feed/?$#i', $path ) ) {
    return;
}

// Bypass logged-in users, password-protected posts, and recent commenters
if ( ! empty( $_COOKIE ) ) {
    foreach ( array_keys( $_COOKIE ) as $cookie_name ) {
        if (
            strpos( $cookie_name, 'wordpress_logged_in_' ) === 0 ||
            strpos( $cookie_name, 'wordpress_sec_' ) === 0 ||
            strpos( $cookie_name, 'wp-postpass_' ) === 0 ||
            strpos( $cookie_name, 'comment_author_' ) === 0
        ) {
            if ( ! headers_sent() ) {
                header( 'X-JPND-Cache: BYPASS' );
            }
            return;
        }
    }
}

$cache_dir = '/tmp/jpnd-page-cache';
$cache_ttl = 3600; // 1 hour; automatically purged on post/comment/menu/theme changes
$host      = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( (string) $_SERVER['HTTP_HOST'] ) : 'jpnewsdaily.com';
$scheme    = ( ! empty( $_SERVER['HTTPS'] ) && $_SERVER['HTTPS'] !== 'off' ) ? 'https' : 'http';
$cache_key = md5( $scheme . '://' . $host . $path );
$cache_file = $cache_dir . '/' . $cache_key . '.html';

if ( is_readable( $cache_file ) ) {
    $mtime = @filemtime( $cache_file );
    if ( $mtime !== false && ( time() - $mtime ) < $cache_ttl ) {
        if ( ! headers_sent() ) {
            header( 'Content-Type: text/html; charset=UTF-8' );
            header( 'X-JPND-Cache: HIT' );
            header( 'Cache-Control: public, max-age=60' );
        }
        if ( $method !== 'HEAD' ) {
            readfile( $cache_file );
        }
        exit;
    }
}

if ( ! headers_sent() ) {
    header( 'X-JPND-Cache: MISS' );
}

$GLOBALS['jpnd_cache_file'] = $cache_file;
$GLOBALS['jpnd_cache_dir']  = $cache_dir;

ob_start( function ( $buffer ) {
    if ( ! is_string( $buffer ) || strlen( $buffer ) < 256 ) {
        return $buffer;
    }
    if ( defined( 'DONOTCACHEPAGE' ) && DONOTCACHEPAGE ) {
        return $buffer;
    }
    if ( http_response_code() !== 200 ) {
        return $buffer;
    }
    if ( function_exists( 'is_user_logged_in' ) && is_user_logged_in() ) {
        return $buffer;
    }
    if ( function_exists( 'is_admin' ) && is_admin() ) {
        return $buffer;
    }
    if ( function_exists( 'is_404' ) && is_404() ) {
        return $buffer;
    }
    if ( function_exists( 'is_search' ) && is_search() ) {
        return $buffer;
    }
    // Only cache HTML documents
    if ( stripos( $buffer, '<html' ) === false || stripos( $buffer, '</html>' ) === false ) {
        return $buffer;
    }

    $dir  = $GLOBALS['jpnd_cache_dir'];
    $file = $GLOBALS['jpnd_cache_file'];
    if ( ! is_dir( $dir ) ) {
        @mkdir( $dir, 0775, true );
    }
    if ( is_dir( $dir ) && is_writable( $dir ) ) {
        $tmp = $file . '.' . uniqid( '', true ) . '.tmp';
        if ( @file_put_contents( $tmp, $buffer, LOCK_EX ) !== false ) {
            @rename( $tmp, $file );
        } else {
            @unlink( $tmp );
        }
    }
    return $buffer;
} );
