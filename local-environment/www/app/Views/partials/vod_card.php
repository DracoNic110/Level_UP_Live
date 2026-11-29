<?php
/** @var array $vod  row from VodModel::withChannel() */
$thumb = levelup_vod_url($vod, $vod['thumbnail'] ?? null);
?>
<a class="levelup-video-card" href="<?= base_url('vod/' . $vod['id']) ?>">
    <div class="levelup-thumbnail levelup-thumbnail--media"
         style="background: linear-gradient(135deg, <?= esc($vod['channel_color'], 'attr') ?>, #171717);">
        <?php if ($thumb): ?>
            <img src="<?= esc($thumb, 'attr') ?>" alt="" loading="lazy">
        <?php else: ?>
            <div class="levelup-thumbnail-content">
                <i class="fa <?= esc(levelup_category_icon($vod['category'])) ?>"></i>
            </div>
        <?php endif; ?>
        <span class="levelup-vod-badge"><?= esc(levelup_duration((int) $vod['duration'])) ?></span>
    </div>

    <div class="levelup-video-info">
        <div class="levelup-video-description">
            <h3><?= esc($vod['title']) ?></h3>
            <p><?= esc($vod['channel_name']) ?></p>
            <span><?= esc($vod['category']) ?> · <?= number_format((int) $vod['views']) ?> views · <?= esc(levelup_time_ago($vod['created_at'])) ?></span>
        </div>
    </div>
</a>
