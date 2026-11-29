<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Level Up Live overlay</title>
    <!-- Meant for an OBS "Browser source": the background is transparent. -->
    <style>
        html, body { margin: 0; background: transparent; font-family: Arial, Helvetica, sans-serif; color: #fff; overflow: hidden; }
        .lower-third { position: fixed; left: 24px; bottom: 24px; display: flex; align-items: stretch; gap: 0;
                       border-radius: 10px; overflow: hidden; box-shadow: 0 4px 18px rgba(0,0,0,.4);
                       transform: translateY(0); transition: opacity .4s, transform .4s; }
        .lower-third.hidden { opacity: 0; transform: translateY(20px); }
        .tag { background: #f0444e; padding: 12px 14px; font-weight: 700; font-size: 14px; display: flex; align-items: center; }
        .info { background: rgba(23, 29, 43, .92); padding: 10px 18px; min-width: 240px; }
        .info strong { display: block; font-size: 20px; }
        .info span { display: block; margin-top: 3px; font-size: 13px; color: #c3cad6; }
        .chat { position: fixed; right: 24px; bottom: 24px; width: 320px; display: flex; flex-direction: column; gap: 6px; }
        .chat div { background: rgba(23, 29, 43, .85); padding: 7px 10px; border-radius: 8px; font-size: 14px; line-height: 1.35; word-wrap: break-word; }
        .chat b { color: #8ab4ff; }
    </style>
</head>
<body>

<div class="lower-third hidden" id="box">
    <div class="tag" id="tag">LIVE</div>
    <div class="info"><strong id="name"></strong><span id="title"></span><span id="clock"></span></div>
</div>

<?php if ($showChat): ?><div class="chat" id="chat"></div><?php endif; ?>

<script>
(function () {
    var api = <?= json_encode(base_url('api/channels/' . $slug)) ?>;
    var chatApi = <?= json_encode(base_url('api/chat/' . $channelId)) ?>;
    var withChat = <?= $showChat ? 'true' : 'false' ?>;
    var box = document.getElementById('box'), startedAt = null, lastId = 0;

    function refresh() {
        fetch(api, { cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (c) {
            document.getElementById('name').textContent = c.name;
            document.getElementById('title').textContent = c.title + ' · ' + c.category;
            document.getElementById('tag').textContent = c.live ? 'LIVE' : 'OFFLINE';
            document.getElementById('tag').style.background = c.live ? '#f0444e' : '#555';
            startedAt = c.live ? Date.now() - c.uptime_ms : null;
            box.classList.remove('hidden');
        }).catch(function () {});
    }

    function clock() {
        var el = document.getElementById('clock');
        if (startedAt === null) { el.textContent = ''; return; }
        var s = Math.floor((Date.now() - startedAt) / 1000), p = function (n) { return String(n).padStart(2, '0'); };
        el.textContent = p(Math.floor(s / 3600)) + ':' + p(Math.floor(s % 3600 / 60)) + ':' + p(s % 60);
    }

    function chat() {
        fetch(chatApi + '?after=' + lastId, { cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (d) {
            var box = document.getElementById('chat');
            d.messages.forEach(function (m) {
                lastId = Math.max(lastId, m.id);
                var line = document.createElement('div'), who = document.createElement('b');
                who.textContent = m.nickname + ': ';
                line.appendChild(who); line.appendChild(document.createTextNode(m.message));
                box.appendChild(line);
                while (box.children.length > 6) { box.removeChild(box.firstChild); }
            });
        }).catch(function () {});
    }

    refresh(); setInterval(refresh, 5000); setInterval(clock, 1000);
    if (withChat) { chat(); setInterval(chat, 2500); }
})();
</script>
</body>
</html>
