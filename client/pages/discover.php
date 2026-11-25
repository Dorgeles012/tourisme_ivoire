<?php
$discoverSections = [
    ['icon' => '📰', 'title' => 'Actualités',   'subtitle' => 'Les nouveautés touristiques en Côte d’Ivoire.', 'color' => '#2E86AB', 'href' => '?page=actualites'],
    ['icon' => '🏷️', 'title' => 'Promotions',   'subtitle' => 'Les offres du moment pour préparer votre séjour.', 'color' => '#f97316', 'href' => '?page=promotions'],
    ['icon' => '🏨', 'title' => 'Hébergements', 'subtitle' => 'Trouvez où séjourner pendant votre voyage.', 'color' => '#16A085', 'href' => '?page=hebergements'],
    ['icon' => '🥾', 'title' => 'Activités',    'subtitle' => 'Découvrez les expériences à vivre sur place.', 'color' => '#27AE60', 'href' => '?page=activites'],
];
?>

<style>
  :root {
    --dash-primary: #f97316;
    --dash-primary-hover: #ea580c;
    --dash-primary-soft: rgba(249, 115, 22, 0.10);
    --dash-bg: #ffffff;
    --dash-surface: #fff8f3;
    --dash-border: #f1e4d8;
    --dash-text: #1c1410;
    --dash-muted: #8a7266;
    --dash-radius: 12px;
    --dash-radius-xl: 16px;
    --dash-shadow: 0 2px 10px -4px rgba(234, 88, 12, 0.12);
    --dash-font: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    --font-scale: 0.85;
  }
  html, body {
    overflow-x: hidden;
    max-width: 100vw;
  }
  html { font-size: calc(1rem * var(--font-scale)); }
  *, *::before, *::after { box-sizing: border-box; }
  body {
    font-family: var(--dash-font);
    font-size: 0.8125rem;
    line-height: 1.5;
    color: var(--dash-text);
  }
  .panel {
    background: var(--dash-bg);
    border: 1px solid var(--dash-border);
    border-radius: var(--dash-radius);
    padding: 0.75rem 0.75rem 0.6rem;
    box-shadow: var(--dash-shadow);
    min-width: 0;
    max-width: 100%;
    margin-bottom: 1rem;
  }
  .panel-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.6rem;
    margin-bottom: 0.55rem;
    padding-bottom: 0.45rem;
    border-bottom: 1px solid #f3ebe4;
  }
  .section-title {
    font-size: 0.82rem;
    font-weight: 700;
    color: var(--dash-text);
    margin: 0;
  }
  .text-link {
    font-size: 0.65rem;
    font-weight: 600;
    color: var(--dash-primary);
    text-decoration: none;
    transition: color 0.15s ease;
    white-space: nowrap;
  }
  .text-link:hover { color: var(--dash-primary-hover); }
  .feature-showcase {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 0.5rem;
  }
  .feature-card-modern {
    display: flex;
    align-items: center;
    gap: 0.6rem;
    padding: 0.6rem 0.7rem;
    background: var(--dash-bg);
    border: 1px solid var(--dash-border);
    border-radius: var(--dash-radius);
    text-decoration: none;
    color: inherit;
    transition: transform 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
    box-shadow: 0 1px 4px -2px rgba(0, 0, 0, 0.04);
    min-width: 0;
  }
  .feature-card-modern:hover {
    transform: translateY(-1px);
    border-color: color-mix(in srgb, var(--feature-color) 30%, var(--dash-border));
    box-shadow: 0 4px 12px -4px color-mix(in srgb, var(--feature-color) 22%, transparent);
  }
  .feature-icon-wrapper {
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
    background: linear-gradient(135deg, color-mix(in srgb, var(--feature-color) 20%, transparent), color-mix(in srgb, var(--feature-color) 6%, transparent));
    border-radius: 10px;
  }
  .feature-icon { font-size: 0.95rem; line-height: 1; }
  .feature-text {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 0.1rem;
  }
  .feature-title {
    font-size: 0.75rem;
    font-weight: 800;
    color: var(--dash-text);
    letter-spacing: -0.1px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }
  .feature-subtitle {
    font-size: 0.63rem;
    color: var(--dash-muted);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }
  .feature-chevron {
    flex-shrink: 0;
    font-size: 1.1rem;
    font-weight: 300;
    color: rgba(28, 20, 16, 0.3);
    line-height: 1;
  }
  @media (max-width: 768px) {
    .feature-showcase { grid-template-columns: 1fr; }
  }
  @media (max-width: 520px) {
    .panel { padding: 0.65rem 0.65rem 0.55rem; }
  }
  @media (prefers-reduced-motion: reduce) {
    .feature-card-modern { transition: none !important; }
  }
</style>

<section class="panel">
  <header class="panel-head">
    <h2 class="section-title">À découvrir</h2>
  </header>
  <div class="feature-showcase">
    <?php foreach ($discoverSections as $section): ?>
      <a class="feature-card-modern"
         href="<?= client_h($section['href']) ?>"
         style="--feature-color: <?= client_h($section['color']) ?>">
        <div class="feature-icon-wrapper">
          <span class="feature-icon" aria-hidden="true"><?= $section['icon'] ?></span>
        </div>
        <div class="feature-text">
          <span class="feature-title"><?= client_h($section['title']) ?></span>
          <span class="feature-subtitle"><?= client_h($section['subtitle']) ?></span>
        </div>
        <span class="feature-chevron" aria-hidden="true">›</span>
      </a>
    <?php endforeach; ?>
  </div>
</section>