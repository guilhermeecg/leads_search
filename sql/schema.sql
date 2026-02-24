CREATE TABLE leads (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  external_id VARCHAR(191) NOT NULL,        -- data_id ou data_cid do SerpAPI
  nome VARCHAR(255) NOT NULL,               -- nome normalizado (sem acentos, minúsculo) para deduplicação
  telefone VARCHAR(50) NULL,
  tem_whatsapp TINYINT(1) NULL,
  whatsapp_status ENUM('unknown','valid','invalid') NOT NULL DEFAULT 'unknown',
  whatsapp_checked_at DATETIME NULL,
  email VARCHAR(255) NULL,
  site VARCHAR(255) NULL,
  url_maps VARCHAR(500) NULL,
  endereco VARCHAR(500) NULL,
  cidade VARCHAR(150) NULL,
  bairro VARCHAR(150) NULL,
  estado VARCHAR(10) NULL,
  pais VARCHAR(10) NULL,
  categoria VARCHAR(100) NULL,
  rating DECIMAL(2,1) NULL,
  reviews INT NULL,
  latitude DECIMAL(10,7) NULL,
  longitude DECIMAL(10,7) NULL,
  cnpj CHAR(14) NULL,
  cnpj_razao_social VARCHAR(255) NULL,
  cnpj_nome_fantasia VARCHAR(255) NULL,
  cnpj_situacao VARCHAR(50) NULL,
  cnpj_abertura DATE NULL,
  cnpj_atividade_principal VARCHAR(255) NULL,
  fonte VARCHAR(50) NOT NULL DEFAULT 'serpapi_google_maps',
  qualidade ENUM('alta','media','baixa') NULL,
  observacoes VARCHAR(500) NULL,
  search_term VARCHAR(255) NULL,            -- "vidraçaria <cidade> <UF>"
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- dedupe: não processar o mesmo lugar duas vezes
CREATE UNIQUE INDEX idx_leads_external_id ON leads (external_id);
CREATE INDEX idx_leads_nome ON leads (nome);
CREATE INDEX idx_leads_localidade ON leads (estado, cidade, bairro);
CREATE INDEX idx_leads_qualidade ON leads (qualidade, tem_whatsapp);
CREATE INDEX idx_leads_cnpj ON leads (cnpj);
