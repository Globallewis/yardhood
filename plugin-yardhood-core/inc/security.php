<?php
/**
 * Security settings Skye approved on Dec 26 2026:
 * XML-RPC off, and the member list and profiles for signed-in members only.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Turn off XML-RPC, an old remote sign-in door the site does not use.
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter( 'xmlrpc_methods', '__return_empty_array' );
add_filter( 'wp_headers', function ( $headers ) {
	unset( $headers['X-Pingback'] );
	return $headers;
} );
add_action( 'init', function () {
	if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
		status_header( 403 );
		exit;
	}
}, 0 );

// Member directory and member profiles: signed-in members only.
add_action( 'template_redirect', function () {
	if ( is_user_logged_in() || ! function_exists( 'bp_is_members_directory' ) ) {
		return;
	}
	$is_profile = function_exists( 'bp_is_user' ) && bp_is_user();
	if ( bp_is_members_directory() || $is_profile ) {
		$back = isset( $_SERVER['REQUEST_URI'] ) ? home_url( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : home_url( '/' );
		wp_safe_redirect( wp_login_url( esc_url_raw( $back ) ) );
		exit;
	}
}, 5 );

// The same lists through the REST API stay closed to visitors who are not signed in.
add_filter( 'rest_pre_dispatch', function ( $result, $server, $request ) {
	if ( null !== $result || is_user_logged_in() ) {
		return $result;
	}
	$route = (string) $request->get_route();
	if ( preg_match( '#^/(buddyboss/v1/members|wp/v2/users)(/|$)#', $route ) ) {
		return new WP_Error( 'rest_forbidden', 'Members only.', array( 'status' => 401 ) );
	}
	return $result;
}, 10, 3 );
