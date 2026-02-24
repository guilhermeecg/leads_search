-- migrate_v2.sql
-- Migração do schema v1 → v2
-- Execute UMA VEZ em bancos existentes (novos já pegam o schema.sql completo).
-- Seguro para rodar múltiplas vezes: cada ALTER usa IF NOT EXISTS.

-- 1. Novos campos de WhatsApp
ALTER TABLE leads
  ADD COLUMN IF NOT EXISTS whatsapp_status      ENUM('unknown','valid','invalid') NOT NULL DEFAULT 'unknown' AFTER tem_whatsapp,
  ADD COLUMN IF NOT EXISTS whatsapp_checked_at  DATETIME NULL                                                AFTER whatsapp_status;

-- 2. Bairro
ALTER TABLE leads
  ADD COLUMN IF NOT EXISTS bairro VARCHAR(150) NULL AFTER cidade;

-- 3. Coordenadas
ALTER TABLE leads
  ADD COLUMN IF NOT EXISTS latitude  DECIMAL(10,7) NULL AFTER reviews,
  ADD COLUMN IF NOT EXISTS longitude DECIMAL(10,7) NULL AFTER latitude;

-- 4. Dados de CNPJ
ALTER TABLE leads
  ADD COLUMN IF NOT EXISTS cnpj                     CHAR(14)      NULL AFTER longitude,
  ADD COLUMN IF NOT EXISTS cnpj_razao_social        VARCHAR(255)  NULL AFTER cnpj,
  ADD COLUMN IF NOT EXISTS cnpj_nome_fantasia       VARCHAR(255)  NULL AFTER cnpj_razao_social,
  ADD COLUMN IF NOT EXISTS cnpj_situacao            VARCHAR(50)   NULL AFTER cnpj_nome_fantasia,
  ADD COLUMN IF NOT EXISTS cnpj_abertura            DATE          NULL AFTER cnpj_situacao,
  ADD COLUMN IF NOT EXISTS cnpj_atividade_principal VARCHAR(255)  NULL AFTER cnpj_abertura;

-- 5. Novos índices (ignora erro se já existirem)
CREATE INDEX IF NOT EXISTS idx_leads_localidade ON leads (estado, cidade, bairro);
CREATE INDEX IF NOT EXISTS idx_leads_qualidade  ON leads (qualidade, tem_whatsapp);
CREATE INDEX IF NOT EXISTS idx_leads_cnpj       ON leads (cnpj);

-- 6. Retroativamente preenche whatsapp_status baseado em tem_whatsapp já salvo
UPDATE leads
SET whatsapp_status = CASE
  WHEN tem_whatsapp = 1 THEN 'valid'
  WHEN tem_whatsapp = 0 THEN 'invalid'
  ELSE 'unknown'
END
WHERE whatsapp_status = 'unknown';
