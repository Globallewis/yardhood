<?php
/**
 * Site header. Replaces the BuddyBoss Theme header. Class names match the old
 * markup so assets/yardhood.css keeps working.
 */
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="screen-reader-text yh-skip" href="#content">Skip to content</a>
<div id="page" class="site">
<header id="masthead" class="site-header site-header--bb">
	<div class="container yh-head">
		<div class="site-branding">
			<p class="site-title"><a href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">Yardhood</a></p>
		</div>
		<nav id="primary-navbar" class="yh-primary-nav" aria-label="Main">
			<?php
			wp_nav_menu( array(
				'theme_location' => 'header-menu',
				'menu_id'        => 'primary-menu',
				'menu_class'     => 'primary-menu',
				'container'      => false,
				'depth'          => 2,
				'fallback_cb'    => false,
			) );
			?>
		</nav>
		<div class="header-aside">
			<a class="yh-head-icon" href="<?php echo esc_url( home_url( '/?s=' ) ); ?>" aria-label="Search"><?php echo yh_icon( 'search' ); ?></a>
			<?php if ( is_user_logged_in() ) : ?>
				<?php if ( function_exists( 'bp_get_messages_slug' ) && function_exists( 'bp_loggedin_user_domain' ) ) : ?>
					<a class="yh-head-icon" href="<?php echo esc_url( trailingslashit( bp_loggedin_user_domain() ) . bp_get_messages_slug() ); ?>" aria-label="Messages"><?php echo yh_icon( 'mail' ); ?><?php echo yh_head_count( 'messages' ); ?></a>
				<?php endif; ?>
				<?php if ( function_exists( 'bp_get_notifications_slug' ) && function_exists( 'bp_loggedin_user_domain' ) ) : ?>
					<a class="yh-head-icon" href="<?php echo esc_url( trailingslashit( bp_loggedin_user_domain() ) . bp_get_notifications_slug() ); ?>" aria-label="Notifications"><?php echo yh_icon( 'bell' ); ?><?php echo yh_head_count( 'notifications' ); ?></a>
				<?php endif; ?>
				<div class="user-wrap yh-user">
					<button class="yh-user-btn" type="button" aria-expanded="false" aria-controls="yh-user-menu">
						<?php echo get_avatar( get_current_user_id(), 32, '', '', array( 'class' => 'yh-user-av' ) ); ?>
						<span class="yh-user-name"><?php echo esc_html( wp_get_current_user()->display_name ); ?></span>
					</button>
					<div id="yh-user-menu" class="sub-menu yh-user-menu" hidden>
						<ul class="sub-menu-inner">
							<?php foreach ( yh_user_menu_links() as $label => $url ) : ?>
								<li><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a></li>
							<?php endforeach; ?>
							<li class="logout-link"><a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">Log Out</a></li>
						</ul>
					</div>
				</div>
			<?php else : ?>
				<div class="bb-header-buttons">
					<a class="button small outline signin" href="<?php echo esc_url( wp_login_url() ); ?>">Sign in</a>
					<?php if ( get_option( 'users_can_register' ) || function_exists( 'bp_get_signup_page' ) ) : ?>
						<a class="button small signup" href="<?php echo esc_url( function_exists( 'bp_get_signup_page' ) ? bp_get_signup_page() : wp_registration_url() ); ?>">Join free</a>
					<?php endif; ?>
				</div>
			<?php endif; ?>
			<button class="yh-burger" type="button" aria-expanded="false" aria-controls="yh-mobile" aria-label="Menu"><span></span><span></span><span></span></button>
		</div>
	</div>
	<nav id="yh-mobile" class="yh-mobile-panel" aria-label="Mobile" hidden>
		<?php
		wp_nav_menu( array(
			'theme_location' => is_user_logged_in() ? 'mobile-menu-logged-in' : 'mobile-menu-logged-out',
			'menu_id'        => 'menu-yardhood-main',
			'menu_class'     => 'bb-primary-menu mobile-menu buddypanel-menu',
			'container'      => false,
			'depth'          => 1,
			'fallback_cb'    => false,
		) );
		?>
		<?php if ( ! is_user_logged_in() ) : ?>
			<div class="yh-mobile-auth">
				<a class="button outline signin" href="<?php echo esc_url( wp_login_url() ); ?>">Sign in</a>
				<a class="button signup" href="<?php echo esc_url( function_exists( 'bp_get_signup_page' ) ? bp_get_signup_page() : wp_registration_url() ); ?>">Join free</a>
			</div>
		<?php endif; ?>
	</nav>
</header>
<div id="content" class="site-content">
	<div class="container">
		<div class="bb-grid site-content-grid">
