<?php
/**
 * Standalone frame: everything the BuddyBoss Theme used to provide that the
 * Yardhood templates rely on (theme supports, menu locations, header helpers,
 * community page wrapper, and carrying settings over from the old child theme).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'buddypress' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'responsive-embeds' );
	/* Same location names the old theme used, so menus stay assigned. */
	register_nav_menus( array(
		'header-menu'            => 'Main menu',
		'header-menu-logout'     => 'Main menu (signed out)',
		'mobile-menu-logged-in'  => 'Phone menu (signed in)',
		'mobile-menu-logged-out' => 'Phone menu (signed out)',
		'footer-menu'            => 'Footer menu',
	) );
} );

/* Carry menu locations and other settings over from the old child theme the first time. */
add_action( 'after_switch_theme', function () {
	if ( get_option( 'yh_standalone_mods_copied' ) ) {
		return;
	}
	$old = get_option( 'theme_mods_yardhood' );
	if ( is_array( $old ) ) {
		$new = (array) get_option( 'theme_mods_' . get_stylesheet(), array() );
		foreach ( $old as $k => $v ) {
			if ( ! isset( $new[ $k ] ) ) {
				$new[ $k ] = $v;
			}
		}
		update_option( 'theme_mods_' . get_stylesheet(), $new );
	}
	update_option( 'yh_standalone_mods_copied', 1 );
} );

/* Also read the old menu locations while previewing, before the switch. */
add_filter( 'theme_mod_nav_menu_locations', function ( $locs ) {
	if ( ! empty( $locs ) ) {
		return $locs;
	}
	$old = get_option( 'theme_mods_yardhood' );
	return ( is_array( $old ) && ! empty( $old['nav_menu_locations'] ) ) ? $old['nav_menu_locations'] : $locs;
} );

add_action( 'wp_enqueue_scripts', function () {
	$dir = get_stylesheet_directory();
	wp_enqueue_style( 'yh-frame', get_stylesheet_directory_uri() . '/assets/frame.css', array(), filemtime( $dir . '/assets/frame.css' ) );
	wp_enqueue_script( 'yh-frame', get_stylesheet_directory_uri() . '/assets/frame.js', array(), filemtime( $dir . '/assets/frame.js' ), true );
}, 5 );

/* The old theme always added these body classes; the stylesheet targets them. */
add_filter( 'body_class', function ( $c ) {
	$c[] = 'yardhood';
	$c[] = 'bb-template-v2';
	if ( yh_is_community() ) {
		$c[] = 'yh-community';
	}
	return array_unique( $c );
} );

/** True on BuddyBoss community screens (members, groups, feed, messages, profile). */
function yh_is_community() {
	return function_exists( 'is_buddypress' ) && is_buddypress();
}

/** Small inline icons for the header (no icon font needed). */
function yh_icon( $name ) {
	$p = array(
		'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
		'mail'   => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
		'bell'   => '<path d="M6 16V11a6 6 0 1 1 12 0v5l2 2H4z"/><path d="M10 20a2 2 0 0 0 4 0"/>',
	);
	return '<svg class="yh-ico" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ( $p[ $name ] ?? '' ) . '</svg>';
}

/** Unread badge for messages or notifications. */
function yh_head_count( $what ) {
	$n = 0;
	$uid = get_current_user_id();
	if ( 'messages' === $what && function_exists( 'messages_get_unread_count' ) ) {
		$n = (int) messages_get_unread_count( $uid );
	} elseif ( 'notifications' === $what && function_exists( 'bp_notifications_get_unread_notification_count' ) ) {
		$n = (int) bp_notifications_get_unread_notification_count( $uid );
	}
	return $n ? '<span class="yh-badge count">' . ( $n > 9 ? '9+' : $n ) . '</span>' : '';
}

/** Links in the profile dropdown. */
function yh_user_menu_links() {
	$links = array( 'Your Yard' => home_url( '/your-yard/' ) );
	if ( function_exists( 'bp_loggedin_user_domain' ) ) {
		$me = trailingslashit( bp_loggedin_user_domain() );
		$links['Profile']       = $me;
		$links['Edit profile']  = $me . 'profile/edit/';
		$links['Messages']      = $me . ( function_exists( 'bp_get_messages_slug' ) ? bp_get_messages_slug() : 'messages' ) . '/';
		$links['Notifications'] = $me . ( function_exists( 'bp_get_notifications_slug' ) ? bp_get_notifications_slug() : 'notifications' ) . '/';
		$links['Connections']   = $me . 'friends/';
		$links['My groups']     = $me . 'groups/';
		$links['Account']       = $me . 'settings/';
	}
	if ( current_user_can( 'manage_options' ) ) {
		$links['Site admin'] = admin_url();
	}
	return $links;
}
