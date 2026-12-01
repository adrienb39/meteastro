<?php
$article = $article ?? [];
$escape = static fn($value): string => htmlspecialchars(
    html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);
$date = $article['date_meteorologie'] ?? null;
$dateObject = $date instanceof DateTimeInterface ? $date : ($date ? new DateTimeImmutable((string) $date) : null);
$background = !empty($article['background_img']) ? '/uploads/' . rawurlencode($article['background_img']) : '';
?>
<div class="article-detail-backdrop"<?= $background ? ' style="--article-backdrop-image:url(&quot;' . $escape($background) . '&quot;)"' : '' ?>></div>
<div class="article-container"><a href="/meteorologie"
        class="btn-return"><i class="fa-solid fa-wind"></i> Retour au flux météo</a>
    <article class="glass-article">
        <div class="article-hero">
            <div class="category-floating"><i class="fa-solid fa-cloud-bolt"></i> <?= $escape($article['title']) ?>
            </div><?php if (!empty($article['show_images'])): ?><img class="hero-img"
                    src="/uploads/<?= $escape($article['filename']) ?>" alt="Image de couverture"><?php endif; ?>
        </div>
        <header class="article-header">
            <h1 class="article-title"><?= $escape($article['title_contenu']) ?></h1>
            <div class="article-meta">
                <div class="meta-item"><i class="fa-regular fa-calendar"></i><span>Publié le
                        <?= $dateObject?->format('d/m/Y') ?? '-' ?></span></div>
                <div class="meta-item"><i class="fa-regular fa-user"></i><span>Par
                        <strong><?= $escape($article['name']) ?></strong></span></div>
                <div class="meta-item"><i
                        class="fa-solid fa-clock"></i><span><?= $dateObject?->format('H:i') ?? '-' ?></span></div>
            </div>
        </header>
        <div class="article-body"><?= nl2br($article['contenu']) ?></div>
        <?php if (!empty($article['gallery_images'])): ?>
            <section class="article-gallery">
                <div class="gallery-label"><i class="fa-solid fa-camera-retro"></i> Captures du phénomène</div>
                <div class="gallery-grid">
                    <?php foreach (explode(',', $article['gallery_images']) as $image):
                        $image = trim($image);
                        if ($image === '')
                            continue; ?>
                        <div class="gallery-card"><a href="/uploads/<?= $escape($image) ?>" target="_blank"><img
                                    src="/uploads/<?= $escape($image) ?>" alt="Observation météo" loading="lazy"></a></div>
                    <?php endforeach; ?>
                </div>
            </section><?php endif; ?>
    </article>
</div>