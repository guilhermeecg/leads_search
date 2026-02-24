# Comandos Úteis — Leads Search

## Serviços Docker

```bash
# Subir tudo
docker compose up -d

# Parar tudo
docker compose down

# Reiniciar um serviço específico (ex: após mudar .env)
docker compose restart n8n
docker compose restart php

# Ver logs em tempo real
docker compose logs -f n8n
docker compose logs -f db
docker compose logs -f php

# Rebuild do container PHP (após mudar Dockerfile ou código)
docker compose up -d --build php
```

---

## Banco de Dados

### Acessar o MySQL
```bash
docker exec -it leads_db mysql -u leads -pleads leads
```

### Resetar banco (APAGA TUDO e recria do schema)
```bash
docker compose down
docker volume rm leads_search_db_data
docker compose up -d
```
> O volume `leads_search_db_data` pode ter prefixo diferente dependendo do nome da pasta.
> Confirme com: `docker volume ls | grep leads`

### Criar o schema no Docker
```bash
docker exec -i leads_db mysql -u leads -pleads leads < sql/schema.sql
```

### Exportar leads para SQL (dump)
```bash
docker exec leads_db mysqldump -u leads -pleads leads leads > backup_leads_$(date +%Y%m%d).sql
```

### Exportar leads para CSV
```bash
docker exec leads_db mysql -u leads -pleads -e \
  "SELECT id,nome,telefone,email,site,endereco,bairro,cidade,estado,categoria,rating,reviews,qualidade,observacoes,url_maps FROM leads ORDER BY qualidade DESC, rating DESC" \
  --batch --silent leads | sed 's/\t/;/g' > leads_export_$(date +%Y%m%d).csv
```

---

## Queries úteis no banco

### Contar leads por qualidade
```sql
SELECT qualidade, COUNT(*) as total FROM leads GROUP BY qualidade;
```

### Contar leads por cidade/bairro
```sql
SELECT cidade, bairro, COUNT(*) as total FROM leads GROUP BY cidade, bairro ORDER BY total DESC;
```

### Ver os melhores leads (alta qualidade com WhatsApp)
```sql
SELECT nome, telefone, bairro, cidade, rating, reviews, qualidade, observacoes
FROM leads
WHERE qualidade = 'alta'
ORDER BY rating DESC, reviews DESC;
```

### Ver todos os leads ordenados por qualidade
```sql
SELECT nome, telefone, categoria, bairro, rating, reviews, qualidade, site
FROM leads
ORDER BY
  FIELD(qualidade, 'alta', 'media', 'baixa'),
  rating DESC;
```

### Verificar duplicatas por nome
```sql
SELECT nome, COUNT(*) as qtd FROM leads GROUP BY nome HAVING qtd > 1 ORDER BY qtd DESC;
```

### Leads sem telefone
```sql
SELECT nome, bairro, cidade, url_maps FROM leads WHERE telefone IS NULL;
```

### Leads com WhatsApp
```sql
SELECT nome, telefone, bairro, qualidade FROM leads WHERE tem_whatsapp = 1 ORDER BY qualidade;
```

---

## Migrar banco existente (sem resetar)

### Remover coluna nome_normalizado (se ainda existir)
```sql
ALTER TABLE leads DROP COLUMN nome_normalizado;
DROP INDEX idx_leads_nome_norm ON leads;
CREATE INDEX idx_leads_nome ON leads (nome);
```

### Limpar todos os leads (manter estrutura)
```sql
TRUNCATE TABLE leads;
```

---

## Variáveis de ambiente (.env)

| Variável | Descrição |
|---|---|
| `SERPAPI_API_KEY` | Chave da SerpAPI (busca Google Maps) |
| `OPENAI_API_KEY` | Chave da OpenAI (classificação IA) |
| `CIDADES_JSON` | JSON com cidades/bairros a varrer |
| `MAX_PAGINAS` | Páginas por busca (20 resultados cada) |
| `ENABLE_CNPJ_LOOKUP` | `true` para buscar CNPJ (gasta créditos SerpAPI) |
| `ENABLE_AI_FILTER` | `true` para filtrar por segmento via IA |

### Exemplo CIDADES_JSON

**Cidade inteira (sem bairro):**
```
CIDADES_JSON='[{"cidade":"Palhoça","estado":"SC","bairros":[null]}]'
```

**Bairros específicos:**
```
CIDADES_JSON='[{"cidade":"Palhoça","estado":"SC","bairros":["Centro","Pedra Branca","Aririu"]}]'
```

**Múltiplas cidades:**
```
CIDADES_JSON='[{"cidade":"Palhoça","estado":"SC","bairros":[null]},{"cidade":"São José","estado":"SC","bairros":[null]}]'
```

Após mudar o `.env`, reiniciar o n8n:
```bash
docker compose restart n8n
```

---

## n8n

- Interface: http://localhost:5678
- Para importar workflow: Menu → Workflows → Import from file → seleciona `workflow.json`
- Sempre reimportar após mudar o `workflow.json`

---

## Backend PHP (visualização/exportação)

- Interface: http://localhost:8080
- Exportar CSV direto pelo browser: http://localhost:8080/export.php
