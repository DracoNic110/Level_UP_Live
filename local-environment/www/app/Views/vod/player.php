<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<?php
/**
 * @var array $vod      row from VodModel::withChannel()
 * @var array $related  more VODs of the same creator
 */
$playlistUrl = levelup_vod_url($vod, $vod['playlist']);
?>

<div class="levelup-player-page">

    <!-- CENTER: VOD PLAYER -->
    <div class="levelup-player-center">

        <section class="levelup-stream-heading">

            <div class="levelup-stream-title">
                <span class="levelup-brand-mark" style="background:<?= esc($vod['channel_color'], 'attr') ?>">
                    <i class="fa <?= esc(levelup_category_icon($vod['category'])) ?>"></i>
                </span>

                <div>
                    <h1><?= esc($vod['title']) ?></h1>
                    <p>
                        <?= esc($vod['channel_name']) ?>
                        • <?= esc($vod['category']) ?>
                        • <?= esc(levelup_time_ago($vod['created_at'])) ?>
                    </p>
                </div>
            </div>

            <div class="levelup-stream-actions">
                <button type="button" class="levelup-button" id="levelup-share">
                    <i class="fa fa-share"></i> Share
                </button>
            </div>

        </section>

        <section class="levelup-player-screen">

            <video
                id="levelup-vod-video"
                controls
                playsinline
                preload="metadata"
                <?php if ($thumb = levelup_vod_url($vod, $vod['thumbnail'])): ?>poster="<?= esc($thumb, 'attr') ?>"<?php endif; ?>
                aria-label="<?= esc($vod['title'], 'attr') ?>"
            ></video>

            <div id="levelup-player-status" class="levelup-player-status" role="status" hidden></div>

        </section>

        <section class="levelup-stream-details">

            <div class="levelup-stream-details-top">
                <div>
                    <h2><?= esc($vod['title']) ?></h2>
                    <p>
                        <?= number_format((int) $vod['views']) ?> views
                        • <?= esc(levelup_duration((int) $vod['duration'])) ?>
                        • <?= $vod['source'] === 'live' ? 'Recorded from a live stream' : 'Uploaded video' ?>
                    </p>
                </div>

                <a class="levelup-vod-badge" href="<?= base_url('vod') ?>?category=<?= rawurlencode($vod['category']) ?>">
                    <i class="fa <?= esc(levelup_category_icon($vod['category'])) ?>"></i> <?= esc($vod['category']) ?>
                </a>
            </div>

            <?php if (!empty($vod['description'])): ?>
                <div class="levelup-stream-description"><?= esc($vod['description']) ?></div>
            <?php endif; ?>

        </section>

    </div>

    <!-- RIGHT: MORE FROM THE CREATOR -->
    <aside class="levelup-chat">

        <div class="levelup-chat-header">
            <strong><i class="fa fa-film"></i> More from <?= esc($vod['channel_name']) ?></strong>
        </div>

        <div class="levelup-chat-messages">
            <?php if (empty($related)): ?>
                <p class="levelup-muted">No other videos from this creator yet.</p>
            <?php endif; ?>

            <?php foreach ($related as $item): ?>
                <a class="levelup-related-item" href="<?= base_url('vod/' . $item['id']) ?>">
                    <span class="levelup-related-thumb"
                          style="background: linear-gradient(135deg, <?= esc($item['channel_color'], 'attr') ?>, #171717);">
                        <?php if ($t = levelup_vod_url($item, $item['thumbnail'])): ?>
                            <img src="<?= esc($t, 'attr') ?>" alt="" loading="lazy">
                        <?php endif; ?>
                    </span>
                    <span class="levelup-related-info">
                        <strong><?= esc($item['title']) ?></strong>
                        <small><?= esc(levelup_duration((int) $item['duration'])) ?> · <?= number_format((int) $item['views']) ?> views</small>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>

        <a class="levelup-button" href="<?= base_url('streams/' . $vod['channel_id']) ?>">
            <i class="fa fa-video-camera"></i> Go to the channel
        </a>

    </aside>

</div>


<script src="https://cdn.jsdelivr.net/npm/hls.js@1.6.15/dist/hls.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var video  = document.getElementById('levelup-vod-video');
    var status = document.getElementById('levelup-player-status');
    var url    = <?= json_encode($playlistUrl) ?>;

    function say(message) {
        status.textContent = message;
        status.hidden = !message;
    }

    if (video.canPlayType('application/vnd.apple.mpegurl')) {
        video.src = url;
    } else if (window.Hls && Hls.isSupported()) {
        var hls = new Hls({ enableWorker: true });
        hls.loadSource(url);
        hls.attachMedia(video);
        hls.on(Hls.Events.ERROR, function (event, data) {
            if (!data.fatal) { return; }
            if (data.type === Hls.ErrorTypes.NETWORK_ERROR) { say('Network problem. Retrying...'); hls.startLoad(); }
            else if (data.type === Hls.ErrorTypes.MEDIA_ERROR) { hls.recoverMediaError(); }
            else { say('This video could not be played.'); hls.destroy(); }
        });
    } else {
        say('This browser cannot play HLS video.');
    }

    video.addEventListener('playing', function () { say(''); });

    document.getElementById('levelup-share').addEventListener('click', function () {
        var link = window.location.href;
        if (navigator.share) { navigator.share({ title: document.title, url: link }).catch(function () {}); return; }
        if (navigator.clipboard) {
            navigator.clipboard.writeText(link).then(function () { say('Link copied to the clipboard.'); setTimeout(function () { say(''); }, 2500); });
        }
    });
});
</script>

<?= $this->endSection() ?>
