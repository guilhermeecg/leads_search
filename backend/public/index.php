<?php
require_once __DIR__ . '/../src/LeadRepository.php';

function h($str): string {
    return htmlspecialchars((string) $str, ENT_QUOTES, 'UTF-8');
}
function fmt_phone($phone): string {
    $d = preg_replace('/\D/', '', (string) $phone);
    if (strlen($d) === 13 && str_starts_with($d, '55'))
        return '+55 (' . substr($d,2,2) . ') ' . substr($d,4,5) . '-' . substr($d,9);
    if (strlen($d) === 11)
        return '(' . substr($d,0,2) . ') ' . substr($d,2,5) . '-' . substr($d,7);
    return $phone;
}
function fmt_cnpj($c): string {
    $d = preg_replace('/\D/', '', (string) $c);
    if (strlen($d) !== 14) return $c;
    return substr($d,0,2).'.'.substr($d,2,3).'.'.substr($d,5,3).'/'.substr($d,8,4).'-'.substr($d,12,2);
}
function render_stars(float $r): string {
    $out = '<span class="stars">';
    for ($i = 1; $i <= 5; $i++) {
        if ($r >= $i)          $out .= '<span class="s-on">★</span>';
        elseif ($r >= $i-.5)   $out .= '<span class="s-half">★</span>';
        else                   $out .= '<span class="s-off">★</span>';
    }
    return $out . '</span>';
}

// ── Quick-filter shortcuts ─────────────────────────────────────────────────
$ql = $_GET['ql'] ?? '';

// ── Filtros ────────────────────────────────────────────────────────────────
$estado     = trim($_GET['estado']     ?? '');
$cidade     = trim($_GET['cidade']     ?? '');
$bairro     = trim($_GET['bairro']     ?? '');
$busca      = trim($_GET['busca']      ?? '');
$qualidade  = (array) ($_GET['qualidade'] ?? []);
$temZap     = (isset($_GET['tem_whatsapp']) && $_GET['tem_whatsapp'] !== '') ? (int)$_GET['tem_whatsapp'] : null;
$ratingMin  = (isset($_GET['rating_min'])  && $_GET['rating_min']  !== '') ? (float)$_GET['rating_min']  : null;
$reviewsMin = (isset($_GET['reviews_min']) && $_GET['reviews_min'] !== '') ? (int)$_GET['reviews_min']   : null;
$ordenar    = $_GET['ordenar']  ?? '';
$cnpj       = $_GET['cnpj']     ?? '';
$page       = max(1, (int)($_GET['page']   ?? 1));
$perPage    = (int)($_GET['per_page'] ?? 40);

// Aplicar quick-filters
if ($ql === 'hot')  { $qualidade = ['alta']; $temZap = 1; }
if ($ql === 'alta') { $qualidade = ['alta']; }
if ($ql === 'wpp')  { $temZap = 1; }

$filters = [
    'estado'       => $estado    ?: null,
    'cidade'       => $cidade    ?: null,
    'bairro'       => $bairro    ?: null,
    'busca'        => $busca     ?: null,
    'qualidade'    => $qualidade ?: null,
    'tem_whatsapp' => $temZap === null ? null : (bool)$temZap,
    'rating_min'   => $ratingMin  ?: null,
    'reviews_min'  => $reviewsMin ?: null,
    'ordenar'      => $ordenar   ?: null,
    'cnpj'         => $cnpj      ?: null,
];

$result  = LeadRepository::search($filters, $page, $perPage);
$leads   = $result['items'];
$total   = $result['total'];
$pages   = $result['pages'];
$stats   = LeadRepository::getStats();
$cidades = LeadRepository::distinct('cidade');

$hasFilters = !empty(array_filter($filters, fn($v) => $v !== null && $v !== [] && $v !== ''));

function build_query(array $overrides = []): string {
    $base = $_GET;
    unset($base['ql']);
    $merged = array_merge($base, $overrides);
    return http_build_query(array_filter($merged, fn($v) => $v !== '' && $v !== null));
}
function page_range(int $current, int $total): array {
    if ($total <= 1) return [];
    $pages = array_unique(array_filter([
        1, 2, $current-2, $current-1, $current, $current+1, $current+2, $total-1, $total
    ], fn($p) => $p >= 1 && $p <= $total));
    sort($pages);
    return $pages;
}

$t = $stats['total'] ?: 1;
$pctAlta  = round(($stats['alta']  / $t) * 100);
$pctMedia = round(($stats['media'] / $t) * 100);
$pctBaixa = round(($stats['baixa'] / $t) * 100);
?>
<!doctype html>
<html lang="pt-br">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Pipeline de Leads · Vidraçarias &amp; Serralherias</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg:           #f1f5f9;
      --surface:      #ffffff;
      --surface2:     #f8fafc;
      --border:       #e2e8f0;
      --border-focus: #6366f1;
      --text:         #0f172a;
      --text-2:       #475569;
      --text-3:       #94a3b8;
      --primary:      #6366f1;
      --primary-dk:   #4f46e5;
      --primary-bg:   #eef2ff;
      --alta:         #059669;
      --alta-bg:      #ecfdf5;
      --alta-bd:      #6ee7b7;
      --media:        #d97706;
      --media-bg:     #fffbeb;
      --media-bd:     #fcd34d;
      --baixa:        #dc2626;
      --baixa-bg:     #fef2f2;
      --baixa-bd:     #fca5a5;
      --wpp:          #16a34a;
      --wpp-bg:       #dcfce7;
      --hot:          #f59e0b;
      --r: 14px;
      --shadow-sm: 0 1px 3px rgba(0,0,0,.07), 0 0 0 1px rgba(0,0,0,.04);
      --shadow:    0 4px 16px rgba(0,0,0,.08);
    }
    *, *::before, *::after { box-sizing: border-box; }
    body {
      margin: 0;
      font-family: 'Inter', system-ui, sans-serif;
      background: var(--bg);
      color: var(--text);
      font-size: 14px;
      line-height: 1.5;
    }
    a { color: inherit; text-decoration: none; }

    /* ── Shell ── */
    .shell { max-width: 1360px; margin: 0 auto; padding: 28px 20px 64px; }

    /* ── Hero header ── */
    .hero {
      background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
      border-radius: 20px;
      padding: 28px 32px 24px;
      color: #fff;
      box-shadow: 0 8px 32px rgba(99,102,241,.28);
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      gap: 20px;
      flex-wrap: wrap;
    }
    .hero-left { flex: 1; min-width: 220px; }
    .hero-eyebrow { font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .14em; opacity: .7; margin-bottom: 6px; }
    .hero-title { font-size: 26px; font-weight: 700; letter-spacing: -.03em; margin: 0 0 6px; }
    .hero-sub { font-size: 13px; opacity: .75; }
    .hero-sub strong { opacity: 1; font-weight: 600; }
    .hero-actions { display: flex; gap: 8px; align-items: flex-start; flex-shrink: 0; }

    /* ── Buttons ── */
    .btn {
      border: none; cursor: pointer; border-radius: 10px; padding: 9px 16px;
      font-family: inherit; font-weight: 600; font-size: 13px; line-height: 1;
      display: inline-flex; align-items: center; gap: 6px;
      transition: opacity 100ms, transform 80ms; white-space: nowrap;
    }
    .btn:hover { opacity: .88; transform: translateY(-1px); }
    .btn-white  { background: rgba(255,255,255,.18); color: #fff; backdrop-filter: blur(4px); border: 1px solid rgba(255,255,255,.25); }
    .btn-white:hover { background: rgba(255,255,255,.28); opacity: 1; }
    .btn-primary { background: var(--primary-dk); color: #fff; box-shadow: 0 4px 12px rgba(79,70,229,.3); }
    .btn-ghost   { background: transparent; color: var(--text-2); border: 1px solid var(--border); }
    .btn-ghost:hover { border-color: #cbd5e1; color: var(--text); }

    /* ── KPI cards ── */
    .kpis {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(170px, 1fr));
      gap: 12px;
      margin-top: 16px;
    }
    .kpi {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--r);
      padding: 18px 20px 16px;
      box-shadow: var(--shadow-sm);
      position: relative;
      overflow: hidden;
    }
    .kpi::before {
      content: '';
      position: absolute;
      top: 0; left: 0; right: 0;
      height: 3px;
      background: var(--kpi-color, var(--primary));
      border-radius: var(--r) var(--r) 0 0;
    }
    .kpi-icon { font-size: 20px; margin-bottom: 8px; line-height: 1; }
    .kpi-value { font-size: 28px; font-weight: 700; letter-spacing: -.03em; color: var(--text); line-height: 1; }
    .kpi-value .pct { font-size: 13px; font-weight: 500; color: var(--text-3); margin-left: 4px; }
    .kpi-label { font-size: 12px; color: var(--text-2); margin-top: 4px; font-weight: 500; }
    .kpi-hot  { --kpi-color: var(--hot); }
    .kpi-alta { --kpi-color: var(--alta); }
    .kpi-wpp  { --kpi-color: var(--wpp); }
    .kpi-fone { --kpi-color: #3b82f6; }
    .kpi-star { --kpi-color: #f59e0b; }
    .kpi-geo  { --kpi-color: #8b5cf6; }

    /* ── Quality bar ── */
    .qual-section {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--r);
      padding: 16px 20px;
      margin-top: 12px;
      box-shadow: var(--shadow-sm);
      display: flex;
      align-items: center;
      gap: 20px;
      flex-wrap: wrap;
    }
    .qual-label { font-size: 12px; font-weight: 600; color: var(--text-2); text-transform: uppercase; letter-spacing: .08em; flex-shrink: 0; }
    .qual-bar { flex: 1; min-width: 200px; height: 10px; border-radius: 99px; background: var(--bg); overflow: hidden; display: flex; }
    .qseg { height: 100%; transition: width .4s; }
    .qseg-a { background: var(--alta); }
    .qseg-m { background: var(--media); }
    .qseg-b { background: var(--baixa); }
    .qual-legend { display: flex; gap: 16px; flex-wrap: wrap; }
    .ql-item { display: flex; align-items: center; gap: 5px; font-size: 12px; color: var(--text-2); }
    .ql-dot { width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0; }

    /* ── Quick filters ── */
    .quick-filters { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 16px; }
    .qf-chip {
      border: 1.5px solid var(--border);
      background: var(--surface);
      border-radius: 99px;
      padding: 6px 14px;
      font-size: 12px;
      font-weight: 600;
      cursor: pointer;
      color: var(--text-2);
      transition: all 100ms;
      white-space: nowrap;
      box-shadow: var(--shadow-sm);
    }
    .qf-chip:hover { border-color: var(--primary); color: var(--primary); }
    .qf-chip.active { background: var(--primary-bg); border-color: var(--primary); color: var(--primary-dk); }

    /* ── Filter panel ── */
    .filter-panel {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--r);
      padding: 16px 20px;
      margin-top: 12px;
      box-shadow: var(--shadow-sm);
    }
    .filter-grid {
      display: grid;
      grid-template-columns: 2fr repeat(auto-fill, minmax(140px, 1fr));
      gap: 10px;
      align-items: end;
    }
    .field { display: flex; flex-direction: column; gap: 4px; }
    .field label { font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .07em; color: var(--text-3); }
    .field input, .field select {
      background: var(--surface2);
      border: 1.5px solid var(--border);
      border-radius: 9px;
      padding: 8px 11px;
      color: var(--text);
      font-family: inherit;
      font-size: 13px;
      outline: none;
      width: 100%;
      transition: border-color 100ms, box-shadow 100ms;
    }
    .field input:focus, .field select:focus {
      border-color: var(--border-focus);
      box-shadow: 0 0 0 3px rgba(99,102,241,.1);
      background: var(--surface);
    }
    .qual-chips { display: flex; gap: 6px; flex-wrap: wrap; }
    .qchip {
      display: inline-flex; align-items: center; gap: 4px;
      border: 1.5px solid var(--border);
      background: var(--surface2);
      border-radius: 8px;
      padding: 6px 10px;
      font-size: 12px; font-weight: 600;
      cursor: pointer; transition: all 100ms; user-select: none;
    }
    .qchip input { display: none; }
    .qchip:has(input:checked).q-alta  { border-color: var(--alta);  background: var(--alta-bg);  color: var(--alta); }
    .qchip:has(input:checked).q-media { border-color: var(--media); background: var(--media-bg); color: var(--media); }
    .qchip:has(input:checked).q-baixa { border-color: var(--baixa); background: var(--baixa-bg); color: var(--baixa); }
    .qchip:not(:has(input:checked)) { color: var(--text-2); }
    .filter-footer { margin-top: 10px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; }
    .result-count { font-size: 13px; color: var(--text-2); }
    .result-count strong { color: var(--text); font-weight: 700; }
    .filter-actions { display: flex; gap: 8px; }

    /* ── Cards ── */
    .grid {
      margin-top: 16px;
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(330px, 1fr));
      gap: 14px;
    }
    .card {
      background: var(--surface);
      border: 1.5px solid var(--border);
      border-radius: var(--r);
      padding: 0;
      display: flex;
      flex-direction: column;
      box-shadow: var(--shadow-sm);
      transition: box-shadow 150ms, border-color 150ms;
      overflow: hidden;
    }
    .card:hover { box-shadow: var(--shadow); border-color: #cbd5e1; }
    .card-accent { height: 4px; border-radius: 0; }
    .card-accent-alta  { background: var(--alta); }
    .card-accent-media { background: var(--media); }
    .card-accent-baixa { background: var(--baixa); }
    .card-accent-none  { background: #e2e8f0; }
    .card-body { padding: 16px; display: flex; flex-direction: column; gap: 10px; flex: 1; }
    .card-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; }
    .card-name { font-size: 15px; font-weight: 700; line-height: 1.3; color: var(--text); }
    .card-loc  { font-size: 12px; color: var(--text-3); margin-top: 3px; }
    .card-cat  { font-size: 11px; color: var(--text-3); }
    .badges { display: flex; gap: 5px; flex-wrap: wrap; flex-shrink: 0; }
    .badge {
      border-radius: 99px; padding: 3px 9px;
      font-size: 11px; font-weight: 700; letter-spacing: .03em; white-space: nowrap;
    }
    .b-alta  { background: var(--alta-bg);  color: var(--alta);  border: 1px solid var(--alta-bd); }
    .b-media { background: var(--media-bg); color: var(--media); border: 1px solid var(--media-bd); }
    .b-baixa { background: var(--baixa-bg); color: var(--baixa); border: 1px solid var(--baixa-bd); }
    .b-wpp   { background: var(--wpp-bg);   color: var(--wpp);   border: 1px solid #86efac; }
    .b-hot   { background: #fff7ed; color: #c2410c; border: 1px solid #fed7aa; }
    .b-cnpj  { background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe; }
    .card-rating { display: flex; align-items: center; gap: 8px; }
    .stars { font-size: 13px; }
    .s-on   { color: #f59e0b; }
    .s-half { color: #f59e0b; opacity: .5; }
    .s-off  { color: #e2e8f0; }
    .rating-val { font-size: 13px; font-weight: 700; color: var(--text); }
    .rating-cnt { font-size: 12px; color: var(--text-3); }
    .card-addr { font-size: 12px; color: var(--text-2); }
    .card-obs {
      font-size: 12px; color: var(--text-2); font-style: italic;
      border-left: 2px solid #e2e8f0; padding-left: 10px; line-height: 1.4;
    }
    .card-cnpj { font-size: 12px; color: var(--text-2); }
    .card-cnpj strong { color: #2563eb; font-weight: 600; }
    .cnpj-status-ativa { color: var(--alta); font-size: 11px; font-weight: 700; margin-left: 4px; }
    .cnpj-status-other { color: var(--baixa); font-size: 11px; font-weight: 700; margin-left: 4px; }

    /* ── Action buttons ── */
    .card-actions { display: flex; gap: 6px; flex-wrap: wrap; padding-top: 2px; }
    .act {
      border-radius: 8px; padding: 7px 12px;
      font-family: inherit; font-weight: 600; font-size: 12px;
      display: inline-flex; align-items: center; gap: 5px;
      cursor: pointer; transition: all 100ms; white-space: nowrap;
      border: 1.5px solid var(--border); background: var(--surface2); color: var(--text-2);
    }
    .act:hover { border-color: #94a3b8; color: var(--text); background: var(--surface); }
    .act-wpp {
      background: var(--wpp-bg); border-color: #86efac; color: var(--wpp);
      flex: 1; justify-content: center;
    }
    .act-wpp:hover { background: #bbf7d0; border-color: var(--wpp); color: #15803d; }
    .act-phone { border-color: #bfdbfe; background: #eff6ff; color: #2563eb; }
    .act-phone:hover { background: #dbeafe; border-color: #93c5fd; }

    /* ── Empty ── */
    .empty { text-align: center; padding: 80px 20px; color: var(--text-3); }
    .empty-icon { font-size: 40px; margin-bottom: 12px; }
    .empty p { font-size: 15px; margin: 0 0 8px; color: var(--text-2); }
    .empty a { color: var(--primary); font-weight: 600; }

    /* ── Pagination ── */
    .paging { margin-top: 24px; display: flex; align-items: center; justify-content: center; gap: 4px; flex-wrap: wrap; }
    .paging a, .paging span {
      display: inline-flex; align-items: center; justify-content: center;
      min-width: 36px; height: 36px; padding: 0 8px;
      border: 1.5px solid var(--border); border-radius: 9px;
      font-size: 13px; font-weight: 500; color: var(--text-2);
      transition: all 100ms; background: var(--surface);
    }
    .paging a:hover { border-color: var(--primary); color: var(--primary); background: var(--primary-bg); }
    .paging a.active { border-color: var(--primary); background: var(--primary); color: #fff; font-weight: 700; }
    .paging span.dots { border-color: transparent; background: transparent; cursor: default; }

    @media (max-width: 640px) {
      .hero { padding: 20px; }
      .hero-title { font-size: 20px; }
      .filter-grid { grid-template-columns: 1fr 1fr; }
      .kpis { grid-template-columns: repeat(3, 1fr); }
      .kpi-value { font-size: 22px; }
    }
  </style>
</head>
<body>
<div class="shell">

  <!-- ── Hero ─────────────────────────────────────────────────────────── -->
  <div class="hero">
    <div class="hero-left">
      <div class="hero-eyebrow">Pipeline Comercial</div>
      <h1 class="hero-title">Vidraçarias &amp; Serralherias</h1>
      <div class="hero-sub">
        <strong><?= h($total) ?></strong> leads encontrados
        <?php if ($stats['total'] && $stats['total'] !== $total): ?>
          · <strong><?= h($stats['total']) ?></strong> no banco total
        <?php endif; ?>
        <?php if (!empty($cidades)): ?>
          · <?= h(implode(', ', array_slice($cidades, 0, 3))) ?><?= count($cidades) > 3 ? ' +' . (count($cidades)-3) : '' ?>
        <?php endif; ?>
      </div>
    </div>
    <div class="hero-actions">
      <?php if ($hasFilters): ?>
        <a class="btn btn-white" href="/">Limpar filtros</a>
      <?php endif; ?>
      <a class="btn btn-white" href="export.php?<?= build_query() ?>">⬇ Exportar CSV</a>
      <button class="btn btn-primary" type="submit" form="flt">Filtrar</button>
    </div>
  </div>

  <!-- ── KPIs ──────────────────────────────────────────────────────────── -->
  <?php if ($stats): ?>
  <div class="kpis">

    <div class="kpi kpi-hot">
      <div class="kpi-icon">🔥</div>
      <div class="kpi-value"><?= h($stats['hot_leads']) ?></div>
      <div class="kpi-label">Hot Leads (Alta + WPP)</div>
    </div>

    <div class="kpi kpi-alta">
      <div class="kpi-icon">⭐</div>
      <div class="kpi-value">
        <?= h($stats['alta']) ?>
        <span class="pct"><?= $pctAlta ?>%</span>
      </div>
      <div class="kpi-label">Alta Qualidade</div>
    </div>

    <div class="kpi kpi-wpp">
      <div class="kpi-icon">💬</div>
      <div class="kpi-value">
        <?= h($stats['com_whatsapp']) ?>
        <span class="pct"><?= $stats['total'] > 0 ? round(($stats['com_whatsapp']/$stats['total'])*100) : 0 ?>%</span>
      </div>
      <div class="kpi-label">Com WhatsApp</div>
    </div>

    <div class="kpi kpi-fone">
      <div class="kpi-icon">📞</div>
      <div class="kpi-value">
        <?= h($stats['com_telefone']) ?>
        <span class="pct"><?= $stats['total'] > 0 ? round(($stats['com_telefone']/$stats['total'])*100) : 0 ?>%</span>
      </div>
      <div class="kpi-label">Com Telefone</div>
    </div>

    <div class="kpi kpi-star">
      <div class="kpi-icon">★</div>
      <div class="kpi-value"><?= $stats['avg_rating'] > 0 ? number_format($stats['avg_rating'], 1) : '—' ?></div>
      <div class="kpi-label">Rating Médio</div>
    </div>

    <div class="kpi kpi-geo">
      <div class="kpi-icon">📍</div>
      <div class="kpi-value"><?= h($stats['total_bairros']) ?></div>
      <div class="kpi-label">Bairros Cobertos</div>
    </div>

  </div>

  <!-- ── Barra de qualidade ─────────────────────────────────────────────── -->
  <div class="qual-section">
    <span class="qual-label">Distribuição</span>
    <div class="qual-bar">
      <?php if ($pctAlta):  ?><div class="qseg qseg-a" style="width:<?= $pctAlta ?>%"></div><?php endif; ?>
      <?php if ($pctMedia): ?><div class="qseg qseg-m" style="width:<?= $pctMedia ?>%"></div><?php endif; ?>
      <?php if ($pctBaixa): ?><div class="qseg qseg-b" style="width:<?= $pctBaixa ?>%"></div><?php endif; ?>
    </div>
    <div class="qual-legend">
      <div class="ql-item"><div class="ql-dot" style="background:var(--alta)"></div> Alta <?= $pctAlta ?>%</div>
      <div class="ql-item"><div class="ql-dot" style="background:var(--media)"></div> Média <?= $pctMedia ?>%</div>
      <div class="ql-item"><div class="ql-dot" style="background:var(--baixa)"></div> Baixa <?= $pctBaixa ?>%</div>
    </div>
  </div>
  <?php endif; ?>

  <!-- ── Quick filters ─────────────────────────────────────────────────── -->
  <div class="quick-filters">
    <a class="qf-chip <?= $ql === 'hot'  ? 'active' : '' ?>" href="?ql=hot">🔥 Hot Leads</a>
    <a class="qf-chip <?= $ql === 'alta' ? 'active' : '' ?>" href="?ql=alta">⭐ Alta Qualidade</a>
    <a class="qf-chip <?= $ql === 'wpp'  ? 'active' : '' ?>" href="?ql=wpp">💬 Com WhatsApp</a>
    <?php foreach ($cidades as $c): ?>
      <a class="qf-chip <?= $cidade === $c && !$ql ? 'active' : '' ?>" href="?cidade=<?= urlencode($c) ?>"><?= h($c) ?></a>
    <?php endforeach; ?>
  </div>

  <!-- ── Filtros ────────────────────────────────────────────────────────── -->
  <div class="filter-panel">
    <form id="flt" method="get">
      <div class="filter-grid">
        <div class="field">
          <label>Busca</label>
          <input id="f-busca" name="busca" value="<?= h($busca) ?>" placeholder="nome, endereço, categoria…">
        </div>
        <div class="field">
          <label>Estado</label>
          <select name="estado" class="auto-submit">
            <option value="">Todos</option>
            <?php foreach (['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'] as $uf): ?>
              <option value="<?= $uf ?>" <?= $estado === $uf ? 'selected' : '' ?>><?= $uf ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label>Cidade</label>
          <?php if ($cidades): ?>
            <select name="cidade" class="auto-submit">
              <option value="">Todas</option>
              <?php foreach ($cidades as $c): ?>
                <option value="<?= h($c) ?>" <?= $cidade === $c ? 'selected' : '' ?>><?= h($c) ?></option>
              <?php endforeach; ?>
            </select>
          <?php else: ?>
            <input name="cidade" value="<?= h($cidade) ?>" placeholder="Florianópolis">
          <?php endif; ?>
        </div>
        <div class="field">
          <label>Bairro</label>
          <input name="bairro" value="<?= h($bairro) ?>" placeholder="Centro">
        </div>
        <div class="field">
          <label>Qualidade</label>
          <div class="qual-chips">
            <label class="qchip q-alta">
              <input type="checkbox" name="qualidade[]" value="alta" class="auto-submit" <?= in_array('alta', $qualidade) ? 'checked' : '' ?>> Alta
            </label>
            <label class="qchip q-media">
              <input type="checkbox" name="qualidade[]" value="media" class="auto-submit" <?= in_array('media', $qualidade) ? 'checked' : '' ?>> Média
            </label>
            <label class="qchip q-baixa">
              <input type="checkbox" name="qualidade[]" value="baixa" class="auto-submit" <?= in_array('baixa', $qualidade) ? 'checked' : '' ?>> Baixa
            </label>
          </div>
        </div>
        <div class="field">
          <label>WhatsApp</label>
          <select name="tem_whatsapp" class="auto-submit">
            <option value="">Com ou sem</option>
            <option value="1" <?= $temZap === 1 ? 'selected' : '' ?>>Com WhatsApp</option>
            <option value="0" <?= $temZap === 0 ? 'selected' : '' ?>>Sem WhatsApp</option>
          </select>
        </div>
        <div class="field">
          <label>Rating mínimo</label>
          <select name="rating_min" class="auto-submit">
            <option value="">Qualquer</option>
            <?php foreach (['3.0' => '3.0+', '4.0' => '4.0+', '4.3' => '4.3+', '4.6' => '4.6+'] as $v => $l): ?>
              <option value="<?= $v ?>" <?= (string)$ratingMin === $v ? 'selected' : '' ?>><?= $l ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label>Reviews mín.</label>
          <select name="reviews_min" class="auto-submit">
            <option value="">Qualquer</option>
            <?php foreach (['5' => '5+', '10' => '10+', '20' => '20+', '50' => '50+'] as $v => $l): ?>
              <option value="<?= $v ?>" <?= (string)$reviewsMin === $v ? 'selected' : '' ?>><?= $l ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label>Ordenar</label>
          <select name="ordenar" class="auto-submit">
            <option value="">Qualidade + Rating</option>
            <option value="recentes" <?= $ordenar === 'recentes' ? 'selected' : '' ?>>Mais recentes</option>
            <option value="rating"   <?= $ordenar === 'rating'   ? 'selected' : '' ?>>Melhor rating</option>
            <option value="reviews"  <?= $ordenar === 'reviews'  ? 'selected' : '' ?>>Mais reviews</option>
          </select>
        </div>
        <div class="field">
          <label>Por página</label>
          <select name="per_page" class="auto-submit">
            <?php foreach ([20, 40, 80, 200] as $opt): ?>
              <option value="<?= $opt ?>" <?= $perPage == $opt ? 'selected' : '' ?>><?= $opt ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <input type="hidden" name="page" value="1">

      <div class="filter-footer">
        <span class="result-count">
          Mostrando <strong><?= h(count($leads)) ?></strong> de <strong><?= h($total) ?></strong> resultados
          <?php if ($pages > 1): ?> · página <strong><?= h($page) ?>/<?= h($pages) ?></strong><?php endif; ?>
        </span>
        <div class="filter-actions">
          <?php if ($hasFilters): ?>
            <a class="btn btn-ghost" href="/">Limpar</a>
          <?php endif; ?>
          <button class="btn btn-primary" type="submit">Aplicar filtros</button>
        </div>
      </div>
    </form>
  </div>

  <!-- ── Grid de cards ─────────────────────────────────────────────────── -->
  <?php if (empty($leads)): ?>
    <div class="empty">
      <div class="empty-icon">🔍</div>
      <p>Nenhum lead encontrado<?= $hasFilters ? ' com os filtros aplicados' : '' ?>.</p>
      <?php if ($hasFilters): ?>
        <a href="/">Limpar filtros</a>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="grid">
      <?php foreach ($leads as $lead): ?>
        <?php
          $phone  = $lead['telefone'] ?? '';
          $digits = preg_replace('/\D/', '', $phone);
          $wppNum = str_starts_with($digits, '55') ? $digits : '55' . $digits;
          $q = $lead['qualidade'] ?? '';
          $isHot = ($q === 'alta' && $lead['tem_whatsapp']);
        ?>
        <div class="card">
          <div class="card-accent card-accent-<?= $q ?: 'none' ?>"></div>
          <div class="card-body">

            <!-- Nome + badges -->
            <div class="card-top">
              <div>
                <div class="card-name"><?= h($lead['nome']) ?></div>
                <?php if ($lead['bairro'] || $lead['cidade'] || $lead['estado']): ?>
                  <div class="card-loc">📍 <?= h(implode(' · ', array_filter([$lead['bairro'], $lead['cidade'], $lead['estado']]))) ?></div>
                <?php endif; ?>
                <?php if ($lead['categoria']): ?>
                  <div class="card-cat"><?= h($lead['categoria']) ?></div>
                <?php endif; ?>
              </div>
              <div class="badges">
                <?php if ($isHot): ?><span class="badge b-hot">🔥 Hot</span><?php endif; ?>
                <?php if ($q): ?><span class="badge b-<?= h($q) ?>"><?= strtoupper(h($q)) ?></span><?php endif; ?>
                <?php if ($lead['tem_whatsapp']): ?><span class="badge b-wpp">WPP</span><?php endif; ?>
                <?php if ($lead['cnpj']): ?><span class="badge b-cnpj">CNPJ</span><?php endif; ?>
              </div>
            </div>

            <!-- Rating -->
            <?php if ($lead['rating']): ?>
              <div class="card-rating">
                <?= render_stars((float)$lead['rating']) ?>
                <span class="rating-val"><?= h($lead['rating']) ?></span>
                <?php if ($lead['reviews']): ?>
                  <span class="rating-cnt">(<?= h($lead['reviews']) ?> reviews)</span>
                <?php endif; ?>
              </div>
            <?php endif; ?>

            <!-- Endereço -->
            <?php if ($lead['endereco']): ?>
              <div class="card-addr"><?= h($lead['endereco']) ?></div>
            <?php endif; ?>

            <!-- Observação IA -->
            <?php if ($lead['observacoes']): ?>
              <div class="card-obs"><?= h($lead['observacoes']) ?></div>
            <?php endif; ?>

            <!-- CNPJ -->
            <?php if ($lead['cnpj']): ?>
              <div class="card-cnpj">
                <strong><?= h(fmt_cnpj($lead['cnpj'])) ?></strong>
                <?php if ($lead['cnpj_razao_social']): ?> · <?= h($lead['cnpj_razao_social']) ?><?php endif; ?>
                <?php if ($lead['cnpj_situacao']): ?>
                  <span class="<?= $lead['cnpj_situacao'] === 'ATIVA' ? 'cnpj-status-ativa' : 'cnpj-status-other' ?>">
                    <?= h($lead['cnpj_situacao']) ?>
                  </span>
                <?php endif; ?>
              </div>
            <?php endif; ?>

            <!-- Ações -->
            <div class="card-actions">
              <?php if ($lead['tem_whatsapp'] && $phone): ?>
                <a class="act act-wpp" href="https://wa.me/<?= h($wppNum) ?>" target="_blank">💬 WhatsApp</a>
              <?php endif; ?>
              <?php if ($phone): ?>
                <a class="act act-phone" href="tel:<?= h($digits) ?>">📞 <?= h(fmt_phone($phone)) ?></a>
              <?php endif; ?>
              <?php if ($lead['site']): ?>
                <a class="act" href="<?= h($lead['site']) ?>" target="_blank">🌐 Site</a>
              <?php endif; ?>
              <?php if ($lead['url_maps']): ?>
                <a class="act" href="<?= h($lead['url_maps']) ?>" target="_blank">Maps</a>
              <?php endif; ?>
            </div>

          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- ── Paginação ────────────────────────────────────────────────────── -->
    <?php if ($pages > 1): ?>
      <?php $pageNums = page_range($page, $pages); ?>
      <div class="paging">
        <?php if ($page > 1): ?>
          <a href="?<?= build_query(['page' => $page - 1]) ?>">‹</a>
        <?php endif; ?>
        <?php $prev = 0; foreach ($pageNums as $p):
          if ($prev && $p - $prev > 1): ?><span class="dots">…</span><?php endif;
          $prev = $p; ?>
          <a class="<?= $p === $page ? 'active' : '' ?>" href="?<?= build_query(['page' => $p]) ?>"><?= $p ?></a>
        <?php endforeach; ?>
        <?php if ($page < $pages): ?>
          <a href="?<?= build_query(['page' => $page + 1]) ?>">›</a>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>

</div>

<script>
  // Auto-submit em selects e checkboxes
  document.querySelectorAll('#flt .auto-submit').forEach(el => {
    el.addEventListener('change', () => document.getElementById('flt').submit());
  });

  // Debounce em campos de texto (busca, bairro)
  let debTimer;
  document.querySelectorAll('#flt input[type=text], #flt input:not([type])').forEach(el => {
    el.addEventListener('input', () => {
      clearTimeout(debTimer);
      debTimer = setTimeout(() => document.getElementById('flt').submit(), 500);
    });
  });
</script>
</body>
</html>
