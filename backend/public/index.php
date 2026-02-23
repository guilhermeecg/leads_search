<?php
require_once __DIR__ . '/../src/LeadRepository.php';

$cidade    = isset($_GET['cidade']) ? trim($_GET['cidade']) : '';
$qualidade = isset($_GET['qualidade']) ? trim($_GET['qualidade']) : '';
$busca     = isset($_GET['busca']) ? trim($_GET['busca']) : '';

$filters = [
    'cidade'    => $cidade ?: null,
    'qualidade' => $qualidade ?: null,
    'busca'     => $busca ?: null,
];

$leads = LeadRepository::findAll($filters);

function h($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="pt-br">
<head>
  <meta charset="utf-8">
  <title>Leads - Vidraçarias e Serralherias</title>
  <style>
    body { font-family: system-ui, -apple-system, sans-serif; padding: 20px; }
    table { border-collapse: collapse; width: 100%; margin-top: 15px; }
    th, td { border: 1px solid #ddd; padding: 6px 8px; font-size: 13px; }
    th { background: #f0f0f0; }
    .filters input, .filters select { margin-right: 8px; padding: 4px 6px; }
    .pill { border-radius: 999px; padding: 2px 8px; font-size: 11px; }
    .pill-alta { background: #16a34a; color: #fff; }
    .pill-media { background: #eab308; color: #111827; }
    .pill-baixa { background: #ef4444; color: #fff; }
  </style>
</head>
<body>
  <h1>Leads - Vidraçarias e Serralherias</h1>

  <form method="get" class="filters">
    <label>
      Cidade:
      <input type="text" name="cidade" value="<?= h($cidade) ?>">
    </label>
    <label>
      Qualidade:
      <select name="qualidade">
        <option value="">Todas</option>
        <option value="alta"  <?= $qualidade === 'alta'  ? 'selected' : '' ?>>Alta</option>
        <option value="media" <?= $qualidade === 'media' ? 'selected' : '' ?>>Média</option>
        <option value="baixa" <?= $qualidade === 'baixa' ? 'selected' : '' ?>>Baixa</option>
      </select>
    </label>
    <label>
      Busca:
      <input type="text" name="busca" placeholder="nome ou endereço" value="<?= h($busca) ?>">
    </label>
    <button type="submit">Filtrar</button>

    <a href="export.php?<?= http_build_query($_GET) ?>" style="margin-left: 12px;">
      Exportar para Excel (CSV)
    </a>
  </form>

  <p><?= count($leads) ?> leads encontrados.</p>

  <table>
    <thead>
      <tr>
        <th>Nome</th>
        <th>Telefone</th>
        <th>Cidade</th>
        <th>Rating</th>
        <th>Reviews</th>
        <th>Qualidade</th>
        <th>WhatsApp</th>
        <th>Site / Maps</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($leads as $lead): ?>
      <tr>
        <td><?= h($lead['nome']) ?></td>
        <td><?= h($lead['telefone']) ?></td>
        <td><?= h($lead['cidade'] . ' - ' . $lead['estado']) ?></td>
        <td><?= h($lead['rating']) ?></td>
        <td><?= h($lead['reviews']) ?></td>
        <td>
          <?php if ($lead['qualidade']): ?>
            <?php $q = $lead['qualidade']; ?>
            <span class="pill pill-<?= h($q) ?>"><?= h(strtoupper($q)) ?></span>
          <?php endif; ?>
        </td>
        <td><?= $lead['tem_whatsapp'] ? 'Sim' : '—' ?></td>
        <td>
          <?php if ($lead['site']): ?>
            <a href="<?= h($lead['site']) ?>" target="_blank">Site</a>
          <?php endif; ?>
          <?php if ($lead['url_maps']): ?>
            <?php if ($lead['site']): ?> | <?php endif; ?>
            <a href="<?= h($lead['url_maps']) ?>" target="_blank">Maps</a>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</body>
</html>