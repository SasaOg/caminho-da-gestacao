-- =====================================================================
-- Caminho da Gestação — estrutura do banco + dados FICTÍCIOS
-- Protótipo do Hackathon Tech Girls. Nenhum dado real de ninguém.
-- Como usar: phpMyAdmin > selecione o banco > aba "Importar" (ou "SQL")
--            > cole/importe este arquivo > Executar.
-- Senha de todas as contas de teste: demo1234
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS mensagens_whatsapp, conversas_whatsapp, configuracoes, acessos_log, lembretes, contatos_busca_ativa, exames, consultas, gestantes, usuarios, unidades;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Estrutura
-- ---------------------------------------------------------------------

CREATE TABLE unidades (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(120) NOT NULL,
  tipo ENUM('UBS','DSEI') NOT NULL,
  municipio VARCHAR(80) NOT NULL,
  uf CHAR(2) NOT NULL,
  regiao ENUM('Norte','Nordeste','Centro-Oeste','Sudeste','Sul') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(120) NOT NULL,
  nome_social VARCHAR(120) NULL,                 -- como a pessoa prefere ser chamada
  email VARCHAR(120) NOT NULL UNIQUE,
  senha_hash VARCHAR(255) NOT NULL,
  perfil ENUM('gestante','agente','enfermagem','gestao') NOT NULL,
  unidade_id INT NULL,                           -- equipe: unidade onde trabalha
  microarea VARCHAR(20) NULL,                    -- agente: área que acompanha
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (unidade_id) REFERENCES unidades(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE gestantes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL UNIQUE,
  unidade_id INT NOT NULL,                       -- equipe responsável (UBS ou DSEI)
  telefone VARCHAR(20),
  endereco VARCHAR(160),
  bairro VARCHAR(80),
  microarea VARCHAR(20),
  data_nascimento DATE NOT NULL,                 -- no protótipo, sempre 14 anos ou mais
  dum DATE NOT NULL,                             -- data da última menstruação
  data_primeira_consulta DATE NULL,
  raca_cor ENUM('branca','preta','parda','amarela','indigena','nao_informado') DEFAULT 'nao_informado',
  escolaridade ENUM('sem_escolaridade','fundamental','medio','superior','nao_informado') DEFAULT 'nao_informado',
  identidade_genero VARCHAR(40) NULL,            -- autodeclaração opcional
  sinal_apoio_social ENUM('nenhum','cras','bvg','cras_bvg') DEFAULT 'nenhum',
  aceita_contato BOOLEAN DEFAULT TRUE,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
  FOREIGN KEY (unidade_id) REFERENCES unidades(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE consultas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  gestante_id INT NOT NULL,
  numero TINYINT NOT NULL,                       -- 1ª, 2ª, 3ª...
  data_hora DATETIME NOT NULL,
  status ENUM('agendada','confirmada','realizada','falta','reagendada','cancelada') DEFAULT 'agendada',
  motivo_reagendamento ENUM('horario','transporte','trabalho','filhos','outros') NULL,
  atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (gestante_id) REFERENCES gestantes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE exames (
  id INT AUTO_INCREMENT PRIMARY KEY,
  gestante_id INT NOT NULL,
  nome VARCHAR(120) NOT NULL,
  semana_inicio TINYINT NOT NULL,
  semana_fim TINYINT NOT NULL,
  status ENUM('pendente','agendado','realizado') DEFAULT 'pendente',
  FOREIGN KEY (gestante_id) REFERENCES gestantes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE contatos_busca_ativa (
  id INT AUTO_INCREMENT PRIMARY KEY,
  gestante_id INT NOT NULL,
  usuario_id INT NOT NULL,                       -- profissional que fez o contato
  tipo ENUM('ligacao','visita','whatsapp') NOT NULL,
  resultado ENUM('contato_feito','nao_encontrada','reagendou') NOT NULL,
  motivo_relatado ENUM('horario','transporte','trabalho','filhos','outros') NULL,
  observacao VARCHAR(255),
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (gestante_id) REFERENCES gestantes(id),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE lembretes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  consulta_id INT NOT NULL,
  tipo ENUM('d7','d3','d0') NOT NULL,
  canal ENUM('email','whatsapp','sms_simulado') NOT NULL,
  enviado_em DATETIME NOT NULL,
  status ENUM('enviado','falhou','simulado') NOT NULL DEFAULT 'enviado',
  destino VARCHAR(120) NULL,                     -- para onde foi (e-mail ou telefone)
  UNIQUE KEY envio_unico (consulta_id, tipo, canal),
  FOREIGN KEY (consulta_id) REFERENCES consultas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS mensagens_whatsapp (
  id INT AUTO_INCREMENT PRIMARY KEY,
  telefone VARCHAR(40) NOT NULL,                 -- 'simulado' ou o celular da demonstração
  direcao ENUM('saida','entrada') NOT NULL,
  texto TEXT NOT NULL,
  consulta_id INT NULL,
  origem ENUM('twilio','simulado') NOT NULL,
  botoes TEXT NULL,                              -- botões de resposta rápida / Flow (JSON)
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

CREATE TABLE configuracoes (                     -- ajustes do protótipo (ex.: e-mail que recebe os lembretes da demo)
  chave VARCHAR(60) PRIMARY KEY,
  valor VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE acessos_log (                       -- LGPD: quem viu o quê e quando
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  gestante_id INT NULL,
  acao VARCHAR(80) NOT NULL,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Dados fictícios
-- As datas são relativas a "hoje" (CURDATE), para a demo nunca ficar velha.
-- ---------------------------------------------------------------------

INSERT INTO unidades (id, nome, tipo, municipio, uf, regiao) VALUES
(1, 'UBS Jardim das Flores (fictícia)', 'UBS',  'São Paulo', 'SP', 'Sudeste'),
(2, 'UBS Vila Esperança (fictícia)',    'UBS',  'Belém',     'PA', 'Norte'),
(3, 'Polo Base Rio Claro — DSEI Exemplo (fictício)', 'DSEI', 'Município Exemplo', 'AM', 'Norte');

-- senha de todos: demo1234
SET @h = '$2y$10$2DcZ5rVskQEq9l/OxrdS/.g60r.XOhf/GwhgrAOpUUeEDot61d3G.';

INSERT INTO usuarios (id, nome, nome_social, email, senha_hash, perfil, unidade_id, microarea) VALUES
-- equipe e gestão
(1,  'Marta Ribeiro',   NULL, 'enfermagem@demo.com', @h, 'enfermagem', 1, NULL),
(2,  'Carlos Souza',    NULL, 'agente@demo.com',     @h, 'agente',     1, 'MA-03'),
(3,  'Lúcia Andrade',   NULL, 'agente2@demo.com',    @h, 'agente',     2, 'MA-01'),
(4,  'Equipe de Gestão',NULL, 'gestao@demo.com',     @h, 'gestao',     NULL, NULL),
-- pessoas gestantes
(10, 'Joana Pereira',   NULL,   'joana@demo.com',   @h, 'gestante', NULL, NULL),
(11, 'Ana Lima',        NULL,   'ana@demo.com',     @h, 'gestante', NULL, NULL),
(12, 'Beatriz Santos',  NULL,   'beatriz@demo.com', @h, 'gestante', NULL, NULL),
(13, 'Rafael Costa',    'Rafa', 'rafa@demo.com',    @h, 'gestante', NULL, NULL),
(14, 'Kauane Tupã',     NULL,   'kauane@demo.com',  @h, 'gestante', NULL, NULL),
(15, 'Camila Rocha',    NULL,   'camila@demo.com',  @h, 'gestante', NULL, NULL),
(16, 'Larissa Gomes',   NULL,   'larissa@demo.com', @h, 'gestante', NULL, NULL),
(17, 'Priscila Nunes',  NULL,   'priscila@demo.com',@h, 'gestante', NULL, NULL),
(18, 'Yara Moura',      NULL,   'yara@demo.com',    @h, 'gestante', NULL, NULL);

INSERT INTO gestantes
(id, usuario_id, unidade_id, telefone, endereco, bairro, microarea, data_nascimento, dum, data_primeira_consulta, raca_cor, escolaridade, identidade_genero, sinal_apoio_social) VALUES
-- Joana: a personagem da demo. 19 anos, 24 semanas, começou tarde (14 sem), faltou à 4ª consulta
(1, 10, 1, '(11) 90000-0001', 'Rua das Acácias, 120',  'Jardim das Flores', 'MA-03', DATE_SUB(CURDATE(), INTERVAL 19 YEAR), DATE_SUB(CURDATE(), INTERVAL 24 WEEK), DATE_SUB(CURDATE(), INTERVAL 10 WEEK), 'preta',    'medio',       NULL,        'cras_bvg'),
-- Ana: tudo em dia
(2, 11, 1, '(11) 90000-0002', 'Rua dos Ipês, 45',      'Jardim das Flores', 'MA-03', DATE_SUB(CURDATE(), INTERVAL 28 YEAR), DATE_SUB(CURDATE(), INTERVAL 20 WEEK), DATE_SUB(CURDATE(), INTERVAL 12 WEEK), 'branca',   'superior',    NULL,        'nenhum'),
-- Beatriz: 16 anos, não respondeu aos lembretes
(3, 12, 1, '(11) 90000-0003', 'Travessa Girassol, 8',  'Jardim das Flores', 'MA-03', DATE_SUB(CURDATE(), INTERVAL 16 YEAR), DATE_SUB(CURDATE(), INTERVAL 15 WEEK), DATE_SUB(CURDATE(), INTERVAL 5 WEEK),  'parda',    'fundamental', NULL,        'bvg'),
-- Rafa: homem trans, nome social, em dia
(4, 13, 1, '(11) 90000-0004', 'Rua Hortênsia, 300',    'Jardim das Flores', 'MA-04', DATE_SUB(CURDATE(), INTERVAL 31 YEAR), DATE_SUB(CURDATE(), INTERVAL 18 WEEK), DATE_SUB(CURDATE(), INTERVAL 10 WEEK), 'branca',   'superior',    'homem trans','nenhum'),
-- Kauane: indígena, aldeia, acompanhada pelo DSEI
(5, 14, 3, NULL,               'Aldeia Exemplo',       'Território Exemplo','ALD-01', DATE_SUB(CURDATE(), INTERVAL 22 YEAR), DATE_SUB(CURDATE(), INTERVAL 22 WEEK), DATE_SUB(CURDATE(), INTERVAL 13 WEEK), 'indigena', 'fundamental', NULL,        'nenhum'),
-- Camila: Belém, relatou transporte, faltou
(6, 15, 2, '(91) 90000-0006', 'Passagem Esperança, 77','Vila Esperança',    'MA-01', DATE_SUB(CURDATE(), INTERVAL 25 YEAR), DATE_SUB(CURDATE(), INTERVAL 27 WEEK), DATE_SUB(CURDATE(), INTERVAL 14 WEEK), 'parda',    'fundamental', NULL,        'cras'),
-- Larissa: início do pré-natal, 10 semanas
(7, 16, 1, '(11) 90000-0007', 'Rua Violeta, 15',       'Jardim das Flores', 'MA-03', DATE_SUB(CURDATE(), INTERVAL 33 YEAR), DATE_SUB(CURDATE(), INTERVAL 10 WEEK), DATE_SUB(CURDATE(), INTERVAL 2 WEEK),  'parda',    'medio',       NULL,        'nenhum'),
-- Priscila: 36 semanas, quase completa
(8, 17, 1, '(11) 90000-0008', 'Rua Orquídea, 210',     'Jardim das Flores', 'MA-04', DATE_SUB(CURDATE(), INTERVAL 27 YEAR), DATE_SUB(CURDATE(), INTERVAL 36 WEEK), DATE_SUB(CURDATE(), INTERVAL 27 WEEK), 'preta',    'medio',       NULL,        'nenhum'),
-- Yara: Belém, em dia
(9, 18, 2, '(91) 90000-0009', 'Rua do Açaí, 9',        'Vila Esperança',    'MA-01', DATE_SUB(CURDATE(), INTERVAL 20 YEAR), DATE_SUB(CURDATE(), INTERVAL 30 WEEK), DATE_SUB(CURDATE(), INTERVAL 20 WEEK), 'parda',    'medio',       NULL,        'bvg');

-- Consultas (realizadas no passado, falta onde for o caso, próximas agendadas)
INSERT INTO consultas (gestante_id, numero, data_hora, status, motivo_reagendamento) VALUES
-- Joana (faltou à 4ª, nenhuma agendada)
(1, 1, DATE_SUB(CURDATE(), INTERVAL 70 DAY) + INTERVAL 9 HOUR,  'realizada', NULL),
(1, 2, DATE_SUB(CURDATE(), INTERVAL 42 DAY) + INTERVAL 9 HOUR,  'realizada', NULL),
(1, 3, DATE_SUB(CURDATE(), INTERVAL 28 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(1, 4, DATE_SUB(CURDATE(), INTERVAL 7 DAY)  + INTERVAL 14 HOUR, 'falta',     NULL),
-- Ana (em dia, próxima em 7 dias)
(2, 1, DATE_SUB(CURDATE(), INTERVAL 84 DAY) + INTERVAL 8 HOUR,  'realizada', NULL),
(2, 2, DATE_SUB(CURDATE(), INTERVAL 56 DAY) + INTERVAL 8 HOUR,  'realizada', NULL),
(2, 3, DATE_SUB(CURDATE(), INTERVAL 28 DAY) + INTERVAL 8 HOUR,  'realizada', NULL),
(2, 4, DATE_ADD(CURDATE(), INTERVAL 7 DAY)  + INTERVAL 8 HOUR,  'agendada',  NULL),
-- Beatriz (próxima em 3 dias, sem confirmar)
(3, 1, DATE_SUB(CURDATE(), INTERVAL 35 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(3, 2, DATE_ADD(CURDATE(), INTERVAL 3 DAY)  + INTERVAL 15 HOUR, 'agendada',  NULL),
-- Rafa (em dia, confirmada)
(4, 1, DATE_SUB(CURDATE(), INTERVAL 70 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(4, 2, DATE_SUB(CURDATE(), INTERVAL 42 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(4, 3, DATE_SUB(CURDATE(), INTERVAL 14 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(4, 4, DATE_ADD(CURDATE(), INTERVAL 14 DAY) + INTERVAL 11 HOUR, 'confirmada',NULL),
-- Kauane (DSEI)
(5, 1, DATE_SUB(CURDATE(), INTERVAL 91 DAY) + INTERVAL 9 HOUR,  'realizada', NULL),
(5, 2, DATE_SUB(CURDATE(), INTERVAL 49 DAY) + INTERVAL 9 HOUR,  'realizada', NULL),
(5, 3, DATE_ADD(CURDATE(), INTERVAL 10 DAY) + INTERVAL 9 HOUR,  'agendada',  NULL),
-- Camila (reagendou por transporte e depois faltou)
(6, 1, DATE_SUB(CURDATE(), INTERVAL 98 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(6, 2, DATE_SUB(CURDATE(), INTERVAL 63 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(6, 3, DATE_SUB(CURDATE(), INTERVAL 35 DAY) + INTERVAL 10 HOUR, 'reagendada','transporte'),
(6, 3, DATE_SUB(CURDATE(), INTERVAL 21 DAY) + INTERVAL 10 HOUR, 'falta',     NULL),
-- Larissa (1ª feita, 2ª agendada)
(7, 1, DATE_SUB(CURDATE(), INTERVAL 14 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(7, 2, DATE_ADD(CURDATE(), INTERVAL 14 DAY) + INTERVAL 13 HOUR, 'agendada',  NULL),
-- Priscila (7 feitas, próxima na semana)
(8, 1, DATE_SUB(CURDATE(), INTERVAL 189 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(8, 2, DATE_SUB(CURDATE(), INTERVAL 154 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(8, 3, DATE_SUB(CURDATE(), INTERVAL 126 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(8, 4, DATE_SUB(CURDATE(), INTERVAL 98 DAY)  + INTERVAL 9 HOUR, 'realizada', NULL),
(8, 5, DATE_SUB(CURDATE(), INTERVAL 56 DAY)  + INTERVAL 9 HOUR, 'realizada', NULL),
(8, 6, DATE_SUB(CURDATE(), INTERVAL 28 DAY)  + INTERVAL 9 HOUR, 'realizada', NULL),
(8, 7, DATE_SUB(CURDATE(), INTERVAL 7 DAY)   + INTERVAL 9 HOUR, 'realizada', NULL),
(8, 8, DATE_ADD(CURDATE(), INTERVAL 4 DAY)   + INTERVAL 9 HOUR, 'confirmada',NULL),
-- Yara
(9, 1, DATE_SUB(CURDATE(), INTERVAL 140 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(9, 2, DATE_SUB(CURDATE(), INTERVAL 105 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(9, 3, DATE_SUB(CURDATE(), INTERVAL 70 DAY)  + INTERVAL 16 HOUR, 'realizada', NULL),
(9, 4, DATE_SUB(CURDATE(), INTERVAL 35 DAY)  + INTERVAL 16 HOUR, 'realizada', NULL),
(9, 5, DATE_SUB(CURDATE(), INTERVAL 7 DAY)   + INTERVAL 16 HOUR, 'realizada', NULL),
(9, 6, DATE_ADD(CURDATE(), INTERVAL 7 DAY)   + INTERVAL 16 HOUR, 'agendada',  NULL);

-- ---------------------------------------------------------------------
-- Mais unidades: Nordeste, Centro-Oeste e Sul (para o painel de gestão)
-- ---------------------------------------------------------------------
INSERT INTO unidades (id, nome, tipo, municipio, uf, regiao) VALUES
(4, 'UBS Boa Vista (fictícia)',   'UBS', 'Recife',       'PE', 'Nordeste'),
(5, 'UBS Cerrado Vivo (fictícia)','UBS', 'Goiânia',      'GO', 'Centro-Oeste'),
(6, 'UBS Vale do Sul (fictícia)', 'UBS', 'Porto Alegre', 'RS', 'Sul');

INSERT INTO usuarios (id, nome, nome_social, email, senha_hash, perfil, unidade_id, microarea) VALUES
(5,  'Rita Barbosa',     NULL, 'agente3@demo.com',  @h, 'agente',   4, 'MA-02'),
(6,  'João Mendes',      NULL, 'agente4@demo.com',  @h, 'agente',   5, 'MA-01'),
(7,  'Sônia Kraus',      NULL, 'agente5@demo.com',  @h, 'agente',   6, 'MA-05'),
(19, 'Maria das Dores',  NULL, 'maria@demo.com',    @h, 'gestante', NULL, NULL),
(20, 'Luana Ferreira',   NULL, 'luana@demo.com',    @h, 'gestante', NULL, NULL),
(21, 'Tainá Alves',      NULL, 'taina@demo.com',    @h, 'gestante', NULL, NULL),
(22, 'Gabriela Prado',   NULL, 'gabriela@demo.com', @h, 'gestante', NULL, NULL),
(23, 'Helena Schmidt',   NULL, 'helena@demo.com',   @h, 'gestante', NULL, NULL),
(24, 'Vitória Ramos',    NULL, 'vitoria@demo.com',  @h, 'gestante', NULL, NULL);

INSERT INTO gestantes
(id, usuario_id, unidade_id, telefone, endereco, bairro, microarea, data_nascimento, dum, data_primeira_consulta, raca_cor, escolaridade, identidade_genero, sinal_apoio_social) VALUES
-- Maria (Recife): começou tarde (16 sem) e faltou
(10, 19, 4, '(81) 90000-0010', 'Rua do Frevo, 52',      'Boa Vista',     'MA-02', DATE_SUB(CURDATE(), INTERVAL 23 YEAR), DATE_SUB(CURDATE(), INTERVAL 26 WEEK), DATE_SUB(CURDATE(), INTERVAL 10 WEEK), 'parda',  'fundamental', NULL, 'cras_bvg'),
-- Luana (Recife): 17 anos, começou no prazo
(11, 20, 4, '(81) 90000-0011', 'Travessa Maracatu, 3',  'Boa Vista',     'MA-02', DATE_SUB(CURDATE(), INTERVAL 17 YEAR), DATE_SUB(CURDATE(), INTERVAL 12 WEEK), DATE_SUB(CURDATE(), INTERVAL 1 WEEK),  'preta',  'medio',       NULL, 'bvg'),
-- Tainá (Goiânia): reagendou por transporte, depois foi
(12, 21, 5, '(62) 90000-0012', 'Rua Ipê Amarelo, 410',  'Setor Cerrado', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 29 YEAR), DATE_SUB(CURDATE(), INTERVAL 32 WEEK), DATE_SUB(CURDATE(), INTERVAL 22 WEEK), 'parda',  'medio',       NULL, 'nenhum'),
-- Gabriela (Goiânia): em dia
(13, 22, 5, '(62) 90000-0013', 'Alameda Pequi, 88',     'Setor Cerrado', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 35 YEAR), DATE_SUB(CURDATE(), INTERVAL 16 WEEK), DATE_SUB(CURDATE(), INTERVAL 7 WEEK),  'branca', 'superior',    NULL, 'nenhum'),
-- Helena (Porto Alegre): em dia
(14, 23, 6, '(51) 90000-0014', 'Rua Chimarrão, 230',    'Vale do Sul',   'MA-05', DATE_SUB(CURDATE(), INTERVAL 30 YEAR), DATE_SUB(CURDATE(), INTERVAL 28 WEEK), DATE_SUB(CURDATE(), INTERVAL 19 WEEK), 'branca', 'superior',    NULL, 'nenhum'),
-- Vitória (Porto Alegre): consulta em 2 dias, sem responder
(15, 24, 6, '(51) 90000-0015', 'Rua Guaíba, 17',        'Vale do Sul',   'MA-05', DATE_SUB(CURDATE(), INTERVAL 24 YEAR), DATE_SUB(CURDATE(), INTERVAL 20 WEEK), DATE_SUB(CURDATE(), INTERVAL 10 WEEK), 'preta',  'fundamental', NULL, 'cras');

INSERT INTO consultas (gestante_id, numero, data_hora, status, motivo_reagendamento) VALUES
-- Maria
(10, 1, DATE_SUB(CURDATE(), INTERVAL 70 DAY) + INTERVAL 8 HOUR,  'realizada', NULL),
(10, 2, DATE_SUB(CURDATE(), INTERVAL 35 DAY) + INTERVAL 8 HOUR,  'realizada', NULL),
(10, 3, DATE_SUB(CURDATE(), INTERVAL 5 DAY)  + INTERVAL 8 HOUR,  'falta',     NULL),
-- Luana
(11, 1, DATE_SUB(CURDATE(), INTERVAL 7 DAY)  + INTERVAL 14 HOUR, 'realizada', NULL),
(11, 2, DATE_ADD(CURDATE(), INTERVAL 21 DAY) + INTERVAL 14 HOUR, 'agendada',  NULL),
-- Tainá
(12, 1, DATE_SUB(CURDATE(), INTERVAL 154 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(12, 2, DATE_SUB(CURDATE(), INTERVAL 119 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(12, 3, DATE_SUB(CURDATE(), INTERVAL 84 DAY)  + INTERVAL 9 HOUR, 'reagendada','transporte'),
(12, 3, DATE_SUB(CURDATE(), INTERVAL 77 DAY)  + INTERVAL 9 HOUR, 'realizada', NULL),
(12, 4, DATE_SUB(CURDATE(), INTERVAL 42 DAY)  + INTERVAL 9 HOUR, 'realizada', NULL),
(12, 5, DATE_SUB(CURDATE(), INTERVAL 14 DAY)  + INTERVAL 9 HOUR, 'realizada', NULL),
(12, 6, DATE_ADD(CURDATE(), INTERVAL 7 DAY)   + INTERVAL 9 HOUR, 'confirmada',NULL),
-- Gabriela
(13, 1, DATE_SUB(CURDATE(), INTERVAL 49 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(13, 2, DATE_SUB(CURDATE(), INTERVAL 21 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(13, 3, DATE_ADD(CURDATE(), INTERVAL 7 DAY)  + INTERVAL 10 HOUR, 'agendada',  NULL),
-- Helena
(14, 1, DATE_SUB(CURDATE(), INTERVAL 133 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(14, 2, DATE_SUB(CURDATE(), INTERVAL 98 DAY)  + INTERVAL 15 HOUR, 'realizada', NULL),
(14, 3, DATE_SUB(CURDATE(), INTERVAL 70 DAY)  + INTERVAL 15 HOUR, 'realizada', NULL),
(14, 4, DATE_SUB(CURDATE(), INTERVAL 42 DAY)  + INTERVAL 15 HOUR, 'realizada', NULL),
(14, 5, DATE_SUB(CURDATE(), INTERVAL 14 DAY)  + INTERVAL 15 HOUR, 'realizada', NULL),
(14, 6, DATE_ADD(CURDATE(), INTERVAL 10 DAY)  + INTERVAL 15 HOUR, 'confirmada',NULL),
-- Vitória
(15, 1, DATE_SUB(CURDATE(), INTERVAL 70 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(15, 2, DATE_SUB(CURDATE(), INTERVAL 35 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(15, 3, DATE_ADD(CURDATE(), INTERVAL 2 DAY)  + INTERVAL 11 HOUR, 'agendada',  NULL);

-- Exames de rotina (referência: Caderneta Brasileira da Gestante). Só nome e janela, sem resultados.
INSERT INTO exames (gestante_id, nome, semana_inicio, semana_fim, status)
SELECT g.id, e.nome, e.ini, e.fim,
       CASE WHEN TIMESTAMPDIFF(WEEK, g.dum, CURDATE()) > e.fim THEN 'realizado' ELSE 'pendente' END
FROM gestantes g
CROSS JOIN (
  SELECT 'Exames da 1ª consulta (sangue, urina, testes rápidos)' AS nome, 1 AS ini, 13 AS fim
  UNION ALL SELECT 'Ultrassom obstétrico', 10, 14
  UNION ALL SELECT 'Teste de tolerância à glicose', 24, 28
  UNION ALL SELECT 'Exames do 3º trimestre (sangue, urina, sífilis e HIV)', 28, 32
  UNION ALL SELECT 'Coleta para estreptococo do grupo B', 35, 37
) e;
-- Para a demo: Joana ainda não fez o teste de glicose
UPDATE exames SET status = 'pendente' WHERE gestante_id = 1 AND nome = 'Teste de tolerância à glicose';

-- Um registro de busca ativa anterior (Camila)
INSERT INTO contatos_busca_ativa (gestante_id, usuario_id, tipo, resultado, motivo_relatado, observacao) VALUES
(6, 3, 'ligacao', 'contato_feito', 'transporte', 'Mora longe da UBS e não tem dinheiro para o ônibus nesta semana.');

-- Contas de equipe em todas as unidades (enfermagem) e um Agente Indígena de Saúde no DSEI
INSERT INTO usuarios (id, nome, nome_social, email, senha_hash, perfil, unidade_id, microarea) VALUES
(8,  'Jaci Moreira',  NULL, 'ais@demo.com',               @h, 'agente',     3, 'ALD-01'),
(9,  'Paulo Lima',    NULL, 'enfermagem-dsei@demo.com',   @h, 'enfermagem', 3, NULL),
(25, 'Renata Melo',   NULL, 'enfermagem-belem@demo.com',  @h, 'enfermagem', 2, NULL),
(26, 'Fábio Nunes',   NULL, 'enfermagem-recife@demo.com', @h, 'enfermagem', 4, NULL),
(27, 'Cláudia Reis',  NULL, 'enfermagem-goiania@demo.com',@h, 'enfermagem', 5, NULL),
(28, 'Marcos Weber',  NULL, 'enfermagem-poa@demo.com',    @h, 'enfermagem', 6, NULL);

-- Mais duas aldeias no DSEI, cada uma com o seu Agente Indígena de Saúde (AIS) e uma pessoa gestante (fictícias)
INSERT INTO usuarios (id, nome, nome_social, email, senha_hash, perfil, unidade_id, microarea) VALUES
(31, 'Kaique Batista',  NULL, 'ais2@demo.com',     @h, 'agente',   3, 'ALD-02'),
(32, 'Potira Lopes',  NULL, 'ais3@demo.com',     @h, 'agente',   3, 'ALD-03'),
(29, 'Anahí Silva',    NULL, 'anahi@demo.com',    @h, 'gestante', NULL, NULL),
(30, 'Jaciara Santos', NULL, 'jaciara@demo.com',  @h, 'gestante', NULL, NULL);

INSERT INTO gestantes
(id, usuario_id, unidade_id, telefone, endereco, bairro, microarea, data_nascimento, dum, data_primeira_consulta, raca_cor, escolaridade, identidade_genero, sinal_apoio_social) VALUES
-- Anahí: 30 semanas, faltou à última consulta; o barco da aldeia não saiu
(16, 29, 3, NULL, 'Aldeia Exemplo 2', 'Território Exemplo', 'ALD-02', DATE_SUB(CURDATE(), INTERVAL 26 YEAR), DATE_SUB(CURDATE(), INTERVAL 30 WEEK), DATE_SUB(CURDATE(), INTERVAL 20 WEEK), 'indigena', 'fundamental', NULL, 'bvg'),
-- Jaciara: 18 anos, 12 semanas, começou no prazo, ainda não confirmou a próxima consulta
(17, 30, 3, NULL, 'Aldeia Exemplo 3', 'Território Exemplo', 'ALD-03', DATE_SUB(CURDATE(), INTERVAL 18 YEAR), DATE_SUB(CURDATE(), INTERVAL 12 WEEK), DATE_SUB(CURDATE(), INTERVAL 3 WEEK),  'indigena', 'medio',       NULL, 'nenhum');

INSERT INTO consultas (gestante_id, numero, data_hora, status, motivo_reagendamento) VALUES
(16, 1, DATE_SUB(CURDATE(), INTERVAL 140 DAY) + INTERVAL 9 HOUR,  'realizada', NULL),
(16, 2, DATE_SUB(CURDATE(), INTERVAL 98 DAY)  + INTERVAL 9 HOUR,  'realizada', NULL),
(16, 3, DATE_SUB(CURDATE(), INTERVAL 56 DAY)  + INTERVAL 9 HOUR,  'realizada', NULL),
(16, 4, DATE_SUB(CURDATE(), INTERVAL 21 DAY)  + INTERVAL 9 HOUR,  'falta',     'transporte'),
(17, 1, DATE_SUB(CURDATE(), INTERVAL 21 DAY)  + INTERVAL 10 HOUR, 'realizada', NULL),
(17, 2, DATE_ADD(CURDATE(), INTERVAL 5 DAY)   + INTERVAL 10 HOUR, 'agendada',  NULL);

INSERT INTO exames (gestante_id, nome, semana_inicio, semana_fim, status)
SELECT g.id, e.nome, e.ini, e.fim,
       CASE WHEN TIMESTAMPDIFF(WEEK, g.dum, CURDATE()) > e.fim THEN 'realizado' ELSE 'pendente' END
FROM gestantes g
CROSS JOIN (
  SELECT 'Exames da 1ª consulta (sangue, urina, testes rápidos)' AS nome, 1 AS ini, 13 AS fim
  UNION ALL SELECT 'Ultrassom obstétrico', 10, 14
  UNION ALL SELECT 'Teste de tolerância à glicose', 24, 28
  UNION ALL SELECT 'Exames do 3º trimestre (sangue, urina, sífilis e HIV)', 28, 32
  UNION ALL SELECT 'Coleta para estreptococo do grupo B', 35, 37
) e
WHERE g.id IN (16, 17);
