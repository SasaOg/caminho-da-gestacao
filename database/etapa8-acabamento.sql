-- Etapa 8 (acabamento): novos campos. Rode UMA vez no phpMyAdmin antes de publicar o código novo.
-- Depois, use "Restaurar demonstração" (gestão > Lembretes automáticos) para carregar as 60 pessoas gestantes.
ALTER TABLE unidades
  ADD COLUMN telefone VARCHAR(20) NULL,
  ADD COLUMN whatsapp VARCHAR(20) NULL,
  ADD COLUMN endereco VARCHAR(160) NULL,
  ADD COLUMN horario VARCHAR(120) NULL;
ALTER TABLE gestantes ADD COLUMN recebe_email_demo BOOLEAN DEFAULT FALSE AFTER aceita_contato;
ALTER TABLE lembretes MODIFY tipo ENUM('d7','d3','d0','falta') NOT NULL;
CREATE TABLE IF NOT EXISTS pedidos_retorno (
  id INT AUTO_INCREMENT PRIMARY KEY,
  gestante_id INT NOT NULL,
  canal ENUM('whatsapp','site') NOT NULL DEFAULT 'whatsapp',
  atendido BOOLEAN NOT NULL DEFAULT FALSE,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (gestante_id) REFERENCES gestantes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
