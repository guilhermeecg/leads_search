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

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="leads.csv"');

$output = fopen('php://output', 'w');

// Cabeçalho
fputcsv($output, [
    'Nome', 'Telefone', 'Tem WhatsApp', 'Email', 'Site', 'URL Maps',
    'Endereço', 'Cidade', 'Estado', 'País',
    'Categoria', 'Rating', 'Reviews', 'Qualidade', 'Observações', 'Fonte'
], ';');

// Linhas
foreach ($leads as $lead) {
    fputcsv($output, [
        $lead['nome'],
        $lead['telefone'],
        $lead['tem_whatsapp'] ? 'Sim' : 'Não',
        $lead['email'],
        $lead['site'],
        $lead['url_maps'],
        $lead['endereco'],
        $lead['cidade'],
        $lead['estado'],
        $lead['pais'],
        $lead['categoria'],
        $lead['rating'],
        $lead['reviews'],
        $lead['qualidade'],
        $lead['observacoes'],
        $lead['fonte'],
    ], ';');
}

fclose($output);
exit;