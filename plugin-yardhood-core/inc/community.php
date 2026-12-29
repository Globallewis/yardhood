<?php
/**
 * Community glue for BuddyBoss: group types, 18+ signup check, host request log screen.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'bp_groups_register_group_types', function () {
	if ( ! function_exists( 'bp_groups_register_group_type' ) ) {
		return;
	}
	bp_groups_register_group_type( 'official', array(
		'labels'                => array( 'name' => 'The Yard', 'singular_name' => 'Official space' ),
		'has_directory'         => 'the-yard',
		'show_in_create_screen' => false,
		'show_in_list'          => true,
		'description'           => 'Official Yardhood spaces.',
	) );
	bp_groups_register_group_type( 'member', array(
		'labels'                => array( 'name' => 'The Hood', 'singular_name' => 'Member group' ),
		'has_directory'         => 'the-hood',
		'show_in_create_screen' => true,
		'create_screen_checked' => true,
		'show_in_list'          => true,
		'description'           => 'Groups started by members.',
	) );
} );

// New groups made by members default to the member type.
/* Tag member groups as soon as they exist, even if the host leaves the setup steps early. */
add_action( 'groups_created_group', function ( $group_id ) {
	if ( function_exists( 'bp_groups_get_group_type' ) && ! bp_groups_get_group_type( $group_id ) ) {
		bp_groups_set_group_type( $group_id, 'member' );
	}
}, 20 );

/* One time: tag any existing groups that missed it. */
add_action( 'admin_init', function () {
	if ( get_option( 'yh_member_type_backfill_v1' ) || ! function_exists( 'groups_get_groups' ) || ! function_exists( 'bp_groups_set_group_type' ) ) {
		return;
	}
	$res = groups_get_groups( array( 'per_page' => 200, 'show_hidden' => true ) );
	foreach ( (array) ( $res['groups'] ?? array() ) as $g ) {
		if ( ! bp_groups_get_group_type( $g->id ) ) {
			bp_groups_set_group_type( $g->id, 'member' );
		}
	}
	update_option( 'yh_member_type_backfill_v1', 1 );
} );

add_action( 'groups_group_create_complete', function ( $group_id ) {
	if ( function_exists( 'bp_groups_get_group_type' ) && ! bp_groups_get_group_type( $group_id ) ) {
		bp_groups_set_group_type( $group_id, 'member' );
	}
} );

/* 18+ confirmation on the signup form. */
add_action( 'bp_before_registration_submit_buttons', function () {
	echo '<div class="yh-adult-check" style="margin:16px 0"><label><input type="checkbox" name="yh_adult" value="1" ' . checked( ! empty( $_POST['yh_adult'] ), true, false ) . '> I am 18 or older. Yardhood is an adult community.</label>';
	do_action( 'bp_yh_adult_errors' );
	echo '</div>';
} );

add_action( 'bp_signup_validate', function () {
	if ( empty( $_POST['yh_adult'] ) ) {
		buddypress()->signup->errors['yh_adult'] = 'Please confirm you are 18 or older.';
	}
} );

add_action( 'bp_yh_adult_errors', function () {
	$errors = isset( buddypress()->signup->errors ) ? buddypress()->signup->errors : array();
	if ( ! empty( $errors['yh_adult'] ) ) {
		echo '<div class="error">' . esc_html( $errors['yh_adult'] ) . '</div>';
	}
} );

add_action( 'bp_core_signup_user', function ( $user_id ) {
	update_user_meta( $user_id, '_yh_adult_confirmed', time() );
} );

/* Plain WordPress registration fallback. */
add_action( 'register_form', function () {
	echo '<p><label><input type="checkbox" name="yh_adult" value="1"> I am 18 or older.</label></p>';
} );
add_filter( 'registration_errors', function ( $errors ) {
	if ( empty( $_POST['yh_adult'] ) ) {
		$errors->add( 'yh_adult', 'Please confirm you are 18 or older.' );
	}
	return $errors;
} );
add_action( 'user_register', function ( $user_id ) {
	if ( ! empty( $_POST['yh_adult'] ) ) {
		update_user_meta( $user_id, '_yh_adult_confirmed', time() );
	}
} );

/* Use the Yardhood (BuddyBoss Theme) look on community pages, not ReadyLaunch. */
add_filter( 'bb_is_readylaunch_enabled', '__return_false', 99 );
/* On the Yardhood Base preview, use the free Platform's own ReadyLaunch community layouts. */
add_filter( 'pre_option_bb_rl_enabled', function ( $pre ) {
	return ( did_action( 'setup_theme' ) && 'yardhood-base' === get_template() ) ? 1 : $pre;
} );

/* Yardhood skin for the ReadyLaunch community layouts (superseded by inc/rl-skin.php when present). */
add_action( 'wp_head', function () {
	if ( function_exists( 'yh_rl_on' ) || 'yardhood-base' !== get_template() ) {
		return;
	}
	echo '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,600&family=DM+Sans:wght@400;500;600;700&display=swap">';
	?>
<style id="yh-rl-skin">
body.bb-readylaunch-template{
--bb-rl-font-family-base:'DM Sans',system-ui,sans-serif;
--bb-rl-primary-color:#3B1E35;--bb-rl-background-brand-primary-color:#3B1E35;--bb-rl-background-brand-primary-hover-color:#4A2840;
--bb-rl-background-brand-secondary-color:#F1E4CF;--bb-rl-background-brand-secondary-hover-color:#E9D6B8;--bb-rl-background-brand-disabled-color:#9C8494;
--bb-rl-border-brand-primary-color:#3B1E35;--bb-rl-border-brand-secondary-color:#C79A3A;
--bb-rl-icon-brand-primary-color:#3B1E35;--bb-rl-icon-brand-secondary-color:#8E4B2F;--bb-rl-icon-brand-disabled-color:#9C8494;--bb-rl-icon-primary-color:#4A2C1D;
--bb-rl-text-brand-primary-color:#8E4B2F;--bb-rl-text-brand-secondary-color:#3B1E35;--bb-rl-text-secondary-color:#5E4A3F;
--bb-rl-background-info-primary-color:#3B1E35;--bb-rl-background-info-secondary-color:#F1E4CF;--bb-rl-border-info-primary-color:#3B1E35;--bb-rl-icon-info-primary-color:#3B1E35;
--bb-rl-background-color:#FFFBF4;--bb-rl-background-secondary-color:#F6EFE4;--bb-rl-background-secondary-hover-color:#F1E4CF;--bb-rl-background-hover-color:#F1E4CF;
--bb-rl-background-tertiary-color:#E0D2BE;--bb-rl-border-secondary-color:#E0D2BE;
font-family:'DM Sans',system-ui,sans-serif;color:#3B1E35;background:#F6EFE4;}
body.bb-readylaunch-template h1,body.bb-readylaunch-template h2,body.bb-readylaunch-template h3,body.bb-readylaunch-template .bb-rl-entry-title,body.bb-readylaunch-template .bb-rl-group-name,body.bb-readylaunch-template .bb-rl-member-name{font-family:'Playfair Display',Georgia,serif;}
body.bb-readylaunch-template .bb-rl-header{background:#3B1E35;border-bottom:0;}
body.bb-readylaunch-template .bb-rl-header,body.bb-readylaunch-template .bb-rl-header a,body.bb-readylaunch-template .bb-rl-header i,body.bb-readylaunch-template .bb-rl-header [class*=bb-icons]{color:#F6EFE4;}
body.bb-readylaunch-template .bb-rl-header .bb-rl-site-title,body.bb-readylaunch-template .bb-rl-header .site-title,body.bb-readylaunch-template .bb-rl-header .bb-rl-logo a{font-family:'Playfair Display',Georgia,serif;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:#F6EFE4;}
body.bb-readylaunch-template .bb-rl-header input[type=search]{background:#4A2840;border-color:#5A3A52;color:#F6EFE4;}
body.bb-readylaunch-template .bb-rl-header input[type=search]::placeholder{color:#E0D2BE;}
body.bb-readylaunch-template a{color:#8E4B2F;}
</style>
	<?php
}, 999 );

/* Official spaces use the issue photography until a real avatar or cover is uploaded. */
function yh_space_image_for_group( $group_id ) {
	if ( ! function_exists( 'groups_get_group' ) ) {
		return '';
	}
	$g = groups_get_group( $group_id );
	if ( empty( $g->slug ) ) {
		return '';
	}
	foreach ( yh_official_spaces() as $s ) {
		if ( $s['slug'] === $g->slug ) {
			return yh_img( $s['img'] );
		}
	}
	/* Member groups: a Yardhood photo until the host uploads their own. */
	$pool = array( 'hood-street', 'dinner-table', 'cookout', 'house', 'library', 'cover' );
	return yh_img( $pool[ (int) $group_id % count( $pool ) ] );
}

/* True when the host uploaded their own group photo. */
function yh_group_has_own_avatar( $group_id ) {
	$up = function_exists( 'bp_attachments_uploads_dir_get' ) ? bp_attachments_uploads_dir_get() : array();
	if ( empty( $up['basedir'] ) ) {
		return false;
	}
	$dir = trailingslashit( $up['basedir'] ) . 'group-avatars/' . (int) $group_id;
	return is_dir( $dir ) && (bool) glob( $dir . '/*-bpfull.*' );
}

add_filter( 'bp_core_fetch_avatar_url', function ( $url, $params ) {
	if ( empty( $params['object'] ) || 'group' !== $params['object'] || empty( $params['item_id'] ) ) {
		return $url;
	}
	if ( yh_group_has_own_avatar( (int) $params['item_id'] ) ) {
		return $url;
	}
	if ( $url && false === strpos( $url, 'group-avatar' ) && false === strpos( $url, 'mystery' ) && false === strpos( $url, 'default' ) ) {
		return $url;
	}
	$img = yh_space_image_for_group( (int) $params['item_id'] );
	return $img ? $img : $url;
}, 20, 2 );

add_filter( 'bp_core_fetch_avatar', function ( $html, $params ) {
	if ( empty( $params['object'] ) || 'group' !== $params['object'] || empty( $params['item_id'] ) ) {
		return $html;
	}
	if ( yh_group_has_own_avatar( (int) $params['item_id'] ) ) {
		return $html;
	}
	if ( false === strpos( $html, 'group-avatar' ) && false === strpos( $html, 'mystery' ) && false === strpos( $html, 'default' ) ) {
		return $html;
	}
	$img = yh_space_image_for_group( (int) $params['item_id'] );
	if ( ! $img ) {
		return $html;
	}
	return preg_replace( '/src=["\'][^"\']+["\']/', 'src="' . esc_url( $img ) . '" style="object-fit:cover"', $html, 1 );
}, 20, 2 );

add_filter( 'bp_attachments_pre_get_attachment', function ( $pre, $r ) {
	if ( null !== $pre || empty( $r['object_dir'] ) || 'groups' !== $r['object_dir'] || empty( $r['type'] ) || 'cover-image' !== $r['type'] ) {
		return $pre;
	}
	$upload = function_exists( 'bp_attachments_uploads_dir_get' ) ? bp_attachments_uploads_dir_get() : array();
	if ( ! empty( $upload['basedir'] ) ) {
		$dir = trailingslashit( $upload['basedir'] ) . 'groups/' . (int) $r['item_id'] . '/cover-image';
		if ( is_dir( $dir ) && glob( $dir . '/*' ) ) {
			return $pre; // A real cover exists.
		}
	}
	$img = yh_space_image_for_group( (int) $r['item_id'] );
	return $img ? $img : $pre;
}, 10, 2 );

/* ---------- Hosting: who may create a group ---------- */

function yh_user_is_host( $user_id = 0 ) {
	$user_id = $user_id ? $user_id : get_current_user_id();
	if ( ! $user_id ) {
		return false;
	}
	if ( user_can( $user_id, 'manage_options' ) ) {
		return true;
	}
	$level = (int) get_option( 'yh_host_level_id', 0 );
	if ( $level && function_exists( 'pmpro_hasMembershipLevel' ) && pmpro_hasMembershipLevel( $level, $user_id ) ) {
		return true;
	}
	return (bool) get_user_meta( $user_id, '_yh_host', true );
}

add_filter( 'bp_user_can_create_groups', function ( $can ) {
	return yh_user_is_host() ? true : $can;
}, 20 );

/* Send people who try to create a group without a plan to the hosting offer. */
add_action( 'bp_screens', function () {
	if ( function_exists( 'bp_is_group_create' ) && bp_is_group_create() && is_user_logged_in() && ! yh_user_is_host() && bp_restrict_group_creation() ) {
		wp_safe_redirect( yh_page_url( 'the-hood' ) . '#host' );
		exit;
	}
}, 1 );

/* Rooms open on the conversation (Feed), not the member list. */
add_filter( 'bp_groups_default_extension', function () {
	return 'activity';
}, 99 );

/* Room intro above the feed: what this room is for, the next gathering, how to take part. Real data only. */
function yh_room_intro() {
	static $done = false;
	if ( $done || ! function_exists( 'bp_is_group' ) || ! bp_is_group() ) {
		return;
	}
	$done  = true;
	$group = groups_get_current_group();
	if ( ! $group ) {
		return;
	}
	$space = null;
	foreach ( yh_official_spaces() as $sp ) {
		if ( $sp['slug'] === $group->slug ) {
			$space = $sp;
		}
	}
	$purpose = $space ? $space['dek'] : wp_trim_words( wp_strip_all_tags( $group->description ), 30, '…' );
	$next    = null;
	foreach ( yh_upcoming_events( 12 ) as $e ) {
		if ( (int) get_post_meta( $e->ID, '_yh_group', true ) === (int) $group->id ) {
			$next = $e;
			break;
		}
	}
	$member = is_user_logged_in() && groups_is_user_member( get_current_user_id(), $group->id );
	echo '<section class="yh-room-intro">';
	echo '<div class="yh-room-intro-main"><span class="yh-room-intro-k">This room</span><p class="yh-room-intro-p">' . esc_html( $purpose ) . '</p></div>';
	if ( $next ) {
		$s = yh_event_start( $next->ID );
		echo '<a class="yh-room-intro-next" href="' . esc_url( get_permalink( $next ) ) . '"><span class="yh-room-intro-k">Next here</span><span class="yh-room-intro-t">' . esc_html( get_the_title( $next ) ) . '</span><span class="yh-room-intro-d">' . esc_html( $s ? $s->format( 'D, M j · g:i a' ) . ' ET' : '' ) . '</span></a>';
	}
	if ( ! $member ) {
		echo '<p class="yh-room-intro-join">Join the room to post and reply. Reading is open to everyone.</p>';
	}
	echo '</section>';
}
add_action( 'bp_before_group_activity_post_form', 'yh_room_intro', 5 );
add_action( 'bp_before_group_activity_content', 'yh_room_intro', 5 );

/* Phones: the mobile menu gets My Profile and Log out (the desktop profile dropdown is hidden on small screens). yh_mobile_logout */
add_filter( 'wp_nav_menu_items', function ( $items, $args ) {
	if ( ! is_user_logged_in() || empty( $args->menu_class ) || false === strpos( (string) $args->menu_class, 'mobile-menu' ) ) {
		return $items;
	}
	$profile = function_exists( 'bp_loggedin_user_domain' ) ? bp_loggedin_user_domain() : admin_url( 'profile.php' );
	$items  .= '<li class="menu-item yh-m-profile"><a href="' . esc_url( $profile ) . '"><span>My Profile</span></a></li>';
	$items  .= '<li class="menu-item yh-m-logout"><a href="' . esc_url( wp_logout_url( home_url( '/' ) ) ) . '"><span>Log out</span></a></li>';
	return $items;
}, 20, 2 );

/* Admin-only preview of the Yardhood Base theme (our own parent theme, replacing the paid BuddyBoss Theme).
 * Visit any page with ?yh_base=1 to preview, ?yh_base=0 to stop. Visitors never see it. yh_base_preview */
add_action( 'setup_theme', function () {
	if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) || ! is_dir( WP_CONTENT_DIR . '/themes/yardhood-base' ) ) {
		return;
	}
	$on = isset( $_COOKIE['yh_base'] ) && '1' === $_COOKIE['yh_base'];
	if ( isset( $_GET['yh_base'] ) ) {
		$on = '1' === $_GET['yh_base'];
		setcookie( 'yh_base', $on ? '1' : '0', time() + DAY_IN_SECONDS, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true );
	}
	if ( $on ) {
		add_filter( 'template', function () { return 'yardhood-base'; }, 99 );
		/* While previewing, show the admin what broke. */
		if ( isset( $_GET['yh_err'] ) ) {
			@ini_set( 'display_errors', '1' );
			add_filter( 'wp_fatal_error_handler_enabled', '__return_false' );
		}
	}
}, 1 );
