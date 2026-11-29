/*
 * Level Up Live - live status refresh (loaded by the common layout).
 *
 * Every 10 seconds it asks /api/live who is broadcasting and:
 *   - updates the LIVE / OFF badges of the sidebar,
 *   - reloads pages that list streams (marked with data-live-reload and
 *     data-live-initial="[...]") when someone goes live or stops,
 *   - fires the "levelup:live" event, which the player and the Creator
 *     Studio listen to.
 */
(function () {
    'use strict';

    var endpoint = document.body.getAttribute('data-live-endpoint');
    if (!endpoint) { return; }

    var INTERVAL = 10000;

    function updateSidebar(liveSlugs) {
        document.querySelectorAll('.levelup-creator[data-live-slug]').forEach(function (item) {
            var live = liveSlugs.indexOf(item.getAttribute('data-live-slug')) !== -1;
            var badge = item.querySelector('.js-live-badge');
            if (!badge) { return; }
            badge.textContent = live ? 'LIVE' : 'OFF';
            badge.className = 'js-live-badge ' + (live ? 'levelup-live-badge' : 'levelup-vod-badge');
        });
    }

    function checkReload(liveSlugs) {
        var holder = document.querySelector('[data-live-reload]');
        if (!holder) { return; }
        var initial;
        try { initial = JSON.parse(holder.getAttribute('data-live-initial') || '[]'); } catch (e) { return; }

        // On filtered pages only the channels of the list matter: compare against what is shown
        var shown = (holder.getAttribute('data-live-scope') || '').split(',').filter(Boolean);
        var current = shown.length ? liveSlugs.filter(function (s) { return shown.indexOf(s) !== -1; }) : liveSlugs;

        if (JSON.stringify(current.slice().sort()) !== JSON.stringify(initial.slice().sort())) {
            window.location.reload();
        }
    }

    function tick() {
        if (document.hidden) { return; }

        fetch(endpoint, { cache: 'no-store' })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (data) {
                if (!data) { return; }
                var slugs = data.live.map(function (c) { return c.slug; });
                updateSidebar(slugs);
                checkReload(slugs);
                document.dispatchEvent(new CustomEvent('levelup:live', { detail: data }));
            })
            .catch(function () { /* the next tick will try again */ });
    }

    document.addEventListener('visibilitychange', function () { if (!document.hidden) { tick(); } });
    setInterval(tick, INTERVAL);
    window.addEventListener('load', function () { setTimeout(tick, 1500); });
})();
