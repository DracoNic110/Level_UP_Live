<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="levelup-content"
     data-live-reload
     data-live-initial="<?= esc(json_encode($liveSlugs), 'attr') ?>">

        <!-- Live Now -->
        <section class="levelup-section">

            <div class="levelup-section-header">
                <div>
                    <h2><i class="fa fa-circle" style="color:#f0444e;font-size:9px;"></i> Live Now</h2>
                    <p>Discover what's happening right now</p>
                </div>
                <a href="<?= base_url('streams') ?>" class="levelup-section-link">
                    View all
                </a>
            </div>

            <?php if (empty($liveStreams)): ?>
                <div class="levelup-empty-inline">
                    <i class="fa fa-video-camera"></i>
                    <span>Nobody is live right now.</span>
                    <a href="<?= base_url('creator') ?>">Start your own stream</a>
                </div>
            <?php else: ?>
                <div class="levelup-card-grid">
                    <?php foreach ($liveStreams as $stream): ?>
                        <a class="levelup-video-card" href="<?= base_url('streams/' . $stream['id']) ?>">
                            <div class="levelup-thumbnail"
                                 style="background: linear-gradient(135deg, <?= esc($stream['color'], 'attr') ?>, #171717);">
                                <span class="levelup-live-badge">LIVE</span>
                            </div>

                            <div class="levelup-video-info">
                                <strong><?= esc($stream['title'] ?: $stream['name'] . ' live') ?></strong>
                                <small>
                                    <i class="fa fa-clock-o"></i>
                                    <?= esc(levelup_uptime($stream['uptime_ms'])) ?>
                                </small>
                            </div>

                            <span class="levelup-video-description">
                                <?= esc($stream['name']) ?> · <?= esc($stream['category']) ?>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        </section>

        <!-- Popular Games VODs -->
        <section class="levelup-section" id="games">

            <div class="levelup-section-header">
                <div>
                    <h2>Popular Games VODs</h2>
                    <p>Watch the most popular gaming moments</p>
                </div>
                <a href="<?= base_url('vod') ?>" class="levelup-section-link">
                    View all
                </a>
            </div>

            <?php if (empty($gameVods)): ?>
                <div class="levelup-empty-inline">
                    <i class="fa fa-play-circle"></i>
                    <span>No game VODs yet. They appear here automatically when a stream ends.</span>
                </div>
            <?php else: ?>
                <div class="levelup-card-grid">
                    <?php foreach ($gameVods as $vod): ?>
                        <?= $this->setVar('vod', $vod)->include('partials/vod_card') ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        </section>

        <!-- Popular Creators VODs -->
        <section class="levelup-section">

            <div class="levelup-section-header">
                <div>
                    <h2>Popular Creators VODs</h2>
                    <p>Catch up with your favourite creators</p>
                </div>
                <a href="<?= base_url('vod') ?>" class="levelup-section-link">
                    View all
                </a>
            </div>

            <?php if (empty($creatorVods)): ?>
                <div class="levelup-empty-inline">
                    <i class="fa fa-play-circle"></i>
                    <span>No creator VODs yet.</span>
                </div>
            <?php else: ?>
                <div class="levelup-card-grid">
                    <?php foreach ($creatorVods as $vod): ?>
                        <?= $this->setVar('vod', $vod)->include('partials/vod_card') ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        </section>

</div>

<?= $this->endSection() ?>
