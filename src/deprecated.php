<?php
/**
 * Global helpers of 1.x, deprecated in 2.0.0.
 *
 * Themes and snippets may still call them; each one works as before and
 * tells developers, through _deprecated_function(), that it goes in a later
 * major version (decision round 18). The plugin itself does not call them.
 *
 * @package Githuber
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'githuber_get_current_post_id' ) ) {
	/**
	 * ID of the current post: the global post, else the request's `post` or
	 * `post_ID`.
	 *
	 * @deprecated 2.0.0 Use get_the_ID() or the post object you have.
	 *
	 * @return int
	 */
	function githuber_get_current_post_id() {
		_deprecated_function( __FUNCTION__, '2.0.0', 'get_the_ID()' );

		$post = get_post();

		if ( $post ) {
			return (int) $post->ID;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only lookup of an ID, as in 1.x.
		if ( ! empty( $_REQUEST['post'] ) ) {
			return absint( $_REQUEST['post'] );
		}

		return empty( $_REQUEST['post_ID'] ) ? 0 : absint( $_REQUEST['post_ID'] );
		// phpcs:enable
	}
}

if ( ! function_exists( 'githuber_get_current_post_type' ) ) {
	/**
	 * Post type of the current screen or post.
	 *
	 * @deprecated 2.0.0 Use get_post_type() or get_current_screen().
	 *
	 * @return string
	 */
	function githuber_get_current_post_type() {
		_deprecated_function( __FUNCTION__, '2.0.0', 'get_post_type()' );

		global $typenow, $current_screen;

		$post = get_post();

		if ( $post && $post->post_type ) {
			return sanitize_key( $post->post_type );
		}

		if ( ! empty( $typenow ) ) {
			return sanitize_key( $typenow );
		}

		if ( ! empty( $current_screen ) && ! empty( $current_screen->post_type ) ) {
			return sanitize_key( $current_screen->post_type );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only lookup of a type, as in 1.x.
		if ( ! empty( $_REQUEST['post_type'] ) ) {
			return sanitize_key( wp_unslash( $_REQUEST['post_type'] ) );
		}

		if ( ! empty( $_REQUEST['post'] ) ) {
			return sanitize_key( (string) get_post_type( absint( $_REQUEST['post'] ) ) );
		}
		// phpcs:enable

		return '';
	}
}

if ( ! function_exists( 'githuber_current_user_can' ) ) {
	/**
	 * Whether the current user may do something with the current post.
	 *
	 * @deprecated 2.0.0 Use current_user_can( $capability, $post_id ).
	 *
	 * @param string $action Capability.
	 * @return bool
	 */
	function githuber_current_user_can( $action ) {
		_deprecated_function( __FUNCTION__, '2.0.0', 'current_user_can()' );

		$post = get_post();

		return current_user_can( $action, $post ? $post->ID : 0 );
	}
}

if ( ! function_exists( 'githuber_load_view' ) ) {
	/**
	 * Rendered a template of the 1.x screens. Those templates are gone, so
	 * it returns null, what 1.x returned for a missing template.
	 *
	 * @deprecated 2.0.0 No replacement.
	 *
	 * @param string $template_path Template.
	 * @param array  $data          Template data.
	 * @return null
	 */
	function githuber_load_view( $template_path, $data = array() ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Public signature since 1.0.
		_deprecated_function( __FUNCTION__, '2.0.0' );

		return null;
	}
}
