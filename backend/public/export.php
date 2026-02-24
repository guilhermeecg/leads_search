<?php
require_once __DIR__ . '/../src/LeadRepository.php';

$filters = [
    'estado'       => $_GET['estado']       ?? null,
    'cidade'       => $_GET['cidade']       ?? null,
    'bairro'       => $_GET['bairro']       ?? null,
    'busca'        => $_GET['busca']        ?? null,
    'qualidade'    => $_GET['qualidade']    ?? null,
    'tem_whatsapp' => isset($_GET['tem_whatsapp']) && $_GET['tem_whatsapp'] !== '' ? (bool) $_GET['tem_whatsapp'] : null,
    'rating_min'   => $_GET['rating_min']   ?? null,
    'reviews_min'  => $_GET['reviews_min']  ?? null,
    'cnpj'         => $_GET['cnpj']         ?? null,
];

$leads = LeadRepository::findAll($filters);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="leads.csv"');

$output = fopen('php://output', 'w');

fputcsv($output, [
    'Nome', 'Telefone', 'Tem WhatsApp', 'WhatsApp Status', 'Email', 'Site', 'URL Maps',
    'Endereço', 'Bairro', 'Cidade', 'Estado', 'País',
    'Categoria', 'Rating', 'Reviews', 'Qualidade', 'Observações', 'Fonte',
    'Latitude', 'Longitude',
    'CNPJ', 'Razão Social', 'Nome Fantasia', 'Situação', 'Abertura', 'Atividade Principal',
    'Search Term', 'Atualizado Em'
], ';');

foreach ($leads as $lead) {
    fputcsv($output, [
        $lead['nome'],
        $lead['telefone'],
        $lead['tem_whatsapp'] ? 'Sim' : 'Não',
        $lead['whatsapp_status'],
        $lead['email'],
        $lead['site'],
        $lead['url_maps'],
        $lead['endereco'],
        $lead['bairro'],
        $lead['cidade'],
        $lead['estado'],
        $lead['pais'],
        $lead['categoria'],
        $lead['rating'],
        $lead['reviews'],
        $lead['qualidade'],
        $lead['observacoes'],
        $lead['fonte'],
        $lead['latitude'],
        $lead['longitude'],
        $lead['cnpj'],
        $lead['cnpj_razao_social'],
        $lead['cnpj_nome_fantasia'],
        $lead['cnpj_situacao'],
        $lead['cnpj_abertura'],
        $lead['cnpj_atividade_principal'],
        $lead['search_term'],
        $lead['updated_at'],
    ], ';');
}

fclose($output);
exit;
