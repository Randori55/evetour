<?php
require __DIR__.'/../includes/functions.php';
admin_required();
ensure_news_table();
$counts=[];
foreach(['tours','reviews','news'] as $table)$counts[$table]=(int)$pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Dashboard | EVE Admin</title><link rel="stylesheet" href="admin.css"></head>
<body>
<header class="top"><div class="wrap"><b><?=e(setting('site_name'))?> <span style="color:#7ed2b8">/</span> Admin</b><a href="logout.php">Sign out</a></div></header>
<div class="wrap layout">
  <aside class="side" aria-label="Admin navigation"><a href="index.php" aria-current="page">Overview</a><a href="about.php">Homepage hero</a><a href="tours.php">Tours</a><a href="reviews.php">Reviews</a><a href="news.php">News</a><a href="settings.php">Settings</a><a href="../" target="_blank" rel="noopener">Open website ↗</a></aside>
  <main>
    <section class="card"><p style="margin:0 0 7px;color:#116b68;font-size:10px;font-weight:800;letter-spacing:.16em;text-transform:uppercase">Workspace</p><h1>Content overview</h1><p>Update your tours, homepage imagery and guest reviews from one place.</p></section>
    <section class="grid" aria-label="Content sections">
      <article class="card"><p style="margin:0;color:#718087;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.1em">Experiences</p><h2 style="font-size:34px;margin:12px 0 4px"><?=e($counts['tours'])?></h2><p style="margin:0 0 18px">Tours currently listed</p><a class="button" href="tours.php">Manage tours →</a></article>
      <article class="card"><p style="margin:0;color:#718087;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.1em">Guest stories</p><h2 style="font-size:34px;margin:12px 0 4px"><?=e($counts['reviews'])?></h2><p style="margin:0 0 18px">Reviews and gallery images</p><a class="button" href="reviews.php">Manage reviews →</a></article>
      <article class="card"><p style="margin:0;color:#718087;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.1em">Updates</p><h2 style="font-size:34px;margin:12px 0 4px"><?=e($counts['news'])?></h2><p style="margin:0 0 18px">Bilingual news and images</p><a class="button" href="news.php">Manage news →</a></article>
      <article class="card"><p style="margin:0;color:#718087;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.1em">Homepage</p><h2 style="font-size:24px;margin:14px 0 4px">Hero & images</h2><p style="margin:0 0 18px">Edit the opening message and hero gallery</p><a class="button" href="about.php">Edit homepage →</a></article>
    </section>
  </main>
</div>
</body></html>
