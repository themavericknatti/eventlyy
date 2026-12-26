<?php

/**
 * Header Partial
 *
 * This file contains the HTML markup for the header section of the application.
 * It is included in the main layout and can be customized as needed.
 *
 * @package Evently
 * @subpackage Views/Partials
 * @version 1.0.0
 */

?>
<?php
$headerSiteTitle = site_setting('site_title', 'Eventlyy');
$headerSiteRest = mb_strlen($headerSiteTitle) > 1 ? mb_strtolower(mb_substr($headerSiteTitle, 1)) : '';
?>
<header class="top-nav" role="banner">
    <a href="{{ route('/') }}" class="brand brand-custom-logo ed-brand-lockup" aria-label="<?= e($headerSiteTitle) ?> home">
        <?= site_logo_render('header') ?>
        <?php if ($headerSiteRest !== ''): ?>
            <span class="ed-brand-wordmark" aria-hidden="true"><?= e($headerSiteRest) ?></span>
        <?php endif; ?>
    </a>
    <nav class="nav-desktop" role="navigation" aria-label="Top navigation">
        <a href="{{ route('/') }}" class="nav-link{{ app()->request->is('/') ? ' active' : '' }}" data-nav-index="0"
            aria-current="{{ app()->request->is('/') ? " true" : "false" }}">Browse</a>
        <a href="{{ route('about') }}" class="nav-link{{ app()->request->is('about') ? ' active' : '' }}"
            data-nav-index="1" aria-current="{{ app()->request->is('about') ? " true" : "false" }}">About</a>
        @auth
        <a href="{{ route('profile') }}" class="nav-link{{ app()->request->is('profile') ? ' active' : '' }}"
            data-nav-index="2" aria-current="{{ app()->request->is('profile') ? " true" : "false" }}" style="display:inline-flex; align-items:center; gap:0.35rem; font-weight:700;"><svg viewBox="0 0 24 24" width="13" height="13" fill="currentColor" aria-hidden="true"><path d="M12 12a5 5 0 1 0-5-5 5 5 0 0 0 5 5Zm0 2c-4.42 0-8 2.24-8 5v1h16v-1c0-2.76-3.58-5-8-5Z"/></svg><?= e(user_first_name()) ?></a>
        @endauth
        <a href="{{ route('support') }}" class="nav-link{{ app()->request->is('support') ? ' active' : '' }}"
            data-nav-index="3" aria-current="{{ app()->request->is('support') ? " true" : "false" }}">Support</a>
        @guest
        <a href="{{ route('login') }}" class="nav-link{{ app()->request->is('login') ? ' active' : '' }}"
            data-nav-index="4" aria-current="{{ app()->request->is('login') ? " true" : "false" }}">Login</a>
        @endguest
        <button id="theme-toggle" data-theme-toggle="true" aria-label="Toggle theme" aria-pressed="false"><svg viewBox="0 0 24 24" width="17" height="17" fill="currentColor" aria-hidden="true"><path d="M12.1 2.2a1 1 0 0 1 .6 1.3 7.4 7.4 0 0 0 8 9.9 1 1 0 0 1 1.2 1.4A9.6 9.6 0 1 1 11 2.1a1 1 0 0 1 1.1.1Z"/></svg></button>
    </nav>
</header>
<script>
(function(){
    var imgs = document.querySelectorAll('.ed-brand-lockup img');
    imgs.forEach(function(img){
        if (img.dataset.edTrimmed) return;
        function trim(){
            if (img.dataset.edTrimmed || !img.naturalWidth || !img.naturalHeight) return;
            if ((img.currentSrc || img.src || '').indexOf('/trimmed/') !== -1) { img.dataset.edTrimmed = '1'; return; }
            try {
                var w = img.naturalWidth, h = img.naturalHeight;
                var c = document.createElement('canvas'); c.width = w; c.height = h;
                var ctx = c.getContext('2d'); ctx.drawImage(img, 0, 0);
                var d = ctx.getImageData(0, 0, w, h).data;
                var minX = w, minY = h, maxX = -1, maxY = -1;
                for (var y = 0; y < h; y++) {
                    for (var x = 0; x < w; x++) {
                        if (d[(y * w + x) * 4 + 3] > 16) {
                            if (x < minX) minX = x; if (x > maxX) maxX = x;
                            if (y < minY) minY = y; if (y > maxY) maxY = y;
                        }
                    }
                }
                if (maxX >= minX && maxY >= minY && (minX > 2 || minY > 2 || w - 1 - maxX > 2 || h - 1 - maxY > 2)) {
                    var cw = maxX - minX + 1, ch = maxY - minY + 1;
                    var out = document.createElement('canvas'); out.width = cw; out.height = ch;
                    out.getContext('2d').drawImage(c, minX, minY, cw, ch, 0, 0, cw, ch);
                    img.dataset.edTrimmed = '1';
                    img.src = out.toDataURL('image/png');
                }
            } catch (e) {}
        }
        if (img.complete) trim(); else img.addEventListener('load', trim, { once: true });
    });
})();
</script>
