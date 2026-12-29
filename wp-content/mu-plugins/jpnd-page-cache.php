<?php
/**
 * Plugin Name: JP News Daily Page Cache Invalidator
 * Description: Automatically purges the lightweight full-page cache on content or site updates.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function jpnd_purge_page_cache() {
    $dir = '/tmp/jpnd-page-cache';
    if ( ! is_dir( $dir ) ) {
        return;
    }
    $files = @glob( $dir . '/*.html' );
    if ( is_array( $files ) ) {
        foreach ( $files as $f ) {
            @unlink( $f );
        }
    }
}

add_action( 'save_post', 'jpnd_purge_page_cache' );
add_action( 'deleted_post', 'jpnd_purge_page_cache' );
add_action( 'trashed_post', 'jpnd_purge_page_cache' );
add_action( 'untrashed_post', 'jpnd_purge_page_cache' );
add_action( 'transition_post_status', 'jpnd_purge_page_cache' );
add_action( 'wp_insert_comment', 'jpnd_purge_page_cache' );
add_action( 'edit_comment', 'jpnd_purge_page_cache' );
add_action( 'deleted_comment', 'jpnd_purge_page_cache' );
add_action( 'switch_theme', 'jpnd_purge_page_cache' );
add_action( 'customize_save_after', 'jpnd_purge_page_cache' );
add_action( 'wp_update_nav_menu', 'jpnd_purge_page_cache' );
add_action( 'created_term', 'jpnd_purge_page_cache' );
add_action( 'edited_term', 'jpnd_purge_page_cache' );
add_action( 'delete_term', 'jpnd_purge_page_cache' );
