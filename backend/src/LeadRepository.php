<?php
// backend/src/LeadRepository.php
require_once __DIR__ . '/db.php';

class LeadRepository
{
    public static function findAll(array $filters = []): array
    {
        $pdo = get_pdo();
        $sql = "SELECT * FROM leads WHERE 1=1";
        $params = [];

        if (!empty($filters['cidade'])) {
            $sql .= " AND cidade = :cidade";
            $params[':cidade'] = $filters['cidade'];
        }

        if (!empty($filters['qualidade'])) {
            $sql .= " AND qualidade = :qualidade";
            $params[':qualidade'] = $filters['qualidade'];
        }

        if (!empty($filters['busca'])) {
            $sql .= " AND (nome LIKE :busca OR endereco LIKE :busca)";
            $params[':busca'] = '%' . $filters['busca'] . '%';
        }

        $sql .= " ORDER BY qualidade DESC, rating DESC, reviews DESC, nome ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}