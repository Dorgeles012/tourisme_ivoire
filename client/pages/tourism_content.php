<?php
$contentType = in_array($page, ['actualites','promotions','hebergements','activites'], true) ? $page : 'actualites';
$contentLabels = ['actualites'=>'Actualités','promotions'=>'Promotions','hebergements'=>'Hébergements','activites'=>'Activités'];
$slug = trim((string)($_GET['slug'] ?? ''));
$endpoint = 'api/contenus/' . $contentType . ($slug !== '' ? '/' . rawurlencode($slug) : '');
$payload = ClientApi::data($api->request('GET', $endpoint));
$items = $slug !== '' ? [$payload] : (is_array($payload['items'] ?? null) ? $payload['items'] : []);
?>

<style>
  :root { --font-scale: 0.85; }
  html { font-size: calc(1rem * var(--font-scale)); }
  *, *::before, *::after { box-sizing: border-box; }
  .back-link {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    margin-bottom: 0.85rem;
    padding: 0.4rem 0.8rem;
    font-size: 0.75rem;
    font-weight: 600;
    color: #4a5568;
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    text-decoration: none;
    transition: all 0.2s ease;
  }
  .back-link:hover {
    color: #d35400;
    border-color: #f0d9c2;
    background: #fffaf5;
    transform: translateX(-2px);
  }
  .back-link svg { display: block; }
  .tourism-content-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(min(100%, 240px), 1fr));
    gap: 1rem;
  }
  .content-card {
    display: flex;
    flex-direction: column;
    background: #fff;
    border: 1px solid #eef1f5;
    border-radius: 12px;
    overflow: hidden;
    transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
    box-shadow: 0 1px 2px rgba(16,24,40,0.04);
  }
  .content-card:hover {
    transform: translateY(-2px);
    border-color: #f0d9c2;
    box-shadow: 0 10px 24px -14px rgba(230, 126, 34, 0.35);
  }
  .content-card-media {
    position: relative;
    aspect-ratio: 16 / 9;
    max-height: 150px;
    background: linear-gradient(135deg, #f4f6f9, #e9ecef);
    overflow: hidden;
  }
  .content-card-media img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform 0.4s ease;
  }
  .content-card:hover .content-card-media img {
    transform: scale(1.04);
  }
  .media-placeholder {
    display: flex;
    align-items: center;
    justify-content: center;
    height: 100%;
    font-size: 2rem;
    font-weight: 800;
    color: rgba(230, 126, 34, 0.25);
    background: linear-gradient(135deg, #fff7ec, #fdf1e1);
  }
  .content-tag {
    position: absolute;
    top: 0.5rem;
    left: 0.5rem;
    font-size: 0.58rem;
    font-weight: 700;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    color: #7e5109;
    background: rgba(255, 255, 255, 0.92);
    backdrop-filter: blur(6px);
    padding: 0.2rem 0.5rem;
    border-radius: 999px;
  }
  .content-card-body {
    display: flex;
    flex-direction: column;
    gap: 0.4rem;
    padding: 0.75rem 0.85rem 0.85rem;
    flex: 1;
  }
  .content-card-title {
    font-size: 0.88rem;
    font-weight: 700;
    line-height: 1.3;
    color: #1a1d29;
    margin: 0;
    letter-spacing: -0.01em;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
  }
  .content-highlight {
    display: inline-block;
    align-self: flex-start;
    font-size: 0.68rem;
    font-weight: 700;
    color: #d35400;
    background: rgba(230, 126, 34, 0.1);
    padding: 0.2rem 0.55rem;
    border-radius: 6px;
    margin: 0;
  }
  .content-meta {
    font-size: 0.7rem;
    color: #6b7280;
    margin: 0;
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.2rem;
  }
  .meta-icon {
    font-size: 0.75rem;
    line-height: 1;
  }
  .meta-sep {
    color: #d1d5db;
    margin: 0 0.1rem;
  }
  .content-excerpt {
    font-size: 0.75rem;
    line-height: 1.5;
    color: #4b5563;
    margin: 0.1rem 0 0.6rem;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
  }
  .content-card-body .btn {
    margin-top: auto;
    align-self: flex-start;
    padding: 0.4rem 0.85rem;
    font-size: 0.72rem;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 600;
    transition: all 0.2s ease;
  }
  .content-card-body .btn-primary {
    background: linear-gradient(135deg, #e67e22, #d35400);
    color: #fff;
    border: none;
    box-shadow: 0 4px 10px -4px rgba(230, 126, 34, 0.55);
  }
  .content-card-body .btn-primary:hover {
    transform: translateY(-1px);
    box-shadow: 0 8px 16px -6px rgba(230, 126, 34, 0.65);
  }
  .content-card-body .btn-secondary {
    background: #fff;
    color: #4a5568;
    border: 1px solid #e5e7eb;
  }
  .content-card-body .btn-secondary:hover {
    border-color: #d1d5db;
    color: #1a1d29;
    background: #fafbfc;
  }
  .content-empty {
    border-radius: 12px;
    padding: 2rem 1rem;
    background: #fff;
  }
  .content-empty .empty {
    text-align: center;
  }
  .empty-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 42px;
    height: 42px;
    border-radius: 50%;
    background: linear-gradient(135deg, #fff7ec, #fdf1e1);
    color: #e67e22;
    font-size: 1.1rem;
    margin-bottom: 0.6rem;
  }
  .content-empty h2 {
    font-size: 0.92rem;
    font-weight: 700;
    color: #1a1d29;
    margin: 0 0 0.25rem;
  }
  .content-empty p {
    color: #6b7280;
    font-size: 0.78rem;
    margin: 0;
  }
  @media (max-width: 640px) {
    .tourism-content-grid { gap: 0.75rem; }
    .content-card-body { padding: 0.7rem 0.75rem; }
    .content-card-title { font-size: 0.85rem; }
  }
  @media (prefers-reduced-motion: reduce) {
    .content-card, .content-card-media img, .btn, .back-link { transition: none !important; }
    .content-card:hover { transform: none; }
    .content-card:hover .content-card-media img { transform: none; }
    .back-link:hover { transform: none; }
  }
</style>

<?php if ($slug !== ''): ?>
  <a class="back-link" href="?page=<?= client_h($contentType) ?>" aria-label="Retour à la liste">
    <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false">
      <path d="M15 18l-6-6 6-6" fill="none" stroke="currentColor"
            stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
    </svg>
    <span>Retour</span>
  </a>
<?php endif; ?>

<?php if (!$items): ?>
  <section class="card content-empty">
    <div class="empty">
      <span class="empty-icon" aria-hidden="true">✦</span>
      <h2>Aucun contenu publié pour le moment</h2>
      <p>Revenez bientôt pour découvrir les nouveautés.</p>
    </div>
  </section>
<?php else: ?>
  <section class="tourism-content-grid">
    <?php foreach ($items as $item):
      $title = (string)($item['titre'] ?? $item['nom'] ?? '');
      $image = (string)($item['image_url'] ?? '');
      $tag   = (string)($item['categorie'] ?? $item['type'] ?? $contentLabels[$contentType]);
    ?>
      <article class="content-card">
        <div class="content-card-media">
          <?php if ($image !== ''): ?>
            <img src="<?= client_h($image) ?>" alt="" loading="lazy">
          <?php else: ?>
            <div class="media-placeholder" aria-hidden="true">
              <?= client_h(mb_substr($title, 0, 1) ?: '★') ?>
            </div>
          <?php endif; ?>
          <span class="content-tag"><?= client_h($tag) ?></span>
        </div>
        <div class="content-card-body">
          <h2 class="content-card-title"><?= client_h($title) ?></h2>
          <?php if ($contentType === 'promotions'): ?>
            <?php if (!empty($item['reduction'])): ?>
              <p class="content-highlight"><?= client_h($item['reduction']) ?></p>
            <?php endif; ?>
            <p class="content-meta">
              <span class="meta-icon" aria-hidden="true">📅</span>
              Du <?= client_h(client_format_date($item['date_debut'] ?? null)) ?>
              au <?= client_h(client_format_date($item['date_fin'] ?? null)) ?>
            </p>
          <?php elseif ($contentType === 'hebergements'): ?>
            <p class="content-meta">
              <span class="meta-icon" aria-hidden="true">📍</span>
              <?= client_h($item['localite'] ?? '') ?>
              <span class="meta-sep">·</span>
              <?= client_h(client_money($item['prix_min'] ?? null, $item['devise'] ?? 'XOF')) ?> / nuit
            </p>
          <?php elseif ($contentType === 'activites'): ?>
            <p class="content-meta">
              <span class="meta-icon" aria-hidden="true">📍</span>
              <?= client_h($item['localite'] ?? '') ?>
              <span class="meta-sep">·</span>
              <?= client_h(client_money($item['prix'] ?? null, $item['devise'] ?? 'XOF')) ?>
            </p>
          <?php endif; ?>
          <p class="content-excerpt">
            <?= nl2br(client_h($item['resume'] ?? $item['description'] ?? $item['contenu'] ?? '')) ?>
          </p>
          <?php if ($slug === ''): ?>
            <a class="btn btn-primary" href="?page=<?= client_h($contentType) ?>&slug=<?= rawurlencode((string)$item['slug']) ?>">
              Voir
            </a>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </section>
<?php endif; ?>