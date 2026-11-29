<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="levelup-streams-page">

    <div class="levelup-content">

        <div class="levelup-section-header">
            <div>
                <h1>
                    <?= empty($selectedCategory)
                        ? 'Video on Demand'
                        : esc($selectedCategory) ?>
                </h1>

                <p>
                    <?= count($vods) ?> videos
                    <?php if (!empty($selectedCategory)): ?>
                        in this category
                    <?php else: ?>
                        available
                    <?php endif; ?>
                </p>
            </div>
        </div>

        <nav class="levelup-category-filters" aria-label="Filter videos by category">
            <a href="<?= base_url('vod') ?>"
               class="levelup-category-filter <?= empty($selectedCategory) ? 'active' : '' ?>"
               <?= empty($selectedCategory) ? 'aria-current="page"' : '' ?>>
                <i class="fa fa-th-large" aria-hidden="true"></i>
                <span>All videos</span>
            </a>

            <?php foreach ($categories as $category): ?>
                <a href="<?= base_url('vod') . '?category=' . rawurlencode($category) ?>"
                   class="levelup-category-filter <?= ($selectedCategory ?? '') === $category ? 'active' : '' ?>"
                   <?= ($selectedCategory ?? '') === $category ? 'aria-current="page"' : '' ?>>
                    <i class="fa <?= esc(levelup_category_icon($category)) ?>" aria-hidden="true"></i>
                    <span><?= esc($category) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <?php if (empty($vods)): ?>

            <div class="levelup-empty-state">
                <i class="fa fa-play-circle"></i>
                <h2>No videos found</h2>
                <?php if (!empty($selectedCategory)): ?>
                    <p>There are no videos in this category yet.</p>
                    <a href="<?= base_url('vod') ?>">View all videos</a>
                <?php else: ?>
                    <p>Videos appear here automatically when a live stream ends, or when a creator uploads one.</p>
                    <a href="<?= base_url('creator') ?>">Open the Creator Studio</a>
                <?php endif; ?>
            </div>

        <?php else: ?>

            <div class="levelup-card-grid">
                <?php foreach ($vods as $vod): ?>
                    <?= $this->setVar('vod', $vod)->include('partials/vod_card') ?>
                <?php endforeach; ?>
            </div>

        <?php endif; ?>

    </div>

</div>

<?= $this->endSection() ?>
