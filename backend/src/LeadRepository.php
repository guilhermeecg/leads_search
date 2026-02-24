<?php
// backend/src/LeadRepository.php
require_once __DIR__ . '/db.php';

class LeadRepository
{
    private const DEFAULT_PER_PAGE = 40;
    private const MAX_PER_PAGE = 1000;

    /**
     * Busca leads com filtros e paginação.
     *
     * @return array{items: array<int,array>, total:int, page:int, per_page:int, pages:int}
     */
    public static function search(array $filters = [], int $page = 1, int $perPage = self::DEFAULT_PER_PAGE): array
    {
        $pdo = get_pdo();

        $page = max(1, (int) $page);
        $perPage = max(1, min((int) $perPage, self::MAX_PER_PAGE));

        $conditions = ["1=1"];
        $params = [];

        if (!empty($filters['estado'])) {
            $conditions[] = "estado = :estado";
            $params[':estado'] = $filters['estado'];
        }

        if (!empty($filters['cidade'])) {
            $conditions[] = "cidade LIKE :cidade";
            $params[':cidade'] = '%' . $filters['cidade'] . '%';
        }

        if (!empty($filters['bairro'])) {
            $conditions[] = "bairro LIKE :bairro";
            $params[':bairro'] = '%' . $filters['bairro'] . '%';
        }

        if (!empty($filters['qualidade'])) {
            $qualidades = is_array($filters['qualidade']) ? $filters['qualidade'] : [$filters['qualidade']];
            $placeholders = [];
            foreach ($qualidades as $i => $q) {
                $ph = ":qualidade{$i}";
                $placeholders[] = $ph;
                $params[$ph] = $q;
            }
            if ($placeholders) {
                $conditions[] = "qualidade IN (" . implode(',', $placeholders) . ")";
            }
        }

        if (!empty($filters['busca'])) {
            $conditions[] = "(nome LIKE :busca OR endereco LIKE :busca OR categoria LIKE :busca)";
            $params[':busca'] = '%' . $filters['busca'] . '%';
        }

        if (!empty($filters['cnpj'])) {
            $conditions[] = "cnpj = :cnpj";
            $params[':cnpj'] = preg_replace('/\\D/', '', (string) $filters['cnpj']);
        }

        if (isset($filters['tem_whatsapp'])) {
            $conditions[] = "tem_whatsapp = :tem_whatsapp";
            $params[':tem_whatsapp'] = (int) (bool) $filters['tem_whatsapp'];
        }

        if (!empty($filters['rating_min'])) {
            $conditions[] = "rating >= :rating_min";
            $params[':rating_min'] = (float) $filters['rating_min'];
        }

        if (!empty($filters['reviews_min'])) {
            $conditions[] = "reviews >= :reviews_min";
            $params[':reviews_min'] = (int) $filters['reviews_min'];
        }

        $where = implode(' AND ', $conditions);

        $order = "qualidade DESC, tem_whatsapp DESC, rating DESC, reviews DESC, updated_at DESC, nome ASC";
        if (!empty($filters['ordenar'])) {
            $order = match ($filters['ordenar']) {
                'recentes' => "updated_at DESC",
                'rating'   => "rating DESC, reviews DESC",
                'reviews'  => "reviews DESC, rating DESC",
                default    => $order,
            };
        }

        $offset = ($page - 1) * $perPage;

        // total
        $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM leads WHERE {$where}");
        $stmtCount->execute($params);
        $total = (int) $stmtCount->fetchColumn();

        // dados
        $stmt = $pdo->prepare("
            SELECT *
            FROM leads
            WHERE {$where}
            ORDER BY {$order}
            LIMIT :limit OFFSET :offset
        ");
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

        $stmt->execute();

        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $pages = (int) ceil($total / $perPage);

        return [
            'items'    => $items,
            'total'    => $total,
            'page'     => $page,
            'per_page' => $perPage,
            'pages'    => $pages,
        ];
    }

    /** Compat: busca sem paginação (ex: export). */
    public static function findAll(array $filters = []): array
    {
        $first = self::search($filters, 1, self::MAX_PER_PAGE);
        $items = $first['items'];
        if ($first['total'] > $first['per_page']) {
            for ($p = 2; $p <= $first['pages']; $p++) {
                $pageData = self::search($filters, $p, self::MAX_PER_PAGE);
                $items = array_merge($items, $pageData['items']);
            }
        }
        return $items;
    }

    /** Retorna contadores globais para o painel de estatísticas. */
    public static function getStats(): array
    {
        $pdo  = get_pdo();
        $stmt = $pdo->query("
            SELECT
                COUNT(*)                                          AS total,
                SUM(qualidade = 'alta')                          AS alta,
                SUM(qualidade = 'media')                         AS media,
                SUM(qualidade = 'baixa')                         AS baixa,
                SUM(tem_whatsapp = 1)                            AS com_whatsapp,
                SUM(cnpj IS NOT NULL)                            AS com_cnpj,
                SUM(cnpj_situacao = 'ATIVA')                     AS cnpj_ativo,
                SUM(telefone IS NOT NULL)                        AS com_telefone,
                SUM(site IS NOT NULL)                            AS com_site,
                SUM(qualidade = 'alta' AND tem_whatsapp = 1)     AS hot_leads,
                COUNT(DISTINCT cidade)                           AS total_cidades,
                COUNT(DISTINCT bairro)                           AS total_bairros,
                ROUND(AVG(NULLIF(rating, 0)), 1)                 AS avg_rating
            FROM leads
        ");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) return [];
        $result = [];
        foreach ($row as $k => $v) {
            $result[$k] = ($k === 'avg_rating') ? round((float)$v, 1) : (int)$v;
        }
        return $result;
    }

    /** Lista valores distintos de uma coluna (para dropdowns dinâmicos). */
    public static function distinct(string $col): array
    {
        $allowed = ['estado', 'cidade', 'qualidade'];
        if (!in_array($col, $allowed, true)) return [];
        $pdo  = get_pdo();
        $stmt = $pdo->query("SELECT DISTINCT {$col} FROM leads WHERE {$col} IS NOT NULL ORDER BY {$col}");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
}
