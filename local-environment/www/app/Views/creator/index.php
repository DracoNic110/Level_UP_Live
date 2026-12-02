<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<?php
$errors  = session()->getFlashdata('errors') ?? [];
$success = session()->getFlashdata('success');
$error   = session()->getFlashdata('error');
$focus   = session()->getFlashdata('focus');

/** Renders the error of one field, if any. */
$fieldError = static function (string $field) use ($errors): string {
    return isset($errors[$field]) ? '<p class="levelup-field-error">' . esc($errors[$field]) . '</p>' : '';
};
?>

<div class="levelup-content levelup-creator-page" id="levelup-creator-page" data-focus="<?= esc((string) $focus, 'attr') ?>">

    <div class="levelup-section-header">
        <div>
            <h1>Creator Studio</h1>
            <p>Go live with OBS or upload a video. Everything you broadcast becomes a VOD automatically.</p>
        </div>

        <?php if ($channel): ?>
            <form method="post" action="<?= base_url('creator/signout') ?>">
                <?= csrf_field() ?>
                <button type="submit" class="levelup-button"><i class="fa fa-sign-out"></i> Leave studio</button>
            </form>
        <?php endif; ?>
    </div>

    <?php if ($success): ?>
        <div class="levelup-alert levelup-alert-success" role="status"><i class="fa fa-check-circle"></i> <?= esc($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="levelup-alert levelup-alert-error" role="alert"><i class="fa fa-exclamation-circle"></i> <?= esc($error) ?></div>
    <?php endif; ?>

<?php if (!$channel): ?>
    <!-- ======================================================= not signed in -->
    <div class="levelup-creator-grid">

        <section class="levelup-section" id="channel">
            <div class="levelup-section-header"><div><h2>Create your channel</h2><p>Pick a name. You get a private stream key for OBS.</p></div></div>
            <form method="post" action="<?= base_url('creator/channel') ?>" class="levelup-form">
                <?= csrf_field() ?>
                <label class="levelup-field">
                    <span>Channel name</span>
                    <input type="text" name="channel_name" maxlength="30" required value="<?= esc(old('channel_name'), 'attr') ?>" placeholder="e.g. MyChannel">
                    <?= $fieldError('channel_name') ?>
                </label>
                <button type="submit" class="levelup-button levelup-button-primary"><i class="fa fa-plus"></i> Create channel</button>
            </form>
        </section>

        <section class="levelup-section" id="signin">
            <div class="levelup-section-header"><div><h2>I already have a channel</h2><p>Paste your stream key to manage it.</p></div></div>
            <form method="post" action="<?= base_url('creator/signin') ?>" class="levelup-form">
                <?= csrf_field() ?>
                <label class="levelup-field">
                    <span>Stream key</span>
                    <input type="password" name="stream_key" required autocomplete="off" placeholder="Your secret stream key">
                    <?= $fieldError('stream_key') ?>
                </label>
                <button type="submit" class="levelup-button"><i class="fa fa-key"></i> Sign in</button>
            </form>
            <p class="levelup-muted">Demo channels created by the seeder: use key <code>test</code> for Ninja.</p>
        </section>

    </div>

<?php else: ?>
    <!-- ============================================================ studio -->

    <section class="levelup-section levelup-studio-status">
        <span class="levelup-avatar" style="background:<?= esc($channel['color'], 'attr') ?>"><?= esc(levelup_initial($channel['name'])) ?></span>
        <div>
            <strong><?= esc($channel['name']) ?></strong>
            <small>Your page: <a href="<?= base_url('streams/' . $channel['id']) ?>"><?= esc(base_url('streams/' . $channel['id'])) ?></a></small>
        </div>
        <span id="levelup-live-pill" class="<?= $isLive ? 'levelup-live-badge' : 'levelup-vod-badge' ?>"
              data-slug="<?= esc($channel['slug'], 'attr') ?>"><?= $isLive ? 'YOU ARE LIVE' : 'OFFLINE' ?></span>
    </section>

    <div class="levelup-creator-grid">

        <!-- ------------------------------------------------ stream settings -->
        <section class="levelup-section" id="go-live">
            <div class="levelup-section-header"><div><h2><i class="fa fa-video-camera"></i> Go live</h2><p>1. Describe your stream</p></div></div>

            <form method="post" action="<?= base_url('creator/live') ?>" class="levelup-form">
                <?= csrf_field() ?>
                <label class="levelup-field">
                    <span>Title</span>
                    <input type="text" name="title" maxlength="120" required value="<?= esc(old('title', $channel['title'] ?? ''), 'attr') ?>">
                    <?= $fieldError('title') ?>
                </label>
                <label class="levelup-field">
                    <span>Category</span>
                    <select name="category">
                        <?php $currentCategory = old('category', $channel['category']); ?>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= esc($category, 'attr') ?>" <?= $currentCategory === $category ? 'selected' : '' ?>><?= esc($category) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= $fieldError('category') ?>
                </label>
                <label class="levelup-field">
                    <span>Description</span>
                    <textarea name="description" rows="3" maxlength="500"><?= esc(old('description', $channel['description'] ?? '')) ?></textarea>
                    <?= $fieldError('description') ?>
                </label>
                <button type="submit" class="levelup-button levelup-button-primary"><i class="fa fa-save"></i> Save settings</button>
            </form>
        </section>

        <!-- ---------------------------------------------------- OBS details -->
        <section class="levelup-section">
            <div class="levelup-section-header"><div><h2><i class="fa fa-plug"></i> Connect OBS</h2><p>2. Copy these two values into OBS and press "Start Streaming"</p></div></div>

            <div class="levelup-form">
                <label class="levelup-field">
                    <span>Server</span>
                    <div class="levelup-copy-row">
                        <input type="text" id="levelup-rtmp" readonly value="<?= esc($rtmpServer, 'attr') ?>">
                        <button type="button" class="levelup-button" data-copy="levelup-rtmp"><i class="fa fa-clipboard"></i> Copy</button>
                    </div>
                </label>

                <label class="levelup-field">
                    <span>Stream key <em>(keep it secret)</em></span>
                    <div class="levelup-copy-row">
                        <input type="password" id="levelup-key" readonly value="<?= esc($channel['slug'] . '?key=' . $channel['stream_key'], 'attr') ?>">
                        <button type="button" class="levelup-button" id="levelup-key-toggle"><i class="fa fa-eye"></i> Show</button>
                        <button type="button" class="levelup-button" data-copy="levelup-key"><i class="fa fa-clipboard"></i> Copy</button>
                    </div>
                </label>
            </div>

            <ol class="levelup-steps">
                <li>In OBS open <strong>Settings → Stream</strong>, choose <strong>Custom...</strong> and paste the server and the complete stream key shown above.</li>
                <li>Build your scenes (webcam, screen, browser sources, overlays) and press <strong>Start Streaming</strong>.</li>
                <li>This page turns to <strong>YOU ARE LIVE</strong> in a few seconds and your channel appears in Live Streams.</li>
                <li>When you stop, the broadcast is saved as a VOD by itself.</li>
            </ol>

            <details class="levelup-details">
                <summary>Tips: phone camera, overlays and chat</summary>
                <ul>
                    <li><strong>Phone as a camera:</strong> open a <a href="https://vdo.ninja/" target="_blank" rel="noopener">VDO.Ninja</a> link on the phone and add it to OBS as a <em>Browser source</em>.</li>
                    <li><strong>Live data on screen:</strong> add a <em>Browser source</em> with <code><?= esc(base_url('overlay/' . $channel['slug'])) ?></code> (add <code>?chat=1</code> to show the chat).</li>
                    <li><strong>TV channels:</strong> add a <em>Media source</em> with an HLS address (.m3u8).</li>
                </ul>
            </details>

            <form method="post" action="<?= base_url('creator/regenerate-key') ?>"
                  onsubmit="return confirm('Generate a new key? You will have to update it in OBS.');">
                <?= csrf_field() ?>
                <button type="submit" class="levelup-button"><i class="fa fa-refresh"></i> Generate a new key</button>
            </form>
        </section>

        <!-- ------------------------------------------------------ restream -->
        <section class="levelup-section" id="restream">
            <div class="levelup-section-header"><div><h2><i class="fa fa-share-alt"></i> Publish to social networks</h2><p>Optional: send your stream to YouTube, Twitch... at the same time</p></div></div>

            <form method="post" action="<?= base_url('creator/restream') ?>" class="levelup-form">
                <?= csrf_field() ?>
                <label class="levelup-field">
                    <span>Destination (server + key)</span>
                    <input type="password" name="restream_url" autocomplete="off"
                           placeholder="<?= $restreamHost !== '' ? 'Saved: ' . esc($restreamHost, 'attr') . ' (leave empty to turn off)' : 'rtmp://a.rtmp.youtube.com/live2/your-youtube-key' ?>">
                    <?= $fieldError('restream_url') ?>
                </label>
                <p class="levelup-muted">
                    <?= $restreamHost !== '' ? '<i class="fa fa-check-circle"></i> Restreaming to <strong>' . esc($restreamHost) . '</strong> is on.' : 'Restreaming is off.' ?>
                    In YouTube Studio → Go live → Stream, join "Stream URL" and "Stream key" with a "/".
                </p>
                <button type="submit" class="levelup-button levelup-button-primary"><i class="fa fa-save"></i> <?= $restreamHost !== '' ? 'Replace / turn off' : 'Save destination' ?></button>
            </form>
        </section>

        <!-- ---------------------------------------------------------- upload -->
        <section class="levelup-section" id="upload">
            <div class="levelup-section-header"><div><h2><i class="fa fa-upload"></i> Upload a video</h2><p>Add a VOD without streaming (max <?= (int) $maxUploadMb ?> MB)</p></div></div>

            <form method="post" action="<?= base_url('creator/upload') ?>" enctype="multipart/form-data" class="levelup-form">
                <?= csrf_field() ?>
                <label class="levelup-field">
                    <span>Video file</span>
                    <input type="file" name="video" required accept="video/*,.mkv,.ts">
                    <?= $fieldError('video') ?>
                </label>
                <label class="levelup-field">
                    <span>Title</span>
                    <input type="text" name="title" maxlength="120" required value="<?= esc(old('title'), 'attr') ?>">
                </label>
                <label class="levelup-field">
                    <span>Category</span>
                    <select name="category">
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= esc($category, 'attr') ?>" <?= old('category', $channel['category']) === $category ? 'selected' : '' ?>><?= esc($category) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="levelup-field">
                    <span>Description</span>
                    <textarea name="description" rows="2" maxlength="500"><?= esc(old('description')) ?></textarea>
                </label>
                <p class="levelup-muted">Formats: <?= esc(str_replace(',', ', ', $extensions)) ?>. The video is converted to adaptive HLS (720p + 480p), which can take a few minutes.</p>
                <button type="submit" class="levelup-button levelup-button-primary"><i class="fa fa-upload"></i> Upload</button>
            </form>
        </section>

    </div>

    <!-- --------------------------------------------------------- my videos -->
    <section class="levelup-section" id="my-videos">
        <div class="levelup-section-header"><div><h2>My videos</h2><p>Broadcast recordings and uploads of <?= esc($channel['name']) ?></p></div></div>

        <?php if (empty($vods)): ?>
            <div class="levelup-empty-inline"><i class="fa fa-film"></i><span>No videos yet.</span></div>
        <?php else: ?>
            <div class="levelup-table-wrap">
            <table class="levelup-table">
                <thead><tr><th>Title</th><th>Origin</th><th>Length</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($vods as $vod): ?>
                    <tr data-vod-id="<?= (int) $vod['id'] ?>" data-vod-status="<?= esc($vod['status'], 'attr') ?>">
                        <td>
                            <?php if ($vod['status'] === 'ready'): ?>
                                <a href="<?= base_url('vod/' . $vod['id']) ?>"><strong><?= esc($vod['title']) ?></strong></a>
                            <?php else: ?>
                                <strong><?= esc($vod['title']) ?></strong>
                            <?php endif; ?>
                            <small><?= esc($vod['category']) ?> · <?= esc(levelup_time_ago($vod['created_at'])) ?></small>
                        </td>
                        <td><?= $vod['source'] === 'live' ? 'Live recording' : 'Upload' ?></td>
                        <td><?= $vod['status'] === 'ready' ? esc(levelup_duration((int) $vod['duration'])) : '—' ?></td>
                        <td>
                            <?php if ($vod['status'] === 'ready'): ?>
                                <span class="levelup-pill levelup-pill-ok">Published</span>
                            <?php elseif ($vod['status'] === 'processing'): ?>
                                <span class="levelup-pill levelup-pill-wait"><i class="fa fa-spinner fa-spin"></i> Converting</span>
                            <?php else: ?>
                                <span class="levelup-pill levelup-pill-bad" title="<?= esc($vod['error'] ?? '', 'attr') ?>">Failed</span>
                                <small><?= esc($vod['error'] ?? '') ?></small>
                            <?php endif; ?>
                        </td>
                        <td class="levelup-table-actions">
                            <form method="post" action="<?= base_url('creator/vod/' . $vod['id'] . '/delete') ?>"
                                  onsubmit="return confirm('Delete this video for good?');">
                                <?= csrf_field() ?>
                                <button type="submit" class="levelup-button" aria-label="Delete video"><i class="fa fa-trash-o"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        <?php endif; ?>
    </section>

<?php endif; ?>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var page = document.getElementById('levelup-creator-page');

    // go back to the section the user was working on
    var focus = page.dataset.focus;
    if (focus && document.getElementById(focus)) {
        document.getElementById(focus).scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    // copy buttons
    document.querySelectorAll('[data-copy]').forEach(function (button) {
        button.addEventListener('click', function () {
            var input = document.getElementById(button.dataset.copy);
            var original = button.innerHTML;
            var done = function () { button.innerHTML = '<i class="fa fa-check"></i> Copied'; setTimeout(function () { button.innerHTML = original; }, 1500); };
            if (navigator.clipboard) { navigator.clipboard.writeText(input.value).then(done); }
            else { input.type = 'text'; input.select(); document.execCommand('copy'); done(); }
        });
    });

    // show / hide the stream key
    var toggle = document.getElementById('levelup-key-toggle');
    if (toggle) {
        toggle.addEventListener('click', function () {
            var key = document.getElementById('levelup-key');
            var show = key.type === 'password';
            key.type = show ? 'text' : 'password';
            toggle.innerHTML = show ? '<i class="fa fa-eye-slash"></i> Hide' : '<i class="fa fa-eye"></i> Show';
        });
    }

    // live pill: levelup-live.js announces who is live every 10 s
    var pill = document.getElementById('levelup-live-pill');
    if (pill) {
        document.addEventListener('levelup:live', function (e) {
            var live = e.detail.live.some(function (c) { return c.slug === pill.dataset.slug; });
            pill.className = live ? 'levelup-live-badge' : 'levelup-vod-badge';
            pill.textContent = live ? 'YOU ARE LIVE' : 'OFFLINE';
        });
    }

    // videos that are still converting: reload the page when one of them finishes
    var waiting = document.querySelectorAll('tr[data-vod-status="processing"]');
    if (waiting.length) {
        setInterval(function () {
            waiting.forEach(function (row) {
                fetch(<?= json_encode(base_url('api/vods')) ?> + '/' + row.dataset.vodId + '/status', { cache: 'no-store' })
                    .then(function (r) { return r.ok ? r.json() : { status: 'gone' }; })
                    .then(function (d) { if (d.status !== 'processing') { window.location.reload(); } })
                    .catch(function () {});
            });
        }, 4000);
    }
});
</script>

<?= $this->endSection() ?>
