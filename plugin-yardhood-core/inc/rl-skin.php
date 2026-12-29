<?php
/**
 * Yardhood look for the community pages (ReadyLaunch layouts from the free
 * BuddyBoss Platform), following the approved Gemini + ChatGPT mockups:
 * plum header with the magazine menu, cream side menu with My Rooms and
 * Host a Room, photo banner rooms with the title on the photo, and a
 * Next Gathering card. Only runs on the Yardhood Base theme.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function yh_rl_on() {
	return did_action( 'setup_theme' ) && 'yardhood-base' === get_template();
}

/* Preview only: ReadyLaunch's helper functions load before the theme is known, so load them once the preview is on. */
add_action( 'setup_theme', function () {
	if ( yh_rl_on() && ! function_exists( 'bb_rl_get_user_social_networks_field_id' ) && defined( 'BP_PLUGIN_DIR' ) && file_exists( BP_PLUGIN_DIR . 'bp-core/bb-core-readylaunch.php' ) ) {
		require_once BP_PLUGIN_DIR . 'bp-core/bb-core-readylaunch.php';
	}
}, 20 );

/* Use the magazine menu (Yardhood Main) in the community header. */
add_filter( 'pre_option_bb_rl_header_menu', function ( $pre ) {
	return yh_rl_on() ? 'yardhood-main' : $pre;
} );

/* Brand colors in ReadyLaunch's own settings (used by its blocks and emails). */
add_filter( 'pre_option_bb_rl_color_light', function ( $pre ) {
	return yh_rl_on() ? '#3B1E35' : $pre;
} );

/* Room photos instead of gray placeholders wherever ReadyLaunch shows a group avatar. */
add_filter( 'bp_core_fetch_avatar_url', function ( $url, $params ) {
	if ( ! yh_rl_on() || empty( $params['object'] ) || 'group' !== $params['object'] || empty( $params['item_id'] ) || ! function_exists( 'yh_space_image_for_group' ) ) {
		return $url;
	}
	if ( function_exists( 'yh_group_has_own_avatar' ) && yh_group_has_own_avatar( (int) $params['item_id'] ) ) {
		return $url;
	}
	$img = yh_space_image_for_group( (int) $params['item_id'] );
	return $img ? $img : $url;
}, 30, 2 );
add_filter( 'bp_core_fetch_avatar', function ( $html, $params ) {
	if ( ! yh_rl_on() || empty( $params['object'] ) || 'group' !== $params['object'] || empty( $params['item_id'] ) || ! function_exists( 'yh_space_image_for_group' ) ) {
		return $html;
	}
	if ( function_exists( 'yh_group_has_own_avatar' ) && yh_group_has_own_avatar( (int) $params['item_id'] ) ) {
		return $html;
	}
	$img = yh_space_image_for_group( (int) $params['item_id'] );
	return $img ? preg_replace( '/src=["\'][^"\']+["\']/', 'src="' . esc_url( $img ) . '" style="object-fit:cover"', $html, 1 ) : $html;
}, 30, 2 );

/** Room facts for the banner: kicker, name, purpose line. */
function yh_rl_room_facts() {
	if ( ! function_exists( 'bp_is_group' ) || ! bp_is_group() ) {
		return null;
	}
	$g = groups_get_current_group();
	if ( ! $g ) {
		return null;
	}
	$space = null;
	if ( function_exists( 'yh_official_spaces' ) ) {
		foreach ( yh_official_spaces() as $sp ) {
			if ( $sp['slug'] === $g->slug ) {
				$space = $sp;
			}
		}
	}
	return array(
		'kicker'  => $space ? 'The Yard · Official room' : 'The Hood · Member room',
		'name'    => $g->name,
		'purpose' => $space ? $space['dek'] : wp_trim_words( wp_strip_all_tags( $g->description ), 24, '…' ),
		'schedule' => yh_rl_room_schedule( (int) $g->id ),
	);
}

/** Up to three real upcoming events tied to a room: title, date line, link. */
function yh_rl_room_schedule( $group_id ) {
	$out = array();
	if ( ! function_exists( 'yh_upcoming_events' ) ) {
		return $out;
	}
	foreach ( yh_upcoming_events( 20 ) as $e ) {
		if ( (int) get_post_meta( $e->ID, '_yh_group', true ) !== $group_id ) {
			continue;
		}
		$start = function_exists( 'yh_event_start' ) ? yh_event_start( $e->ID ) : null;
		$out[] = array( get_the_title( $e ), $start ? $start->format( 'D, M j · g:i a' ) : '', get_permalink( $e ) );
		if ( count( $out ) >= 3 ) {
			break;
		}
	}
	return $out;
}

/* Footer: room banner overlay, Host a Room button, small page touches. */
add_action( 'wp_footer', function () {
	if ( ! yh_rl_on() ) {
		return;
	}
	$room = yh_rl_room_facts();
	$page = array( 'feed' => function_exists( 'bp_is_activity_directory' ) && bp_is_activity_directory() );
	if ( function_exists( 'bp_is_user' ) && bp_is_user() ) {
		$uid   = bp_displayed_user_id();
		$cover = function_exists( 'bp_attachments_get_attachment' ) ? bp_attachments_get_attachment( 'url', array( 'object_dir' => 'members', 'item_id' => $uid ) ) : '';
		if ( $cover && false !== strpos( $cover, '/buddyboss-platform' ) ) {
			$cover = ''; // BuddyBoss placeholder, not a real cover photo.
		}
		$page['profile'] = array( 'cover' => $cover ? $cover : ( function_exists( 'yh_img' ) ? yh_img( 'house' ) : '' ) );
	}
	$top3 = function_exists( 'bp_loggedin_user_domain' ) ? trailingslashit( bp_loggedin_user_domain() ) . 'profile/edit/' : home_url( '/your-yard/' );
	$page['prompts'] = array(
		array( 'Show us your plate', home_url( '/groups/sunday-dinner/' ) ),
		array( 'Drop a track', home_url( '/groups/the-cookout/' ) ),
		array( 'Your top three', $top3 ),
	);
	$prompts_of_day = array(
		array( 'What’s one song that reminds you of childhood Sundays?', 'Drop a track', home_url( '/groups/the-cookout/' ) ),
		array( 'What dish only shows up when the whole family does?', 'Show us your plate', home_url( '/groups/sunday-dinner/' ) ),
		array( 'Which movie do you quote more than you should?', 'Bring it to Movie Nights', home_url( '/groups/movie-nights/' ) ),
		array( 'Who taught you something you still use every week?', 'Tell us on the Porch', home_url( '/groups/skyes-porch/' ) ),
		array( 'What are you making right now, even if it’s rough?', 'Share in Artist Corner', home_url( '/groups/artist-corner/' ) ),
	);
	$page['side'] = array(
		'prompt' => $prompts_of_day[ (int) gmdate( 'z' ) % count( $prompts_of_day ) ],
		'topics' => array(
			array( 'Family', home_url( '/groups/sunday-dinner/' ) ),
			array( 'Food & Cookouts', home_url( '/groups/the-cookout/' ) ),
			array( 'Movies', home_url( '/groups/movie-nights/' ) ),
			array( 'Art & Story', home_url( '/groups/artist-corner/' ) ),
			array( 'People', home_url( '/groups/people-worth-knowing/' ) ),
		),
	);
	$host = ( function_exists( 'yh_user_is_host' ) && yh_user_is_host() && function_exists( 'bp_get_groups_directory_permalink' ) )
		? trailingslashit( bp_get_groups_directory_permalink() ) . 'create/'
		: home_url( '/the-hood/#host' );
	?>
<script id="yh-rl-js">
(function(){
	var room = <?php echo wp_json_encode( $room ); ?>;
	var page = <?php echo wp_json_encode( $page ); ?>;
	function el(tag, cls, text){ var e = document.createElement(tag); if (cls) { e.className = cls; } if (text) { e.textContent = text; } return e; }
	/* News Feed, following the Gemini mockup: plain page title, one composer card with prompt chips, a right column. */
	var page_ = document.querySelector('.bb-rl-activity-page');
	var form = document.querySelector('#bb-rl-activity-form');
	if (page.feed && page_ && !document.querySelector('.yh-rl-pagehead')) {
		var ph = el('header', 'yh-rl-pagehead');
		ph.appendChild(el('h1', 'yh-rl-h1', 'News Feed'));
		ph.appendChild(el('p', 'yh-rl-dek', 'What\u2019s happening around the neighborhood.'));
		page_.insertBefore(ph, page_.firstChild);
		document.body.classList.add('yh-rl-feed');
	}
	if (form && page.prompts && !form.querySelector('.yh-rl-chips')) {
		form.insertBefore(el('span', 'yh-rl-kick yh-rl-form-kick', 'Bring something to the table'), form.firstChild);
		var box = el('div', 'yh-rl-chips');
		page.prompts.forEach(function(p){ var a = el('a', 'yh-rl-chip', p[0]); a.href = p[1]; box.appendChild(a); });
		var think = el('a', 'yh-rl-chip', 'Share a thought'); think.href = '#';
		think.addEventListener('click', function(e){ e.preventDefault(); var t = form.querySelector('#whats-new, [contenteditable], textarea, input[type=text], .bb-rl-activity-form-placeholder, #bb-rl-whats-new-form-placeholder'); if (t) { t.click(); if (t.focus) { t.focus(); } } });
		box.appendChild(think);
		form.appendChild(box);
	}
	if (page.feed && page_ && page.side && !document.querySelector('.yh-rl-aside')) {
		var aside = el('aside', 'yh-rl-aside');
		var w1 = el('section', 'yh-rl-widget');
		w1.appendChild(el('span', 'yh-rl-kick', 'Bring something to the table'));
		w1.appendChild(el('strong', 'yh-rl-widget-t', 'Prompt of the day'));
		w1.appendChild(el('p', 'yh-rl-widget-p', page.side.prompt[0]));
		var pa = el('a', 'yh-rl-chip', page.side.prompt[1]); pa.href = page.side.prompt[2]; w1.appendChild(pa);
		aside.appendChild(w1);
		var w2 = el('section', 'yh-rl-widget');
		w2.appendChild(el('span', 'yh-rl-kick', 'Recommended topics'));
		var tg = el('div', 'yh-rl-tags');
		page.side.topics.forEach(function(t){ var a = el('a', 'yh-rl-tag', t[0]); a.href = t[1]; tg.appendChild(a); });
		w2.appendChild(tg);
		aside.appendChild(w2);
		page_.appendChild(aside);
	}
	/* Profile: photo banner with the avatar overlapping it, and a kicker over the name. */
	var pc = document.querySelector('#bb-rl-profile-container');
	if (page.profile && pc && !document.querySelector('.yh-rl-pcover')) {
		var c = el('div', 'yh-rl-pcover');
		if (page.profile.cover) { c.style.backgroundImage = 'url(' + JSON.stringify(page.profile.cover) + ')'; }
		pc.parentNode.insertBefore(c, pc);
		var nm = pc.querySelector('.user-nicename');
		if (nm && !pc.querySelector('.yh-rl-pkick')) { nm.parentNode.insertBefore(el('span', 'yh-rl-kick yh-rl-pkick', 'Member'), nm.nextSibling); }
		document.body.classList.add('yh-rl-profile');
	}
	/* Room page, following the Gemini mockup: Next Gathering above the tabs, right column with prompt and real schedule. */
	var intro = document.querySelector('.yh-room-intro');
	var sh = document.querySelector('.bb-rl-group-details .bb-rl-secondary-header');
	if (room && intro && sh && sh.parentNode && !intro.classList.contains('yh-moved')) { intro.classList.add('yh-moved'); sh.parentNode.insertBefore(intro, sh); }
	var sec = document.querySelector('.bb-rl-group-details .bb-rl-secondary-container');
	if (room && sec && !sec.querySelector('.yh-rl-aside')) {
		var ra = el('aside', 'yh-rl-aside');
		var r1 = el('section', 'yh-rl-widget');
		r1.appendChild(el('span', 'yh-rl-kick', 'Bring something to the table'));
		r1.appendChild(el('p', 'yh-rl-widget-p', 'Show us your plate, drop a track, or start the conversation for ' + room.name + '.'));
		ra.appendChild(r1);
		var r2 = el('section', 'yh-rl-widget');
		r2.appendChild(el('span', 'yh-rl-kick', 'Upcoming schedule'));
		if (room.schedule && room.schedule.length) {
			var ul = el('ul', 'yh-rl-sched');
			room.schedule.forEach(function(s){ var li = el('li'); var a = el('a', '', s[0]); a.href = s[2]; li.appendChild(a); li.appendChild(el('span', '', s[1])); ul.appendChild(li); });
			r2.appendChild(ul);
		} else {
			r2.appendChild(el('p', 'yh-rl-widget-p', 'Nothing on the calendar yet.'));
		}
		ra.appendChild(r2);
		sec.insertBefore(ra, sec.firstChild);
	}
	/* Room banner: kicker, title and purpose on the photo. */
	var cover = document.querySelector('.bb-rl-group-cover #header-cover-image');
	if (room && cover && !cover.querySelector('.yh-rl-hero')) {
		var h = document.createElement('div');
		h.className = 'yh-rl-hero';
		h.innerHTML = '<span class="yh-rl-hero-k"></span><h1 class="yh-rl-hero-t"></h1><p class="yh-rl-hero-p"></p>';
		h.querySelector('.yh-rl-hero-k').textContent = room.kicker;
		h.querySelector('.yh-rl-hero-t').textContent = room.name;
		h.querySelector('.yh-rl-hero-p').textContent = room.purpose || '';
		cover.appendChild(h);
		document.body.classList.add('yh-rl-room');
	}
	var nk = document.querySelector('.yh-room-intro-next .yh-room-intro-k');
	if (nk) { nk.textContent = 'Next gathering'; }
	/* Show the whole magazine menu on wide screens instead of folding it under More. */
	function yhUnfold(){
		if (window.innerWidth < 1200) { return; }
		var m = document.querySelector('.bb-readylaunch-menu');
		var more = m && m.querySelector(':scope > li.bb-rl-hideshow');
		if (!more) { return; }
		var sub = more.querySelector('ul');
		if (sub) { while (sub.firstElementChild) { m.insertBefore(sub.firstElementChild, more); } }
		more.remove();
	}
	window.addEventListener('load', function(){ setTimeout(yhUnfold, 50); setTimeout(yhUnfold, 600); });
	/* Side menu: section label and Host a Room. */
	var panel = document.querySelector('#secondary.bb-rl-left-panel');
	if (panel && !panel.querySelector('.yh-rl-host')) {
		var menu = panel.querySelector('.bb-rl-left-panel-menu');
		if (menu && !menu.querySelector('.yh-rl-label')) {
			var l = document.createElement('span'); l.className = 'yh-rl-label'; l.textContent = 'Your community';
			menu.insertBefore(l, menu.firstChild);
		}
		var rooms = panel.querySelector('.bb-rl-list h2');
		if (rooms) { rooms.textContent = 'My rooms'; }
		var a = document.createElement('a');
		a.className = 'yh-rl-host'; a.href = <?php echo wp_json_encode( esc_url_raw( $host ) ); ?>; a.textContent = 'Host a Room';
		panel.appendChild(a);
	}
})();
</script>
	<?php
}, 99 );

/* The look. */
add_action( 'wp_head', function () {
	if ( ! yh_rl_on() ) {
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
font-family:'DM Sans',system-ui,sans-serif;color:#4A2C1D;background:#F6EFE4;}
body.bb-readylaunch-template a{color:#8E4B2F;}
body.bb-readylaunch-template h1,body.bb-readylaunch-template h2,body.bb-readylaunch-template h3,body.bb-readylaunch-template .bb-rl-group-title,body.bb-readylaunch-template .bb-rl-entry-title{font-family:'Playfair Display',Georgia,serif;color:#3B1E35;}

/* Header: plum, gold wordmark, magazine menu, thin gold line */
body.bb-readylaunch-template .bb-rl-header{background:#3B1E35;border-bottom:3px solid #C79A3A;box-shadow:none;}
body.bb-readylaunch-template .bb-rl-header .site-title a,body.bb-readylaunch-template .bb-rl-header .bb-rl-site-branding a{font-family:'Playfair Display',Georgia,serif!important;font-weight:700;font-size:26px;letter-spacing:.06em;text-transform:uppercase;color:#E3C57A!important;text-decoration:none;}
body.bb-readylaunch-template .bb-rl-header .site-title img{display:none;}
body.bb-readylaunch-template .bb-readylaunch-menu{display:flex;gap:2px;align-items:center;margin:0 16px 0 28px;justify-content:center;}
body.bb-readylaunch-template .bb-readylaunch-menu>li{flex:none!important;}
@media (min-width:1200px){body.bb-readylaunch-template .bb-readylaunch-menu{flex:0 0 auto!important;width:650px!important;max-width:none!important;margin:0 auto!important;}}
body.bb-readylaunch-template .bb-rl-header .header-aside{flex:none;}
body.bb-readylaunch-template .bb-rl-header .group-search,body.bb-readylaunch-template .bb-rl-header .bb-rl-network-search-bar{width:150px!important;max-width:150px!important;min-width:0!important;margin-right:14px!important;}
body.bb-readylaunch-template .bb-readylaunch-menu>li>a{color:#F6EFE4!important;font-family:'DM Sans',sans-serif;font-weight:600;font-size:13px;letter-spacing:.06em;text-transform:uppercase;padding:22px 9px 19px;border-bottom:3px solid transparent;text-decoration:none;}
body.bb-readylaunch-template .bb-readylaunch-menu>li>a:hover{color:#E3C57A!important;}
body.bb-readylaunch-template .bb-readylaunch-menu>li.current-menu-item>a{color:#E3C57A!important;border-bottom-color:#C79A3A;}
body.bb-readylaunch-template .bb-rl-header .header-aside a,body.bb-readylaunch-template .bb-rl-header .header-aside i,body.bb-readylaunch-template .bb-rl-header .bb-rl-left-panel-mobile i{color:#F6EFE4!important;}
body.bb-readylaunch-template .bb-rl-header input[type=search]{background:#4A2840;border-color:#5A3A52;color:#F6EFE4;}
body.bb-readylaunch-template .bb-rl-header input[type=search]::placeholder{color:#E0D2BE;}
body.bb-readylaunch-template .bb-rl-header .count{background:#C79A3A!important;color:#3B1E35!important;}

/* Side menu: cream panel, gold labels, gold active bar, Host a Room */
body.bb-readylaunch-template #secondary.bb-rl-left-panel{background:#FFFBF4;border-right:1px solid #E0D2BE;}
body.bb-readylaunch-template .yh-rl-label,body.bb-readylaunch-template .bb-rl-left-panel .bb-rl-list h2{display:block;font-family:'DM Sans',sans-serif!important;font-size:11px!important;font-weight:700!important;letter-spacing:.16em;text-transform:uppercase;color:#C79A3A!important;margin:6px 12px 10px;}
body.bb-readylaunch-template .bb-rl-left-panel-menu-link{color:#4A2C1D!important;font-weight:500;border-radius:8px;border-left:3px solid transparent;}
body.bb-readylaunch-template .bb-rl-left-panel-menu-list li.selected .bb-rl-left-panel-menu-link,body.bb-readylaunch-template .bb-rl-left-panel-menu-list li.current .bb-rl-left-panel-menu-link,body.bb-readylaunch-template .bb-rl-left-panel-menu-link:hover{background:#F1E4CF;border-left-color:#C79A3A;color:#3B1E35!important;}
body.bb-readylaunch-template .bb-rl-left-panel .item-avatar img{border-radius:8px!important;object-fit:cover;}
body.bb-readylaunch-template .bb-rl-left-panel .item-title a{color:#4A2C1D!important;}
body.bb-readylaunch-template .yh-rl-host{display:block;margin:18px 12px;padding:11px 14px;border-radius:8px;background:#C79A3A;color:#3B1E35!important;font-weight:700;text-align:center;text-decoration:none!important;}
body.bb-readylaunch-template .yh-rl-host:hover{background:#E3C57A;}

/* Cards and tabs */
body.bb-readylaunch-template .activity-list>li,body.bb-readylaunch-template .bb-rl-activity-post-form,body.bb-readylaunch-template #whats-new-form,body.bb-readylaunch-template .bb-rl-widget,body.bb-readylaunch-template .bb-rl-secondary-container .widget{background:#FFFBF4;border:1px solid #E0D2BE;border-radius:12px;}
body.bb-readylaunch-template #object-nav li a,body.bb-readylaunch-template .bp-navs li a{color:#5E4A3F!important;font-weight:500;}
body.bb-readylaunch-template #object-nav li.selected a,body.bb-readylaunch-template #object-nav li.current a{color:#3B1E35!important;font-weight:700;box-shadow:inset 0 -2px 0 #C79A3A;background:transparent!important;}
body.bb-readylaunch-template .bb-rl-button--brandFill,body.bb-readylaunch-template .button.bb-rl-button--brandFill{background:#3B1E35!important;color:#F6EFE4!important;}

/* Room banner: title on the photo */
body.yh-rl-room .bb-rl-group-cover #header-cover-image{position:relative;min-height:320px;border-radius:14px;overflow:hidden;}
body.yh-rl-room .bb-rl-group-cover #header-cover-image .header-cover-img{height:320px;object-fit:cover;width:100%;}
body.yh-rl-room .bb-rl-group-cover #header-cover-image::after{content:"";position:absolute;inset:0;background:linear-gradient(180deg,rgba(27,22,34,0) 30%,rgba(27,22,34,.78) 100%);pointer-events:none;}
body.yh-rl-room .yh-rl-hero{position:absolute;left:32px;right:32px;bottom:26px;z-index:2;color:#F6EFE4;}
body.yh-rl-room .yh-rl-hero-k{display:block;font-size:12px;font-weight:700;letter-spacing:.16em;text-transform:uppercase;color:#E3C57A;margin-bottom:6px;}
body.yh-rl-room .yh-rl-hero-t{font-family:'Playfair Display',Georgia,serif!important;font-weight:700;font-size:clamp(34px,4.4vw,56px);line-height:1;text-transform:uppercase;letter-spacing:.01em;color:#FFFBF4!important;margin:0 0 10px;}
body.yh-rl-room .yh-rl-hero-p{font-size:16px;margin:0;color:#F6EFE4;max-width:720px;}
body.yh-rl-room .bb-rl-group-cover .bb-rl-group-cover-ctrl{z-index:3;}
body.yh-rl-room .bb-rl-group-title{display:none;}

/* Next Gathering card (room intro) */
body.bb-readylaunch-template .yh-room-intro{display:flex;flex-wrap:wrap;gap:16px;margin:0 0 18px;}
body.bb-readylaunch-template .yh-room-intro-main{display:none;}
body.bb-readylaunch-template .yh-room-intro-next{flex:1 1 100%;display:grid;grid-template-columns:1fr auto;grid-template-areas:"k btn" "t btn" "d btn";align-items:center;background:#FFFBF4;border:1px solid #E0D2BE;border-radius:12px;padding:18px 22px;text-decoration:none!important;color:#4A2C1D!important;}
body.bb-readylaunch-template .yh-room-intro-next .yh-room-intro-k{grid-area:k;font-size:11px;font-weight:700;letter-spacing:.16em;text-transform:uppercase;color:#C79A3A;}
body.bb-readylaunch-template .yh-room-intro-t{grid-area:t;font-family:'Playfair Display',Georgia,serif;font-weight:700;font-size:22px;text-transform:uppercase;color:#3B1E35;}
body.bb-readylaunch-template .yh-room-intro-d{grid-area:d;font-size:14px;color:#5E4A3F;}
body.bb-readylaunch-template .yh-room-intro-next::after{content:"RSVP \2192";grid-area:btn;background:#3B1E35;color:#F6EFE4;font-weight:700;font-size:14px;padding:11px 18px;border-radius:8px;}
body.bb-readylaunch-template .yh-room-intro-join{flex-basis:100%;margin:0;font-size:14px;color:#5E4A3F;}

/* Shared magazine labels */
body.bb-readylaunch-template .yh-rl-kick{display:block;font-size:11px;font-weight:700;letter-spacing:.16em;text-transform:uppercase;color:#C79A3A;margin-bottom:6px;}
/* News Feed page title and prompt chips */
body.bb-readylaunch-template .yh-rl-pagehead{margin:8px 0 22px;}
body.bb-readylaunch-template .yh-rl-h1{font-family:'Playfair Display',Georgia,serif!important;font-weight:700;font-size:clamp(32px,3.4vw,46px);line-height:1.05;color:#4A2C1D!important;margin:0 0 8px;}
body.bb-readylaunch-template .yh-rl-dek{font-size:16px;color:#5E4A3F;margin:0;}
body.bb-readylaunch-template .yh-rl-chips{display:flex;flex-wrap:wrap;align-items:center;gap:8px;padding:14px 16px;margin:10px 0 14px;background:#FFFBF4;border:1px solid #E0D2BE;border-radius:12px;}
body.bb-readylaunch-template .yh-rl-chips .yh-rl-kick{flex-basis:100%;margin:0 0 2px;}
body.bb-readylaunch-template .yh-rl-chip{display:inline-block;padding:7px 12px;border:1px solid #E0D2BE;border-radius:999px;background:#F6EFE4;color:#4A2C1D!important;font-size:13px;font-weight:600;text-decoration:none!important;}
body.bb-readylaunch-template .yh-rl-chip:hover{border-color:#C79A3A;background:#F1E4CF;}
/* Activity cards */
body.bb-readylaunch-template .bb-rl-activity-list>li{background:#FFFBF4;border:1px solid #E0D2BE;border-radius:12px;}
body.bb-readylaunch-template .bb-rl-activity-form-placeholder{background:#FFFBF4;border:1px solid #E0D2BE;border-radius:12px;}
/* Profile banner */
body.yh-rl-profile .yh-rl-pcover{position:relative;height:220px;border-radius:14px 14px 0 0;background:#3B1E35 center/cover no-repeat;}
body.yh-rl-profile .yh-rl-pcover-tag{position:absolute;left:18px;top:16px;background:rgba(59,30,53,.82);color:#F6EFE4;font-size:11px;font-weight:700;letter-spacing:.16em;text-transform:uppercase;padding:6px 10px;border-radius:6px;}
body.yh-rl-profile #bb-rl-profile-container{border-radius:0 0 14px 14px;margin-top:0;border-top:0;}
body.yh-rl-profile .bb-rl-profile-avatar{margin-top:-70px;}
body.yh-rl-profile .bb-rl-profile-avatar img{border:4px solid #C79A3A;border-radius:50%;background:#FFFBF4;}
body.yh-rl-profile .user-nicename{font-family:'Playfair Display',Georgia,serif!important;font-weight:700;font-size:34px;color:#4A2C1D!important;}
/* Messages */
body.bb-readylaunch-template .bp-messages-container,body.bb-readylaunch-template .bb-rl-messages-wrap{background:#FFFBF4;}
body.bb-readylaunch-template #send_message_form button[type=submit],body.bb-readylaunch-template .bb-rl-message-send,body.bb-readylaunch-template #bp-message-content .bp-message-content-send{background:#3B1E35!important;color:#F6EFE4!important;border-radius:8px;}

/* ===== Gemini fidelity pass: lighter weights, smaller type, tighter spacing, 8px corners ===== */
body.bb-readylaunch-template{font-size:14px;}
body.bb-readylaunch-template h1,body.bb-readylaunch-template h2,body.bb-readylaunch-template h3{font-weight:600;}
/* header */
body.bb-readylaunch-template .bb-rl-header{border-bottom:0;min-height:64px;}
body.bb-readylaunch-template .bb-rl-header .site-title a,body.bb-readylaunch-template .bb-rl-header .bb-rl-site-branding a{font-weight:600!important;font-size:22px!important;letter-spacing:.08em!important;}
body.bb-readylaunch-template .bb-readylaunch-menu>li>a{font-weight:500!important;font-size:12.5px!important;letter-spacing:.04em!important;padding:21px 11px 19px!important;border-bottom-width:2px!important;}
body.bb-readylaunch-template .bb-rl-header{padding-top:0!important;padding-bottom:0!important;}
body.bb-readylaunch-template .bb-rl-header .bp-dir-search-form{background:rgba(246,239,228,.10)!important;border:0!important;border-radius:6px!important;}
body.bb-readylaunch-template .bb-rl-header input[type=search]{height:34px;border-radius:6px;border:0;background:transparent!important;color:#F6EFE4!important;font-size:13px;}
body.bb-readylaunch-template .bb-rl-header .bp-dir-search-form button,body.bb-readylaunch-template .bb-rl-header .bp-dir-search-form i{color:#E0D2BE!important;}
body.bb-readylaunch-template #bb-rl-activity-form form.bb-rl-activity-form{border:0!important;background:transparent!important;padding:0!important;box-shadow:none!important;min-height:0!important;}
body.bb-readylaunch-template #bb-rl-activity-form img.avatar{width:32px!important;height:32px!important;}
/* left menu */
body.bb-readylaunch-template .yh-rl-label,body.bb-readylaunch-template .bb-rl-left-panel .bb-rl-list h2{font-size:10.5px!important;font-weight:600!important;letter-spacing:.1em!important;color:#A57E2F!important;margin:14px 12px 6px!important;}
body.bb-readylaunch-template .bb-rl-left-panel-menu-link,body.bb-readylaunch-template .bb-rl-left-panel .item-title a{font-size:13.5px!important;font-weight:400!important;}
body.bb-readylaunch-template .bb-rl-left-panel-menu-link{padding:7px 12px!important;border-radius:6px!important;}
body.bb-readylaunch-template .bb-rl-left-panel-menu-list li.selected .bb-rl-left-panel-menu-link,body.bb-readylaunch-template .bb-rl-left-panel-menu-list li.current .bb-rl-left-panel-menu-link{font-weight:500!important;}
body.bb-readylaunch-template .bb-rl-left-panel .item-avatar img{width:22px!important;height:22px!important;border-radius:5px!important;}
body.bb-readylaunch-template .bb-rl-left-panel .bb-rl-list li{padding-top:3px!important;padding-bottom:3px!important;}
body.bb-readylaunch-template .yh-rl-host{margin:16px 12px;padding:8px 12px;border-radius:6px;font-size:13px;font-weight:600;}
/* cards everywhere */
body.bb-readylaunch-template .activity-list>li,body.bb-readylaunch-template .bb-rl-activity-list>li,body.bb-readylaunch-template #bb-rl-activity-form,body.bb-readylaunch-template .bb-rl-widget,body.bb-readylaunch-template .yh-rl-widget,body.bb-readylaunch-template .bb-rl-secondary-container .widget{border-radius:8px!important;box-shadow:none!important;}
body.bb-readylaunch-template .bb-rl-activity-list>li{padding:14px 18px!important;font-size:13.5px;margin-bottom:16px;}
body.bb-readylaunch-template .bb-rl-activity-header a{font-size:14px!important;font-weight:600!important;color:#4A2C1D!important;}
body.bb-readylaunch-template .bb-rl-activity-header p,body.bb-readylaunch-template .bb-rl-activity-header .time-since{font-size:12px!important;font-weight:400!important;color:#5E4A3F!important;}
body.bb-readylaunch-template .bb-rl-activity-header p a{font-size:12px!important;}
body.bb-readylaunch-template .bb-rl-activity-footer-actions{font-size:12px;}
body.bb-readylaunch-template .bb-rl-activity-footer-actions .generic-button a{font-size:12px!important;font-weight:500!important;padding:3px 9px!important;border:1px solid #E0D2BE;border-radius:6px;background:#F6EFE4;color:#4A2C1D!important;}
body.bb-readylaunch-template .bb-rl-activity-footer-actions .generic-button a:hover{border-color:#C79A3A;color:#8E4B2F!important;}
body.bb-readylaunch-template .bb-rl-activity-footer-actions span,body.bb-readylaunch-template .comments-count{font-size:12px!important;}
body.bb-readylaunch-template .bb-rl-activity-filters select,body.bb-readylaunch-template .bb-rl-filter button,body.bb-readylaunch-template .bb-rl-activity-filters .bb-rl-filter{font-size:12.5px!important;border-radius:6px!important;}
/* News Feed page */
body.yh-rl-feed .bb-rl-activity-page{display:grid;grid-template-columns:minmax(0,1fr) 290px;column-gap:24px;align-items:start;max-width:1060px!important;width:auto!important;margin:0!important;padding-top:4px;}
body.yh-rl-feed .bb-rl-activity-page>*{grid-column:1;}
body.yh-rl-feed .bb-rl-activity-page>.yh-rl-aside{grid-column:2;grid-row:2 / span 40;position:sticky;top:90px;}
body.bb-readylaunch-template .yh-rl-pagehead{margin:0 0 18px;}
body.bb-readylaunch-template .yh-rl-h1{font-size:28px!important;font-weight:700!important;text-transform:uppercase;letter-spacing:.01em;line-height:1.1;color:#4A2C1D!important;margin:0 0 4px;}
body.bb-readylaunch-template .yh-rl-dek{font-size:13.5px;}
body.bb-readylaunch-template .yh-rl-kick{font-size:10.5px;font-weight:600;letter-spacing:.1em;color:#A57E2F;margin-bottom:6px;}
body.bb-readylaunch-template #bb-rl-activity-form{background:#FFFBF4;border:1px solid #E0D2BE;padding:12px 14px 0;margin-bottom:16px;}
body.bb-readylaunch-template #bb-rl-activity-form .yh-rl-form-kick{margin:0 0 8px;}
body.bb-readylaunch-template #bb-rl-activity-form #bb-rl-whats-new-form-placeholder,body.bb-readylaunch-template #bb-rl-activity-form .bb-rl-activity-form-placeholder{border:0!important;background:transparent!important;padding:0!important;box-shadow:none!important;}
body.bb-readylaunch-template .yh-rl-chips{display:flex;flex-wrap:wrap;gap:6px;margin:10px -14px 0;padding:10px 14px;border:0;border-top:1px solid #E0D2BE;border-radius:0;background:transparent;}
body.bb-readylaunch-template .yh-rl-chip{padding:4px 9px;border:1px solid #E0D2BE;border-radius:4px;background:#FFFBF4;font-size:11.5px;font-weight:500;color:#4A2C1D!important;}
body.bb-readylaunch-template .yh-rl-chip:hover{border-color:#C79A3A;background:#F6EFE4;}
body.bb-readylaunch-template .yh-rl-widget{display:block;background:#FFFBF4;border:1px solid #E0D2BE;padding:14px 16px;margin-bottom:16px;}
body.bb-readylaunch-template .yh-rl-widget-t{display:block;font-size:13px;font-weight:600;color:#4A2C1D;margin-bottom:2px;}
body.bb-readylaunch-template .yh-rl-widget-p{font-size:13px;line-height:1.45;color:#4A2C1D;margin:0 0 10px;}
body.bb-readylaunch-template .yh-rl-tags{display:flex;flex-wrap:wrap;gap:6px;}
body.bb-readylaunch-template .yh-rl-tag{padding:3px 8px;border:1px solid #E0D2BE;border-radius:4px;font-size:11.5px;color:#4A2C1D!important;text-decoration:none!important;}
body.bb-readylaunch-template .yh-rl-tag:hover{border-color:#C79A3A;}
/* room page */
body.yh-rl-room .bb-rl-group-cover #header-cover-image,body.yh-rl-room .bb-rl-group-cover #header-cover-image .header-cover-img{min-height:260px!important;height:260px!important;}
body.yh-rl-room .yh-rl-hero-k{font-size:11px;font-weight:600;letter-spacing:.1em;}
body.yh-rl-room .yh-rl-hero-t{font-size:clamp(28px,2.6vw,36px)!important;font-weight:700;letter-spacing:.01em;}
body.yh-rl-room .yh-rl-hero-p{font-size:14px;}
body.bb-readylaunch-template .yh-room-intro-t{font-size:15px!important;}
body.bb-readylaunch-template .yh-room-intro-next::after{font-size:12px;font-weight:600;padding:6px 12px;border-radius:5px;}
body.bb-readylaunch-template #object-nav li a,body.bb-readylaunch-template .bp-navs li a{font-size:13.5px!important;}
body.bb-readylaunch-template #object-nav li.selected a,body.bb-readylaunch-template #object-nav li.current a{font-weight:500!important;color:#4A2C1D!important;}
body.bb-readylaunch-template #object-nav li a{border-radius:0!important;padding:10px 2px!important;margin-right:20px;}
body.bb-readylaunch-template #object-nav li.selected a,body.bb-readylaunch-template #object-nav li.current a{box-shadow:inset 0 -2px 0 #C79A3A!important;}
body.bb-readylaunch-template .bb-rl-group-details .bb-rl-secondary-header{background:transparent!important;border:0!important;border-bottom:1px solid #E0D2BE!important;border-radius:0!important;padding:0!important;box-shadow:none!important;margin-bottom:16px;}
body.yh-rl-room .bb-rl-group-cover,body.yh-rl-room .bb-rl-group-cover #header-cover-image{border-radius:8px!important;overflow:hidden;}
body.bb-readylaunch-template .yh-room-intro{margin:0 0 16px!important;}
body.bb-readylaunch-template .yh-room-intro-next{border-radius:8px!important;padding:14px 18px!important;}
body.bb-readylaunch-template .bb-rl-secondary-container .yh-rl-aside{display:block;}
body.bb-readylaunch-template .yh-rl-sched{list-style:none;margin:0;padding:0;}
body.bb-readylaunch-template .yh-rl-sched li{padding:6px 0;border-top:1px solid #EFE4D3;font-size:13px;}
body.bb-readylaunch-template .yh-rl-sched li:first-child{border-top:0;}
body.bb-readylaunch-template .yh-rl-sched a{display:block;font-weight:600;color:#4A2C1D!important;text-decoration:none!important;}
body.bb-readylaunch-template .yh-rl-sched span{display:block;font-size:12px;color:#5E4A3F;}
/* profile */
body.yh-rl-profile .yh-rl-pcover{border-radius:8px 8px 0 0;}
body.yh-rl-profile #bb-rl-profile-container{border-radius:0 0 8px 8px!important;}
body.yh-rl-profile .user-nicename{font-weight:500!important;font-size:28px!important;line-height:1.15;}
body.yh-rl-profile .yh-rl-pkick{margin:2px 0 6px;}
body.yh-rl-profile .bb-rl-profile-avatar img{border-width:3px!important;width:110px!important;height:110px!important;}
body.yh-rl-profile #item-header .yh-rl-pcover{margin:-32px -32px 0;border-radius:8px 8px 0 0;height:220px;}
body.yh-rl-profile .bb-rl-profile-avatar{margin-top:-55px!important;}
body.bb-readylaunch-template .bb-rl-profile-widget-header,body.bb-readylaunch-template .bb-rl-secondary-container .widget-title{font-family:'DM Sans',sans-serif!important;font-size:10.5px!important;font-weight:600!important;letter-spacing:.1em!important;text-transform:uppercase;color:#A57E2F!important;}
body.bb-readylaunch-template .bb-rl-profile-widget-header a,body.bb-readylaunch-template .bb-rl-profile-widget-header button{text-transform:none!important;letter-spacing:0!important;font-size:12px!important;font-weight:500!important;color:#8E4B2F!important;background:transparent!important;}

@media (max-width:800px){
	body.yh-rl-feed .bb-rl-activity-page{display:block;margin:0!important;padding:16px;}
	body.yh-rl-feed .yh-rl-aside{position:static;}
	body.bb-readylaunch-template .yh-rl-h1{font-size:22px!important;}
	body.yh-rl-profile .yh-rl-pcover{height:160px;}
	body.yh-rl-room .bb-rl-group-cover #header-cover-image,body.yh-rl-room .bb-rl-group-cover #header-cover-image .header-cover-img{min-height:220px;height:220px;}
	body.yh-rl-room .yh-rl-hero{left:18px;right:18px;bottom:16px;}
	body.yh-rl-room .yh-rl-hero-p{font-size:14px;}
	body.bb-readylaunch-template .yh-room-intro-next{grid-template-columns:1fr;grid-template-areas:"k" "t" "d" "btn";gap:4px;}
	body.bb-readylaunch-template .yh-room-intro-next::after{justify-self:start;margin-top:8px;}
}
</style>
	<?php
}, 999 );
