-- Etapa 7 (WhatsApp): rodar uma vez no banco já existente (não apaga nada)
CREATE TABLE IF NOT EXISTS mensagens_whatsapp (
  id INT AUTO_INCREMENT PRIMARY KEY,
  telefone VARCHAR(40) NOT NULL,                 -- 'simulado' ou o celular da demonstração
  direcao ENUM('saida','entrada') NOT NULL,
  texto TEXT NOT NULL,
  consulta_id INT NULL,
  origem ENUM('twilio','simulado') NOT NULL,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS conversas_whatsapp (  -- em que ponto está a conversa com o bot
  telefone VARCHAR(40) PRIMARY KEY,
  consulta_id INT NULL,
  etapa ENUM('confirmar','motivo','horario','fim') NOT NULL DEFAULT 'confirmar',
  motivo VARCHAR(20) NULL,
  opcoes VARCHAR(255) NULL,
  atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
