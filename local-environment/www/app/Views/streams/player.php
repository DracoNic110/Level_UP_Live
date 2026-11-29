<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<?php
/**
 * @var array $channel   id, name, slug, title, category, description, color
 * @var bool  $isLive
 * @var int   $uptimeMs
 * @var array|null $latestVod
 * @var array $messages
 * @var int   $lastChatId
 */
$hlsUrl = base_url('hls/' . $channel['slug'] . '.m3u8');
?>

<!--
    The followed-creators sidebar that used to live here was removed: the common
    layout already shows a global sidebar (layouts/main.php) on every page.
-->
<div class="levelup-player-page"
     id="levelup-player-page"
     data-slug="<?= esc($channel['slug'], 'attr') ?>"
     data-live="<?= $isLive ? '1' : '0' ?>"
     data-uptime-ms="<?= (int) $uptimeMs ?>"
     data-hls="<?= esc($hlsUrl, 'attr') ?>">

    <!-- CENTER: STREAM PLAYER -->
    <div class="levelup-player-center">

        <!-- Stream heading -->
        <section class="levelup-stream-heading">

            <div class="levelup-stream-title">
                <span class="levelup-brand-mark" style="background:<?= esc($channel['color'], 'attr') ?>">
                    <i class="fa <?= esc(levelup_category_icon($channel['category'])) ?>"></i>
                </span>

                <div>
                    <h1><?= esc($channel['name']) ?> — <?= esc($channel['title']) ?></h1>
                    <p>
                        <span id="levelup-state-text"><?= $isLive ? 'Live' : 'Offline' ?></span>
                        • <?= esc($channel['category']) ?> • Level Up
                    </p>
                </div>
            </div>

            <div class="levelup-stream-actions">
                <button type="button" class="levelup-button" id="levelup-share">
                    <i class="fa fa-share"></i> Share
                </button>
            </div>

        </section>

        <!-- Video player -->
        <section class="levelup-player-screen">

            <span class="levelup-live-badge levelup-player-live" id="levelup-live-badge" <?= $isLive ? '' : 'hidden' ?>>
                <i class="fa fa-play-circle"></i> LIVE
            </span>

            <video
                id="levelup-live-video"
                controls
                playsinline
                preload="metadata"
                aria-label="Level Up Live - Directo"
            ></video>

            <!-- Shown while the channel is not broadcasting -->
            <div class="levelup-player-offline" id="levelup-offline" <?= $isLive ? 'hidden' : '' ?>>
                <i class="fa fa-moon-o"></i>
                <strong><?= esc($channel['name']) ?> is offline</strong>
                <small>This page starts the stream by itself as soon as the broadcast begins.</small>
                <?php if ($latestVod): ?>
                    <a class="levelup-button levelup-button-primary" href="<?= base_url('vod/' . $latestVod['id']) ?>">
                        <i class="fa fa-play-circle"></i> Watch the latest VOD
                    </a>
                <?php endif; ?>
            </div>

            <div
                id="levelup-player-status"
                class="levelup-player-status"
                role="status"
                hidden
            ></div>

            <span class="levelup-player-time" id="levelup-player-time" <?= $isLive ? '' : 'hidden' ?>>00:00:00</span>

        </section>

        <!-- Stream information -->
        <section class="levelup-stream-details">

            <div class="levelup-stream-details-top">
                <div>
                    <h2><?= esc($channel['title']) ?></h2>
                    <p><?= esc($channel['name']) ?> • <?= esc($channel['category']) ?></p>
                </div>

                <a class="levelup-vod-badge" href="<?= base_url('vod') ?>?category=<?= rawurlencode($channel['category']) ?>">
                    <i class="fa <?= esc(levelup_category_icon($channel['category'])) ?>"></i> <?= esc($channel['category']) ?>
                </a>
            </div>

            <?php if (!empty($channel['description'])): ?>
                <div class="levelup-stream-description">
                    <?= esc($channel['description']) ?>
                </div>
            <?php endif; ?>

        </section>

    </div>

    <!-- RIGHT: LIVE CHAT -->
    <aside class="levelup-chat" id="levelup-chat"
           data-channel-id="<?= (int) $channel['id'] ?>"
           data-last-id="<?= (int) $lastChatId ?>"
           data-endpoint="<?= base_url('api/chat/' . (int) $channel['id']) ?>">

        <div class="levelup-chat-header">
            <strong><i class="fa fa-comment-o"></i> Live Chat</strong>
        </div>

        <div class="levelup-chat-messages" id="levelup-chat-messages" aria-live="polite">

            <?php foreach ($messages as $message): ?>
                <div class="levelup-chat-message" data-id="<?= (int) $message['id'] ?>">
                    <div class="levelup-chat-user">
                        <span class="levelup-chat-avatar" data-nick="<?= esc($message['nickname'], 'attr') ?>"><?= esc(levelup_initial($message['nickname'])) ?></span>
                        <?= esc($message['nickname']) ?>
                    </div>
                    <p><?= esc($message['message']) ?></p>
                </div>
            <?php endforeach; ?>

        </div>

        <form class="levelup-chat-composer" id="levelup-chat-form" autocomplete="off">

            <input
                type="text"
                id="levelup-chat-text"
                maxlength="300"
                placeholder="Write a message..."
                aria-label="Write a chat message"
            >

            <div class="levelup-chat-composer-actions">
                <input type="text" id="levelup-chat-nick" maxlength="30" placeholder="Nickname" aria-label="Your nickname">
                <button type="submit">Send</button>
            </div>

        </form>

    </aside>

</div>


<script src="https://cdn.jsdelivr.net/npm/hls.js@1.6.15/dist/hls.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var page      = document.getElementById('levelup-player-page');
    var video     = document.getElementById('levelup-live-video');
    var status    = document.getElementById('levelup-player-status');
    var offline   = document.getElementById('levelup-offline');
    var badge     = document.getElementById('levelup-live-badge');
    var timeEl    = document.getElementById('levelup-player-time');
    var stateText = document.getElementById('levelup-state-text');

    var slug      = page.dataset.slug;
    var streamUrl = page.dataset.hls;
    var hls       = null;
    var playing   = false;
    var startedAt = null;

    function say(message) {
        status.textContent = message;
        status.hidden = !message;
    }

    // ------------------------------------------------------------ playback
    function startPlayback() {
        if (playing) { return; }
        playing = true;
        say('Connecting to the stream...');

        // Safari and browsers with native HLS support
        if (video.canPlayType('application/vnd.apple.mpegurl')) {
            video.src = streamUrl;
            video.addEventListener('loadedmetadata', function () { say('Stream ready. Press play.'); }, { once: true });
            return;
        }

        // Chrome, Firefox and others through hls.js
        if (window.Hls && Hls.isSupported()) {
            hls = new Hls({ enableWorker: true, liveSyncDurationCount: 3 });
            hls.loadSource(streamUrl);
            hls.attachMedia(video);

            hls.on(Hls.Events.MANIFEST_PARSED, function () { say('Stream ready. Press play.'); });

            hls.on(Hls.Events.ERROR, function (event, data) {
                if (!data.fatal) { return; }

                if (data.type === Hls.ErrorTypes.NETWORK_ERROR) {
                    // the first segments may not exist yet right after the broadcast starts
                    say('Reconnecting to the stream...');
                    setTimeout(function () { if (hls) { hls.startLoad(); } }, 2000);
                } else if (data.type === Hls.ErrorTypes.MEDIA_ERROR) {
                    say('Recovering playback...');
                    hls.recoverMediaError();
                } else {
                    say('The connection with the stream could not be established.');
                    stopPlayback();
                }
            });
        } else {
            say('This browser cannot play HLS video.');
        }
    }

    function stopPlayback() {
        playing = false;
        if (hls) { hls.destroy(); hls = null; }
        video.removeAttribute('src');
        video.load();
    }

    video.addEventListener('playing', function () { say(''); });
    video.addEventListener('error', function () { say('The stream could not be played.'); });

    // --------------------------------------------------------- live / offline
    function setLive(live, uptimeMs) {
        offline.hidden = live;
        badge.hidden = !live;
        timeEl.hidden = !live;
        stateText.textContent = live ? 'Live' : 'Offline';

        if (live) {
            startedAt = Date.now() - (uptimeMs || 0);
            startPlayback();
        } else {
            startedAt = null;
            if (playing) { stopPlayback(); }
            say('');
        }
    }

    function tickClock() {
        if (startedAt === null) { return; }
        var s = Math.floor((Date.now() - startedAt) / 1000);
        var p = function (n) { return String(n).padStart(2, '0'); };
        timeEl.textContent = p(Math.floor(s / 3600)) + ':' + p(Math.floor(s % 3600 / 60)) + ':' + p(s % 60);
    }
    setInterval(tickClock, 1000);

    // levelup-live.js tells us every 10 s who is live
    document.addEventListener('levelup:live', function (e) {
        var me = e.detail.live.find(function (c) { return c.slug === slug; });
        var wasLive = startedAt !== null;
        if (me && !wasLive) { setLive(true, me.uptime_ms); }
        if (!me && wasLive) { setLive(false); }
    });

    if (page.dataset.live === '1') { setLive(true, parseInt(page.dataset.uptimeMs, 10) || 0); }
    tickClock();

    // -------------------------------------------------------------- share
    document.getElementById('levelup-share').addEventListener('click', function () {
        var url = window.location.href;
        if (navigator.share) { navigator.share({ title: document.title, url: url }).catch(function () {}); return; }
        if (navigator.clipboard) {
            navigator.clipboard.writeText(url).then(function () { say('Link copied to the clipboard.'); setTimeout(function () { say(''); }, 2500); });
        }
    });

    // --------------------------------------------------------------- chat
    var chat      = document.getElementById('levelup-chat');
    var list      = document.getElementById('levelup-chat-messages');
    var form      = document.getElementById('levelup-chat-form');
    var textInput = document.getElementById('levelup-chat-text');
    var nickInput = document.getElementById('levelup-chat-nick');
    var endpoint  = chat.dataset.endpoint;
    var lastId    = parseInt(chat.dataset.lastId, 10) || 0;
    var colors    = ['#ef4444', '#3b82f6', '#10b981', '#8b5cf6', '#f59e0b', '#ec4899', '#0891b2'];

    var nick = '';
    try { nick = localStorage.getItem('levelup_nick') || ''; } catch (e) {}
    if (!nick) { nick = 'Viewer' + Math.floor(1000 + Math.random() * 9000); }
    nickInput.value = nick;

    function colorFor(name) {
        var h = 0;
        for (var i = 0; i < name.length; i++) { h = (h * 31 + name.charCodeAt(i)) >>> 0; }
        return colors[h % colors.length];
    }

    function addMessage(m) {
        if (list.querySelector('[data-id="' + m.id + '"]')) { return; }
        lastId = Math.max(lastId, m.id);

        var wrap = document.createElement('div');
        wrap.className = 'levelup-chat-message';
        wrap.dataset.id = m.id;

        var user = document.createElement('div');
        user.className = 'levelup-chat-user';
        var avatar = document.createElement('span');
        avatar.className = 'levelup-chat-avatar';
        avatar.style.background = colorFor(m.nickname);
        avatar.textContent = m.nickname.charAt(0).toUpperCase();
        user.appendChild(avatar);
        user.appendChild(document.createTextNode(' ' + m.nickname));

        var text = document.createElement('p');
        text.textContent = m.message;   // textContent: messages are never interpreted as HTML

        wrap.appendChild(user);
        wrap.appendChild(text);
        list.appendChild(wrap);
    }

    function scrollDown() { list.scrollTop = list.scrollHeight; }

    function poll() {
        if (document.hidden) { return; }
        fetch(endpoint + '?after=' + lastId, { cache: 'no-store' })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (data) {
                if (!data || !data.messages.length) { return; }
                var nearBottom = list.scrollHeight - list.scrollTop - list.clientHeight < 60;
                data.messages.forEach(addMessage);
                if (nearBottom) { scrollDown(); }
            })
            .catch(function () {});
    }

    // colour the avatars of the messages rendered by the server
    list.querySelectorAll('.levelup-chat-avatar[data-nick]').forEach(function (a) {
        a.style.background = colorFor(a.dataset.nick);
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var message = textInput.value.trim();
        if (!message) { return; }

        nick = nickInput.value.trim() || nick;
        try { localStorage.setItem('levelup_nick', nick); } catch (err) {}

        textInput.value = '';
        fetch(endpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ nickname: nick, message: message })
        })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (data) { if (data) { addMessage(data.message); scrollDown(); } })
            .catch(function () {});
    });

    scrollDown();
    setInterval(poll, 2500);
});
</script>

<?= $this->endSection() ?>
