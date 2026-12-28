/* Yardhood frame: phone menu and profile dropdown. */
(function () {
	function toggle(btn, panel, open) {
		var isOpen = typeof open === 'boolean' ? open : panel.hasAttribute('hidden');
		if (isOpen) { panel.removeAttribute('hidden'); } else { panel.setAttribute('hidden', ''); }
		btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
		document.body.classList.toggle(btn.className.indexOf('yh-burger') > -1 ? 'yh-menu-open' : 'yh-user-open', isOpen);
	}
	var burger = document.querySelector('.yh-burger');
	var mobile = document.getElementById('yh-mobile');
	var userBtn = document.querySelector('.yh-user-btn');
	var userMenu = document.getElementById('yh-user-menu');
	if (burger && mobile) {
		burger.addEventListener('click', function () { toggle(burger, mobile); });
	}
	if (userBtn && userMenu) {
		userBtn.addEventListener('click', function (e) { e.stopPropagation(); toggle(userBtn, userMenu); });
		document.addEventListener('click', function (e) {
			if (!userMenu.hasAttribute('hidden') && !userMenu.contains(e.target)) { toggle(userBtn, userMenu, false); }
		});
	}
	document.addEventListener('keydown', function (e) {
		if (e.key !== 'Escape') { return; }
		if (userBtn && userMenu && !userMenu.hasAttribute('hidden')) { toggle(userBtn, userMenu, false); userBtn.focus(); }
		if (burger && mobile && !mobile.hasAttribute('hidden')) { toggle(burger, mobile, false); burger.focus(); }
	});
})();
