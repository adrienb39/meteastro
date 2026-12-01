<?php
$article = $article ?? [];
$jsonPlaylist = $jsonPlaylist ?? '[]';
$escape = static fn($value): string => htmlspecialchars(
    html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);

$hudFeed = $article['hud_feed_id'] ?? '';
$isAurora = ($hudFeed === 'astro_nebula_animated');
$isMatrixGrid = ($hudFeed === 'astro_constellations_animated');
$isStarfield = ($hudFeed === 'astro_stars_animated');
$isDeepSpace = ($hudFeed === 'astro_deep_space_static');
$isSupernova = ($hudFeed === 'astro_supernova_static');
$isBlueprint = ($hudFeed === 'astro_blueprint_static');

$background = !empty($article['background_img'])
    ? '/uploads/' . rawurlencode((string) $article['background_img'])
    : '';
?>

    <div class="article-detail-backdrop"<?= $background ? ' style="--article-backdrop-image:url(&quot;' . $escape($background) . '&quot;)"' : '' ?>></div>
    <?php if ($isAurora): ?>
        <div class="feed-animated-simulation aurora"></div>
    <?php elseif ($isMatrixGrid): ?>
        <div class="feed-animated-simulation matrix-grid"></div>
    <?php elseif ($isStarfield): ?>
        <div class="feed-animated-simulation starfield"></div>
    <?php elseif ($isDeepSpace): ?>
        <div class="feed-static-simulation deep-space"></div>
    <?php elseif ($isSupernova): ?>
        <div class="feed-static-simulation supernova-static"></div>
    <?php elseif ($isBlueprint): ?>
        <div class="feed-static-simulation hud-blueprint"></div>
    <?php endif; ?>
    <div class="stars-bg"></div>

    <div class="container-article">
        <a href="/astronomie" class="btn-back">
            <i class="fas fa-chevron-left"></i> RETOUR AU COSMOS
        </a>

        <article class="article-card <?= $isAurora ? 'aurora-active' : ($isMatrixGrid ? 'matrix-active' : ($isStarfield ? 'starfield-active' : ($isDeepSpace ? 'deep-space-active' : ($isSupernova ? 'supernova-active' : ($isBlueprint ? 'blueprint-active' : ''))))) ?>">
            <div class="hero-banner">
                <span class="category-badge"><?= $escape($article['title']) ?></span>
                <?php if ($article['show_images']): ?>
                    <img class="hero-img" src="/uploads/<?= htmlspecialchars($article['filename']); ?>"
                        alt="Image de l'article">
                <?php endif; ?>
            </div>

            <header class="article-header">
                <h1 class="article-title"><?= $escape($article['title_contenu']) ?></h1>

                <div class="article-meta">
                    <div class="meta-item">
                        <i class="fa-regular fa-calendar-check"></i>
                        <?= $article['date_astronomie']->format('d M Y') ?>
                    </div>
                    <div class="meta-item">
                        <i class="fa-solid fa-user-astronaut"></i>
                        AUTEUR : <?= htmlspecialchars($article['name']) ?>
                    </div>
                </div>
            </header>

            <section class="article-content">
                <?= nl2br($article['contenu']) ?>
            </section>

            <?php if (!empty($article['gallery_images'])): ?>
                <section class="article-gallery">
                    <h2 class="gallery-title"><i class="fa-solid fa-images"></i> GALERIE SPATIALE</h2>
                    <div class="gallery-grid">
                        <?php
                        $images = explode(',', $article['gallery_images']);
                        foreach ($images as $img):
                            $img = trim($img);
                            if (empty($img))
                                continue;
                            ?>
                            <div class="gallery-item">
                                <a href="/uploads/<?= htmlspecialchars($img) ?>" target="_blank">
                                    <img src="/uploads/<?= htmlspecialchars($img) ?>" alt="Vue de la galerie"
                                        loading="lazy">
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
        </article>
    </div>
