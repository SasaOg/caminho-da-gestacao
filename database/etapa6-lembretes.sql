-- Etapa 6: rodar uma vez no banco já existente (não apaga nada)
CREATE TABLE IF NOT EXISTS configuracoes (
  chave VARCHAR(60) PRIMARY KEY,
  valor VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE lembretes
  ADD COLUMN status ENUM('enviado','falhou','simulado') NOT NULL DEFAULT 'enviado' AFTER enviado_em,
  ADD COLUMN destino VARCHAR(120) NULL AFTER status;
