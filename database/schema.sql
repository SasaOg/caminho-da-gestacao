-- =====================================================================
-- Caminho da Gestação — estrutura do banco + dados FICTÍCIOS
-- Protótipo do Hackathon Tech Girls. Nenhum dado real de ninguém.
-- Como usar: phpMyAdmin > selecione o banco > aba "Importar" (ou "SQL")
--            > cole/importe este arquivo > Executar.
-- Senha de todas as contas de teste: demo1234
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS pedidos_retorno, mensagens_whatsapp, conversas_whatsapp, configuracoes, acessos_log, lembretes, contatos_busca_ativa, exames, consultas, gestantes, usuarios, unidades;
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
  regiao ENUM('Norte','Nordeste','Centro-Oeste','Sudeste','Sul') NOT NULL,
  telefone VARCHAR(20) NULL,                     -- contato que aparece nos lembretes
  whatsapp VARCHAR(20) NULL,
  endereco VARCHAR(160) NULL,
  horario VARCHAR(120) NULL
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
  recebe_email_demo BOOLEAN DEFAULT FALSE,       -- demo: lembretes desta conta vão para o e-mail da apresentação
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
  tipo ENUM('d7','d3','d0','falta') NOT NULL,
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

CREATE TABLE pedidos_retorno (                  -- a pessoa gestante pediu que a equipe ligue para ela
  id INT AUTO_INCREMENT PRIMARY KEY,
  gestante_id INT NOT NULL,
  canal ENUM('whatsapp','site') NOT NULL DEFAULT 'whatsapp',
  atendido BOOLEAN NOT NULL DEFAULT FALSE,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (gestante_id) REFERENCES gestantes(id)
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

INSERT INTO unidades (id, nome, tipo, municipio, uf, regiao, telefone, whatsapp, endereco, horario) VALUES
(1, 'UBS Jardim das Flores', 'UBS',  'São Paulo', 'SP', 'Sudeste', '(11) 3000-0101', '(11) 90000-1001', 'Rua das Margaridas, 500, Jardim das Flores', 'Segunda a sexta, das 7h às 19h'),
(2, 'UBS Vila Esperança',    'UBS',  'Belém',     'PA', 'Norte',   '(91) 3000-0202', '(91) 90000-2002', 'Passagem São Jorge, 210, Vila Esperança',   'Segunda a sexta, das 7h às 17h'),
(3, 'Polo Base Rio Claro',   'DSEI', 'Tefé',      'AM', 'Norte',   '(97) 3000-0303', '(97) 90000-3003', 'Margem esquerda do Rio Claro, s/n',         'Segunda a sexta, das 8h às 16h. O AIS atende na aldeia todos os dias');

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
(5, 14, 3, NULL,               'Aldeia Água Clara',    'Terra Indígena Rio Claro','ALD-01', DATE_SUB(CURDATE(), INTERVAL 22 YEAR), DATE_SUB(CURDATE(), INTERVAL 22 WEEK), DATE_SUB(CURDATE(), INTERVAL 13 WEEK), 'indigena', 'fundamental', NULL,        'nenhum'),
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
INSERT INTO unidades (id, nome, tipo, municipio, uf, regiao, telefone, whatsapp, endereco, horario) VALUES
(4, 'UBS Boa Vista',    'UBS', 'Recife',       'PE', 'Nordeste',     '(81) 3000-0404', '(81) 90000-4004', 'Rua do Sol Nascente, 85, Boa Vista',      'Segunda a sexta, das 7h às 17h'),
(5, 'UBS Cerrado Vivo', 'UBS', 'Goiânia',      'GO', 'Centro-Oeste', '(62) 3000-0505', '(62) 90000-5005', 'Avenida dos Buritis, 300, Setor Cerrado', 'Segunda a sexta, das 7h às 18h'),
(6, 'UBS Vale do Sul',  'UBS', 'Porto Alegre', 'RS', 'Sul',          '(51) 3000-0606', '(51) 90000-6006', 'Rua das Araucárias, 1450, Vale do Sul',   'Segunda a sexta, das 7h às 19h');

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
(16, 29, 3, NULL, 'Aldeia Boa Esperança', 'Terra Indígena Rio Claro', 'ALD-02', DATE_SUB(CURDATE(), INTERVAL 26 YEAR), DATE_SUB(CURDATE(), INTERVAL 30 WEEK), DATE_SUB(CURDATE(), INTERVAL 20 WEEK), 'indigena', 'fundamental', NULL, 'bvg'),
-- Jaciara: 18 anos, 12 semanas, começou no prazo, ainda não confirmou a próxima consulta
(17, 30, 3, NULL, 'Aldeia Igarapé Azul', 'Terra Indígena Rio Claro', 'ALD-03', DATE_SUB(CURDATE(), INTERVAL 18 YEAR), DATE_SUB(CURDATE(), INTERVAL 12 WEEK), DATE_SUB(CURDATE(), INTERVAL 3 WEEK),  'indigena', 'medio',       NULL, 'nenhum');

INSERT INTO consultas (gestante_id, numero, data_hora, status, motivo_reagendamento) VALUES
(16, 1, DATE_SUB(CURDATE(), INTERVAL 140 DAY) + INTERVAL 9 HOUR,  'realizada', NULL),
(16, 2, DATE_SUB(CURDATE(), INTERVAL 98 DAY)  + INTERVAL 9 HOUR,  'realizada', NULL),
(16, 3, DATE_SUB(CURDATE(), INTERVAL 56 DAY)  + INTERVAL 9 HOUR,  'realizada', NULL),
(16, 4, DATE_SUB(CURDATE(), INTERVAL 21 DAY)  + INTERVAL 9 HOUR,  'falta',     'transporte'),
(17, 1, DATE_SUB(CURDATE(), INTERVAL 21 DAY)  + INTERVAL 10 HOUR, 'realizada', NULL),
(17, 2, DATE_ADD(CURDATE(), INTERVAL 5 DAY)   + INTERVAL 10 HOUR, 'agendada',  NULL);

-- ---------------------------------------------------------------------
-- Mais pessoas gestantes: 10 por unidade
-- ---------------------------------------------------------------------
INSERT INTO usuarios (id, nome, nome_social, email, senha_hash, perfil, unidade_id, microarea) VALUES
(100, 'Fernanda Oliveira', NULL, 'fernanda@demo.com', @h, 'gestante', NULL, NULL),
(101, 'Juliana Matos', NULL, 'juliana@demo.com', @h, 'gestante', NULL, NULL),
(102, 'Daniela Freitas', NULL, 'daniela@demo.com', @h, 'gestante', NULL, NULL),
(103, 'Bianca Carvalho', NULL, 'bianca@demo.com', @h, 'gestante', NULL, NULL),
(104, 'Raimunda Sousa', NULL, 'raimunda@demo.com', @h, 'gestante', NULL, NULL),
(105, 'Lívia Cardoso', NULL, 'livia@demo.com', @h, 'gestante', NULL, NULL),
(106, 'Socorro Barros', NULL, 'socorro@demo.com', @h, 'gestante', NULL, NULL),
(107, 'Thaís Nascimento', NULL, 'thais@demo.com', @h, 'gestante', NULL, NULL),
(108, 'Natália Pinheiro', NULL, 'natalia@demo.com', @h, 'gestante', NULL, NULL),
(109, 'Jéssica Monteiro', NULL, 'jessica@demo.com', @h, 'gestante', NULL, NULL),
(110, 'Adriana Corrêa', NULL, 'adriana@demo.com', @h, 'gestante', NULL, NULL),
(111, 'Mariana Teixeira', NULL, 'mariana@demo.com', @h, 'gestante', NULL, NULL),
(112, 'Moara Cruz', NULL, 'moara@demo.com', @h, 'gestante', NULL, NULL),
(113, 'Ayla Batista', NULL, 'ayla@demo.com', @h, 'gestante', NULL, NULL),
(114, 'Iraci Lopes', NULL, 'iraci@demo.com', @h, 'gestante', NULL, NULL),
(115, 'Tainara Silva', NULL, 'tainara@demo.com', @h, 'gestante', NULL, NULL),
(116, 'Nayara Costa', NULL, 'nayara@demo.com', @h, 'gestante', NULL, NULL),
(117, 'Araci Ferreira', NULL, 'araci@demo.com', @h, 'gestante', NULL, NULL),
(118, 'Luena Gomes', NULL, 'luena@demo.com', @h, 'gestante', NULL, NULL),
(119, 'Cícera Albuquerque', NULL, 'cicera@demo.com', @h, 'gestante', NULL, NULL),
(120, 'Edileuza Ramos', NULL, 'edileuza@demo.com', @h, 'gestante', NULL, NULL),
(121, 'Rayssa Lins', NULL, 'rayssa@demo.com', @h, 'gestante', NULL, NULL),
(122, 'Josefa Brandão', NULL, 'josefa@demo.com', @h, 'gestante', NULL, NULL),
(123, 'Kelly Araújo', NULL, 'kelly@demo.com', @h, 'gestante', NULL, NULL),
(124, 'Amanda Cavalcanti', NULL, 'amanda@demo.com', @h, 'gestante', NULL, NULL),
(125, 'Vanessa Silva', NULL, 'vanessa@demo.com', @h, 'gestante', NULL, NULL),
(126, 'Lucas Moraes', NULL, 'lucas@demo.com', @h, 'gestante', NULL, NULL),
(127, 'Kátia Rezende', NULL, 'katia@demo.com', @h, 'gestante', NULL, NULL),
(128, 'Patrícia Borges', NULL, 'patricia@demo.com', @h, 'gestante', NULL, NULL),
(129, 'Simone Dias', NULL, 'simone@demo.com', @h, 'gestante', NULL, NULL),
(130, 'Letícia Campos', NULL, 'leticia@demo.com', @h, 'gestante', NULL, NULL),
(131, 'Débora Machado', NULL, 'debora@demo.com', @h, 'gestante', NULL, NULL),
(132, 'Rosângela Pires', NULL, 'rosangela@demo.com', @h, 'gestante', NULL, NULL),
(133, 'Ingrid Vieira', NULL, 'ingrid@demo.com', @h, 'gestante', NULL, NULL),
(134, 'Elaine Fonseca', NULL, 'elaine@demo.com', @h, 'gestante', NULL, NULL),
(135, 'Franciele Becker', NULL, 'franciele@demo.com', @h, 'gestante', NULL, NULL),
(136, 'Jaqueline Silveira', NULL, 'jaqueline@demo.com', @h, 'gestante', NULL, NULL),
(137, 'Bruna Hoffmann', NULL, 'bruna@demo.com', @h, 'gestante', NULL, NULL),
(138, 'Tatiane Rocha', NULL, 'tatiane@demo.com', @h, 'gestante', NULL, NULL),
(139, 'Cristiane Lopes', NULL, 'cristiane@demo.com', @h, 'gestante', NULL, NULL),
(140, 'Sheila Pereira', NULL, 'sheila@demo.com', @h, 'gestante', NULL, NULL),
(141, 'Gabriele Kunz', NULL, 'gabriele@demo.com', @h, 'gestante', NULL, NULL),
(142, 'Aline Fagundes', NULL, 'aline@demo.com', @h, 'gestante', NULL, NULL);

INSERT INTO gestantes
(id, usuario_id, unidade_id, telefone, endereco, bairro, microarea, data_nascimento, dum, data_primeira_consulta, raca_cor, escolaridade, identidade_genero, sinal_apoio_social) VALUES
(18, 100, 1, '(11) 90000-0018', 'Rua Camélia, 980', 'Jardim das Flores', 'MA-03', DATE_SUB(CURDATE(), INTERVAL 26 YEAR), DATE_SUB(CURDATE(), INTERVAL 30 WEEK), NULL, 'parda', 'medio', NULL, 'nenhum'),
(19, 101, 1, '(11) 90000-0019', 'Rua Begônia, 384', 'Jardim das Flores', 'MA-03', DATE_SUB(CURDATE(), INTERVAL 21 YEAR), DATE_SUB(CURDATE(), INTERVAL 8 WEEK), NULL, 'branca', 'medio', NULL, 'nenhum'),
(20, 102, 1, '(11) 90000-0020', 'Rua Begônia, 941', 'Jardim das Flores', 'MA-04', DATE_SUB(CURDATE(), INTERVAL 38 YEAR), DATE_SUB(CURDATE(), INTERVAL 33 WEEK), NULL, 'preta', 'superior', NULL, 'nenhum'),
(21, 103, 1, '(11) 90000-0021', 'Rua Azaleia, 102', 'Jardim das Flores', 'MA-03', DATE_SUB(CURDATE(), INTERVAL 18 YEAR), DATE_SUB(CURDATE(), INTERVAL 20 WEEK), NULL, 'parda', 'fundamental', NULL, 'bvg'),
(22, 104, 2, '(91) 90000-0022', 'Passagem Bacaba, 70', 'Vila Esperança', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 29 YEAR), DATE_SUB(CURDATE(), INTERVAL 25 WEEK), NULL, 'parda', 'fundamental', NULL, 'cras'),
(23, 105, 2, '(91) 90000-0023', 'Passagem Mangueira, 600', 'Vila Esperança', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 23 YEAR), DATE_SUB(CURDATE(), INTERVAL 14 WEEK), NULL, 'parda', 'medio', NULL, 'nenhum'),
(24, 106, 2, '(91) 90000-0024', 'Passagem Mangueira, 236', 'Vila Esperança', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 34 YEAR), DATE_SUB(CURDATE(), INTERVAL 36 WEEK), NULL, 'parda', 'fundamental', NULL, 'nenhum'),
(25, 107, 2, '(91) 90000-0025', 'Rua do Cupuaçu, 583', 'Vila Esperança', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 19 YEAR), DATE_SUB(CURDATE(), INTERVAL 18 WEEK), NULL, 'preta', 'medio', NULL, 'bvg'),
(26, 108, 2, '(91) 90000-0026', 'Travessa Castanheira, 391', 'Vila Esperança', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 27 YEAR), DATE_SUB(CURDATE(), INTERVAL 22 WEEK), NULL, 'branca', 'superior', NULL, 'nenhum'),
(27, 109, 2, '(91) 90000-0027', 'Passagem Mangueira, 643', 'Vila Esperança', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 16 YEAR), DATE_SUB(CURDATE(), INTERVAL 16 WEEK), NULL, 'parda', 'fundamental', NULL, 'bvg'),
(28, 110, 2, '(91) 90000-0028', 'Passagem Bacaba, 706', 'Vila Esperança', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 31 YEAR), DATE_SUB(CURDATE(), INTERVAL 28 WEEK), NULL, 'parda', 'medio', NULL, 'nenhum'),
(29, 111, 2, '(91) 90000-0029', 'Passagem Bacaba, 609', 'Vila Esperança', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 24 YEAR), DATE_SUB(CURDATE(), INTERVAL 11 WEEK), NULL, 'branca', 'medio', NULL, 'nenhum'),
(30, 112, 3, NULL, 'Aldeia Água Clara', 'Terra Indígena Rio Claro', 'ALD-01', DATE_SUB(CURDATE(), INTERVAL 20 YEAR), DATE_SUB(CURDATE(), INTERVAL 19 WEEK), NULL, 'indigena', 'fundamental', NULL, 'bvg'),
(31, 113, 3, NULL, 'Aldeia Água Clara', 'Terra Indígena Rio Claro', 'ALD-01', DATE_SUB(CURDATE(), INTERVAL 24 YEAR), DATE_SUB(CURDATE(), INTERVAL 27 WEEK), NULL, 'indigena', 'fundamental', NULL, 'nenhum'),
(32, 114, 3, '(97) 90000-0032', 'Aldeia Boa Esperança', 'Terra Indígena Rio Claro', 'ALD-02', DATE_SUB(CURDATE(), INTERVAL 31 YEAR), DATE_SUB(CURDATE(), INTERVAL 33 WEEK), NULL, 'indigena', 'fundamental', NULL, 'nenhum'),
(33, 115, 3, NULL, 'Aldeia Boa Esperança', 'Terra Indígena Rio Claro', 'ALD-02', DATE_SUB(CURDATE(), INTERVAL 17 YEAR), DATE_SUB(CURDATE(), INTERVAL 9 WEEK), NULL, 'indigena', 'fundamental', NULL, 'nenhum'),
(34, 116, 3, '(97) 90000-0034', 'Aldeia Igarapé Azul', 'Terra Indígena Rio Claro', 'ALD-03', DATE_SUB(CURDATE(), INTERVAL 28 YEAR), DATE_SUB(CURDATE(), INTERVAL 23 WEEK), NULL, 'indigena', 'medio', NULL, 'nenhum'),
(35, 117, 3, NULL, 'Aldeia Igarapé Azul', 'Terra Indígena Rio Claro', 'ALD-03', DATE_SUB(CURDATE(), INTERVAL 35 YEAR), DATE_SUB(CURDATE(), INTERVAL 35 WEEK), NULL, 'indigena', 'fundamental', NULL, 'bvg'),
(36, 118, 3, NULL, 'Aldeia Água Clara', 'Terra Indígena Rio Claro', 'ALD-01', DATE_SUB(CURDATE(), INTERVAL 22 YEAR), DATE_SUB(CURDATE(), INTERVAL 15 WEEK), NULL, 'indigena', 'medio', NULL, 'nenhum'),
(37, 119, 4, '(81) 90000-0037', 'Travessa Pastoril, 358', 'Boa Vista', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 27 YEAR), DATE_SUB(CURDATE(), INTERVAL 21 WEEK), NULL, 'parda', 'fundamental', NULL, 'cras'),
(38, 120, 4, '(81) 90000-0038', 'Rua Caboclinho, 80', 'Boa Vista', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 33 YEAR), DATE_SUB(CURDATE(), INTERVAL 29 WEEK), NULL, 'preta', 'medio', NULL, 'nenhum'),
(39, 121, 4, '(81) 90000-0039', 'Travessa Pastoril, 672', 'Boa Vista', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 20 YEAR), DATE_SUB(CURDATE(), INTERVAL 13 WEEK), NULL, 'parda', 'medio', NULL, 'nenhum'),
(40, 122, 4, '(81) 90000-0040', 'Rua Caboclinho, 301', 'Boa Vista', 'MA-03', DATE_SUB(CURDATE(), INTERVAL 36 YEAR), DATE_SUB(CURDATE(), INTERVAL 34 WEEK), NULL, 'parda', 'fundamental', NULL, 'nenhum'),
(41, 123, 4, '(81) 90000-0041', 'Rua Ciranda, 515', 'Boa Vista', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 25 YEAR), DATE_SUB(CURDATE(), INTERVAL 17 WEEK), NULL, 'preta', 'medio', NULL, 'bvg'),
(42, 124, 4, '(81) 90000-0042', 'Rua Ciranda, 233', 'Boa Vista', 'MA-03', DATE_SUB(CURDATE(), INTERVAL 30 YEAR), DATE_SUB(CURDATE(), INTERVAL 24 WEEK), NULL, 'branca', 'superior', NULL, 'nenhum'),
(43, 125, 4, '(81) 90000-0043', 'Rua Caboclinho, 948', 'Boa Vista', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 22 YEAR), DATE_SUB(CURDATE(), INTERVAL 9 WEEK), NULL, 'parda', 'medio', NULL, 'nenhum'),
(44, 126, 4, '(81) 90000-0044', 'Rua Caboclinho, 92', 'Boa Vista', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 28 YEAR), DATE_SUB(CURDATE(), INTERVAL 19 WEEK), NULL, 'branca', 'superior', 'homem trans', 'nenhum'),
(45, 127, 5, '(62) 90000-0045', 'Rua Baru, 914', 'Setor Cerrado', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 32 YEAR), DATE_SUB(CURDATE(), INTERVAL 27 WEEK), NULL, 'parda', 'medio', NULL, 'nenhum'),
(46, 128, 5, '(62) 90000-0046', 'Rua Baru, 709', 'Setor Cerrado', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 24 YEAR), DATE_SUB(CURDATE(), INTERVAL 19 WEEK), NULL, 'branca', 'medio', NULL, 'nenhum'),
(47, 129, 5, '(62) 90000-0047', 'Alameda Cagaita, 94', 'Setor Cerrado', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 29 YEAR), DATE_SUB(CURDATE(), INTERVAL 31 WEEK), NULL, 'preta', 'fundamental', NULL, 'cras'),
(48, 130, 5, '(62) 90000-0048', 'Rua Buriti, 506', 'Setor Cerrado', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 19 YEAR), DATE_SUB(CURDATE(), INTERVAL 12 WEEK), NULL, 'parda', 'medio', NULL, 'bvg'),
(49, 131, 5, '(62) 90000-0049', 'Alameda Cagaita, 279', 'Setor Cerrado', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 37 YEAR), DATE_SUB(CURDATE(), INTERVAL 37 WEEK), NULL, 'branca', 'superior', NULL, 'nenhum'),
(50, 132, 5, '(62) 90000-0050', 'Rua Buriti, 477', 'Setor Cerrado', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 26 YEAR), DATE_SUB(CURDATE(), INTERVAL 22 WEEK), NULL, 'parda', 'fundamental', NULL, 'nenhum'),
(51, 133, 5, '(62) 90000-0051', 'Rua Jatobá, 413', 'Setor Cerrado', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 21 YEAR), DATE_SUB(CURDATE(), INTERVAL 16 WEEK), NULL, 'parda', 'medio', NULL, 'nenhum'),
(52, 134, 5, '(62) 90000-0052', 'Rua Jatobá, 659', 'Setor Cerrado', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 30 YEAR), DATE_SUB(CURDATE(), INTERVAL 10 WEEK), NULL, 'branca', 'superior', NULL, 'nenhum'),
(53, 135, 6, '(51) 90000-0053', 'Rua Bergamota, 205', 'Vale do Sul', 'MA-05', DATE_SUB(CURDATE(), INTERVAL 27 YEAR), DATE_SUB(CURDATE(), INTERVAL 23 WEEK), NULL, 'branca', 'medio', NULL, 'nenhum'),
(54, 136, 6, '(51) 90000-0054', 'Rua Bergamota, 358', 'Vale do Sul', 'MA-05', DATE_SUB(CURDATE(), INTERVAL 22 YEAR), DATE_SUB(CURDATE(), INTERVAL 18 WEEK), NULL, 'parda', 'medio', NULL, 'cras'),
(55, 137, 6, '(51) 90000-0055', 'Rua Bergamota, 10', 'Vale do Sul', 'MA-04', DATE_SUB(CURDATE(), INTERVAL 31 YEAR), DATE_SUB(CURDATE(), INTERVAL 32 WEEK), NULL, 'branca', 'superior', NULL, 'nenhum'),
(56, 138, 6, '(51) 90000-0056', 'Rua Bergamota, 905', 'Vale do Sul', 'MA-05', DATE_SUB(CURDATE(), INTERVAL 18 YEAR), DATE_SUB(CURDATE(), INTERVAL 14 WEEK), NULL, 'preta', 'fundamental', NULL, 'bvg'),
(57, 139, 6, '(51) 90000-0057', 'Travessa Coxilha, 162', 'Vale do Sul', 'MA-05', DATE_SUB(CURDATE(), INTERVAL 34 YEAR), DATE_SUB(CURDATE(), INTERVAL 26 WEEK), NULL, 'branca', 'medio', NULL, 'nenhum'),
(58, 140, 6, '(51) 90000-0058', 'Rua Butiá, 495', 'Vale do Sul', 'MA-04', DATE_SUB(CURDATE(), INTERVAL 25 YEAR), DATE_SUB(CURDATE(), INTERVAL 30 WEEK), NULL, 'parda', 'medio', NULL, 'nenhum'),
(59, 141, 6, '(51) 90000-0059', 'Travessa Coxilha, 329', 'Vale do Sul', 'MA-05', DATE_SUB(CURDATE(), INTERVAL 29 YEAR), DATE_SUB(CURDATE(), INTERVAL 11 WEEK), NULL, 'branca', 'superior', NULL, 'nenhum'),
(60, 142, 6, '(51) 90000-0060', 'Rua Pinhão, 114', 'Vale do Sul', 'MA-05', DATE_SUB(CURDATE(), INTERVAL 23 YEAR), DATE_SUB(CURDATE(), INTERVAL 35 WEEK), NULL, 'preta', 'medio', NULL, 'nenhum');

INSERT INTO consultas (gestante_id, numero, data_hora, status, motivo_reagendamento) VALUES
(18, 1, DATE_SUB(CURDATE(), INTERVAL 141 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(18, 2, DATE_SUB(CURDATE(), INTERVAL 111 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(18, 3, DATE_SUB(CURDATE(), INTERVAL 86 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(18, 4, DATE_SUB(CURDATE(), INTERVAL 58 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(18, 5, DATE_SUB(CURDATE(), INTERVAL 26 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(18, 6, DATE_ADD(CURDATE(), INTERVAL 9 DAY) + INTERVAL 10 HOUR, 'confirmada', NULL),
(19, 1, DATE_ADD(CURDATE(), INTERVAL 2 DAY) + INTERVAL 14 HOUR, 'agendada', NULL),
(20, 1, DATE_SUB(CURDATE(), INTERVAL 166 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(20, 2, DATE_SUB(CURDATE(), INTERVAL 141 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(20, 3, DATE_SUB(CURDATE(), INTERVAL 114 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(20, 4, DATE_SUB(CURDATE(), INTERVAL 86 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(20, 5, DATE_SUB(CURDATE(), INTERVAL 55 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(20, 6, DATE_SUB(CURDATE(), INTERVAL 27 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(20, 7, DATE_SUB(CURDATE(), INTERVAL 16 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(20, 8, DATE_ADD(CURDATE(), INTERVAL 12 DAY) + INTERVAL 15 HOUR, 'agendada', NULL),
(21, 1, DATE_SUB(CURDATE(), INTERVAL 61 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(21, 2, DATE_SUB(CURDATE(), INTERVAL 10 DAY) + INTERVAL 11 HOUR, 'falta', NULL),
(22, 1, DATE_SUB(CURDATE(), INTERVAL 89 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(22, 2, DATE_SUB(CURDATE(), INTERVAL 65 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(22, 3, DATE_SUB(CURDATE(), INTERVAL 36 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(22, 4, DATE_SUB(CURDATE(), INTERVAL 5 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(22, 5, DATE_ADD(CURDATE(), INTERVAL 6 DAY) + INTERVAL 16 HOUR, 'confirmada', NULL),
(23, 1, DATE_SUB(CURDATE(), INTERVAL 33 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(23, 2, DATE_SUB(CURDATE(), INTERVAL 6 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(23, 3, DATE_ADD(CURDATE(), INTERVAL 4 DAY) + INTERVAL 13 HOUR, 'agendada', NULL),
(24, 1, DATE_SUB(CURDATE(), INTERVAL 177 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(24, 2, DATE_SUB(CURDATE(), INTERVAL 145 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(24, 3, DATE_SUB(CURDATE(), INTERVAL 120 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(24, 4, DATE_SUB(CURDATE(), INTERVAL 91 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(24, 5, DATE_SUB(CURDATE(), INTERVAL 62 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(24, 6, DATE_SUB(CURDATE(), INTERVAL 36 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(24, 7, DATE_SUB(CURDATE(), INTERVAL 19 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(24, 8, DATE_SUB(CURDATE(), INTERVAL 9 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(24, 9, DATE_ADD(CURDATE(), INTERVAL 2 DAY) + INTERVAL 8 HOUR, 'confirmada', NULL),
(25, 1, DATE_SUB(CURDATE(), INTERVAL 57 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(25, 2, DATE_SUB(CURDATE(), INTERVAL 37 DAY) + INTERVAL 9 HOUR, 'reagendada', 'transporte'),
(25, 2, DATE_SUB(CURDATE(), INTERVAL 30 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(25, 3, DATE_ADD(CURDATE(), INTERVAL 11 DAY) + INTERVAL 9 HOUR, 'agendada', NULL),
(26, 1, DATE_SUB(CURDATE(), INTERVAL 100 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(26, 2, DATE_SUB(CURDATE(), INTERVAL 68 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(26, 3, DATE_SUB(CURDATE(), INTERVAL 44 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(26, 4, DATE_SUB(CURDATE(), INTERVAL 12 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(26, 5, DATE_ADD(CURDATE(), INTERVAL 15 DAY) + INTERVAL 10 HOUR, 'agendada', NULL),
(27, 1, DATE_SUB(CURDATE(), INTERVAL 8 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(27, 2, DATE_ADD(CURDATE(), INTERVAL 9 DAY) + INTERVAL 14 HOUR, 'agendada', NULL),
(28, 1, DATE_SUB(CURDATE(), INTERVAL 103 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(28, 2, DATE_SUB(CURDATE(), INTERVAL 76 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(28, 3, DATE_SUB(CURDATE(), INTERVAL 49 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(28, 4, DATE_SUB(CURDATE(), INTERVAL 6 DAY) + INTERVAL 15 HOUR, 'falta', 'transporte'),
(29, 1, DATE_SUB(CURDATE(), INTERVAL 13 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(29, 2, DATE_ADD(CURDATE(), INTERVAL 5 DAY) + INTERVAL 11 HOUR, 'confirmada', NULL),
(30, 1, DATE_SUB(CURDATE(), INTERVAL 56 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(30, 2, DATE_SUB(CURDATE(), INTERVAL 28 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(30, 3, DATE_ADD(CURDATE(), INTERVAL 13 DAY) + INTERVAL 16 HOUR, 'agendada', NULL),
(31, 1, DATE_SUB(CURDATE(), INTERVAL 106 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(31, 2, DATE_SUB(CURDATE(), INTERVAL 78 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(31, 3, DATE_SUB(CURDATE(), INTERVAL 50 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(31, 4, DATE_SUB(CURDATE(), INTERVAL 14 DAY) + INTERVAL 13 HOUR, 'falta', 'transporte'),
(32, 1, DATE_SUB(CURDATE(), INTERVAL 163 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(32, 2, DATE_SUB(CURDATE(), INTERVAL 131 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(32, 3, DATE_SUB(CURDATE(), INTERVAL 105 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(32, 4, DATE_SUB(CURDATE(), INTERVAL 75 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(32, 5, DATE_SUB(CURDATE(), INTERVAL 48 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(32, 6, DATE_SUB(CURDATE(), INTERVAL 21 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(32, 7, DATE_SUB(CURDATE(), INTERVAL 6 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(32, 8, DATE_ADD(CURDATE(), INTERVAL 8 DAY) + INTERVAL 8 HOUR, 'confirmada', NULL),
(33, 1, DATE_ADD(CURDATE(), INTERVAL 3 DAY) + INTERVAL 9 HOUR, 'agendada', NULL),
(34, 1, DATE_SUB(CURDATE(), INTERVAL 98 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(34, 2, DATE_SUB(CURDATE(), INTERVAL 68 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(34, 3, DATE_SUB(CURDATE(), INTERVAL 44 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(34, 4, DATE_SUB(CURDATE(), INTERVAL 16 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(34, 5, DATE_ADD(CURDATE(), INTERVAL 16 DAY) + INTERVAL 10 HOUR, 'confirmada', NULL),
(35, 1, DATE_SUB(CURDATE(), INTERVAL 159 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(35, 2, DATE_SUB(CURDATE(), INTERVAL 132 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(35, 3, DATE_SUB(CURDATE(), INTERVAL 106 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(35, 4, DATE_SUB(CURDATE(), INTERVAL 77 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(35, 5, DATE_SUB(CURDATE(), INTERVAL 50 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(35, 6, DATE_SUB(CURDATE(), INTERVAL 34 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(35, 7, DATE_SUB(CURDATE(), INTERVAL 20 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(35, 8, DATE_SUB(CURDATE(), INTERVAL 9 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(35, 9, DATE_ADD(CURDATE(), INTERVAL 4 DAY) + INTERVAL 14 HOUR, 'agendada', NULL),
(36, 1, DATE_SUB(CURDATE(), INTERVAL 9 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(36, 2, DATE_ADD(CURDATE(), INTERVAL 10 DAY) + INTERVAL 15 HOUR, 'agendada', NULL),
(37, 1, DATE_SUB(CURDATE(), INTERVAL 77 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(37, 2, DATE_SUB(CURDATE(), INTERVAL 47 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(37, 3, DATE_SUB(CURDATE(), INTERVAL 20 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(37, 4, DATE_ADD(CURDATE(), INTERVAL 3 DAY) + INTERVAL 11 HOUR, 'confirmada', NULL),
(38, 1, DATE_SUB(CURDATE(), INTERVAL 128 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(38, 2, DATE_SUB(CURDATE(), INTERVAL 98 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(38, 3, DATE_SUB(CURDATE(), INTERVAL 69 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(38, 4, DATE_SUB(CURDATE(), INTERVAL 44 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(38, 5, DATE_SUB(CURDATE(), INTERVAL 16 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(38, 6, DATE_ADD(CURDATE(), INTERVAL 5 DAY) + INTERVAL 16 HOUR, 'agendada', NULL),
(39, 1, DATE_SUB(CURDATE(), INTERVAL 26 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(39, 2, DATE_ADD(CURDATE(), INTERVAL 14 DAY) + INTERVAL 13 HOUR, 'agendada', NULL),
(40, 1, DATE_SUB(CURDATE(), INTERVAL 153 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(40, 2, DATE_SUB(CURDATE(), INTERVAL 126 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(40, 3, DATE_SUB(CURDATE(), INTERVAL 100 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(40, 4, DATE_SUB(CURDATE(), INTERVAL 69 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(40, 5, DATE_SUB(CURDATE(), INTERVAL 42 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(40, 6, DATE_SUB(CURDATE(), INTERVAL 29 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(40, 7, DATE_SUB(CURDATE(), INTERVAL 12 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(40, 8, DATE_ADD(CURDATE(), INTERVAL 7 DAY) + INTERVAL 8 HOUR, 'confirmada', NULL),
(41, 1, DATE_SUB(CURDATE(), INTERVAL 12 DAY) + INTERVAL 9 HOUR, 'falta', NULL),
(42, 1, DATE_SUB(CURDATE(), INTERVAL 112 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(42, 2, DATE_SUB(CURDATE(), INTERVAL 85 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(42, 3, DATE_SUB(CURDATE(), INTERVAL 57 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(42, 4, DATE_SUB(CURDATE(), INTERVAL 27 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(42, 5, DATE_ADD(CURDATE(), INTERVAL 18 DAY) + INTERVAL 10 HOUR, 'agendada', NULL),
(43, 1, DATE_ADD(CURDATE(), INTERVAL 6 DAY) + INTERVAL 14 HOUR, 'agendada', NULL),
(44, 1, DATE_SUB(CURDATE(), INTERVAL 64 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(44, 2, DATE_SUB(CURDATE(), INTERVAL 34 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(44, 3, DATE_SUB(CURDATE(), INTERVAL 6 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(44, 4, DATE_ADD(CURDATE(), INTERVAL 11 DAY) + INTERVAL 15 HOUR, 'confirmada', NULL),
(45, 1, DATE_SUB(CURDATE(), INTERVAL 120 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(45, 2, DATE_SUB(CURDATE(), INTERVAL 90 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(45, 3, DATE_SUB(CURDATE(), INTERVAL 61 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(45, 4, DATE_SUB(CURDATE(), INTERVAL 35 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(45, 5, DATE_SUB(CURDATE(), INTERVAL 6 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(45, 6, DATE_ADD(CURDATE(), INTERVAL 4 DAY) + INTERVAL 11 HOUR, 'confirmada', NULL),
(46, 1, DATE_SUB(CURDATE(), INTERVAL 55 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(46, 2, DATE_SUB(CURDATE(), INTERVAL 36 DAY) + INTERVAL 16 HOUR, 'reagendada', 'trabalho'),
(46, 2, DATE_SUB(CURDATE(), INTERVAL 29 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(46, 3, DATE_ADD(CURDATE(), INTERVAL 6 DAY) + INTERVAL 16 HOUR, 'agendada', NULL),
(47, 1, DATE_SUB(CURDATE(), INTERVAL 134 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(47, 2, DATE_SUB(CURDATE(), INTERVAL 106 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(47, 3, DATE_SUB(CURDATE(), INTERVAL 78 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(47, 4, DATE_SUB(CURDATE(), INTERVAL 50 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(47, 5, DATE_SUB(CURDATE(), INTERVAL 4 DAY) + INTERVAL 13 HOUR, 'falta', NULL),
(48, 1, DATE_SUB(CURDATE(), INTERVAL 19 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(48, 2, DATE_ADD(CURDATE(), INTERVAL 9 DAY) + INTERVAL 8 HOUR, 'agendada', NULL),
(49, 1, DATE_SUB(CURDATE(), INTERVAL 203 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(49, 2, DATE_SUB(CURDATE(), INTERVAL 177 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(49, 3, DATE_SUB(CURDATE(), INTERVAL 148 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(49, 4, DATE_SUB(CURDATE(), INTERVAL 118 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(49, 5, DATE_SUB(CURDATE(), INTERVAL 89 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(49, 6, DATE_SUB(CURDATE(), INTERVAL 63 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(49, 7, DATE_SUB(CURDATE(), INTERVAL 47 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(49, 8, DATE_SUB(CURDATE(), INTERVAL 33 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(49, 9, DATE_SUB(CURDATE(), INTERVAL 21 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(49, 10, DATE_SUB(CURDATE(), INTERVAL 8 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(49, 11, DATE_ADD(CURDATE(), INTERVAL 2 DAY) + INTERVAL 9 HOUR, 'confirmada', NULL),
(50, 1, DATE_SUB(CURDATE(), INTERVAL 75 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(50, 2, DATE_SUB(CURDATE(), INTERVAL 48 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(50, 3, DATE_SUB(CURDATE(), INTERVAL 20 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(50, 4, DATE_ADD(CURDATE(), INTERVAL 12 DAY) + INTERVAL 10 HOUR, 'agendada', NULL),
(51, 1, DATE_SUB(CURDATE(), INTERVAL 9 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(51, 2, DATE_ADD(CURDATE(), INTERVAL 3 DAY) + INTERVAL 14 HOUR, 'agendada', NULL),
(52, 1, DATE_SUB(CURDATE(), INTERVAL 6 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(52, 2, DATE_ADD(CURDATE(), INTERVAL 20 DAY) + INTERVAL 15 HOUR, 'agendada', NULL),
(53, 1, DATE_SUB(CURDATE(), INTERVAL 100 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(53, 2, DATE_SUB(CURDATE(), INTERVAL 71 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(53, 3, DATE_SUB(CURDATE(), INTERVAL 41 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(53, 4, DATE_SUB(CURDATE(), INTERVAL 15 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(53, 5, DATE_ADD(CURDATE(), INTERVAL 5 DAY) + INTERVAL 11 HOUR, 'confirmada', NULL),
(54, 1, DATE_SUB(CURDATE(), INTERVAL 54 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(54, 2, DATE_SUB(CURDATE(), INTERVAL 37 DAY) + INTERVAL 16 HOUR, 'reagendada', 'transporte'),
(54, 2, DATE_SUB(CURDATE(), INTERVAL 30 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(54, 3, DATE_ADD(CURDATE(), INTERVAL 8 DAY) + INTERVAL 16 HOUR, 'agendada', NULL),
(55, 1, DATE_SUB(CURDATE(), INTERVAL 166 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(55, 2, DATE_SUB(CURDATE(), INTERVAL 141 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(55, 3, DATE_SUB(CURDATE(), INTERVAL 110 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(55, 4, DATE_SUB(CURDATE(), INTERVAL 86 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(55, 5, DATE_SUB(CURDATE(), INTERVAL 56 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(55, 6, DATE_SUB(CURDATE(), INTERVAL 26 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(55, 7, DATE_SUB(CURDATE(), INTERVAL 16 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(55, 8, DATE_ADD(CURDATE(), INTERVAL 13 DAY) + INTERVAL 13 HOUR, 'agendada', NULL),
(56, 1, DATE_SUB(CURDATE(), INTERVAL 22 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(56, 2, DATE_ADD(CURDATE(), INTERVAL 4 DAY) + INTERVAL 8 HOUR, 'agendada', NULL),
(57, 1, DATE_SUB(CURDATE(), INTERVAL 98 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(57, 2, DATE_SUB(CURDATE(), INTERVAL 70 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(57, 3, DATE_SUB(CURDATE(), INTERVAL 40 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(57, 4, DATE_SUB(CURDATE(), INTERVAL 9 DAY) + INTERVAL 9 HOUR, 'falta', NULL),
(58, 1, DATE_SUB(CURDATE(), INTERVAL 142 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(58, 2, DATE_SUB(CURDATE(), INTERVAL 114 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(58, 3, DATE_SUB(CURDATE(), INTERVAL 83 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(58, 4, DATE_SUB(CURDATE(), INTERVAL 55 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(58, 5, DATE_SUB(CURDATE(), INTERVAL 27 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(58, 6, DATE_ADD(CURDATE(), INTERVAL 1 DAY) + INTERVAL 10 HOUR, 'confirmada', NULL),
(59, 1, DATE_SUB(CURDATE(), INTERVAL 9 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(59, 2, DATE_ADD(CURDATE(), INTERVAL 16 DAY) + INTERVAL 14 HOUR, 'agendada', NULL),
(60, 1, DATE_SUB(CURDATE(), INTERVAL 182 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(60, 2, DATE_SUB(CURDATE(), INTERVAL 154 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(60, 3, DATE_SUB(CURDATE(), INTERVAL 125 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(60, 4, DATE_SUB(CURDATE(), INTERVAL 99 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(60, 5, DATE_SUB(CURDATE(), INTERVAL 68 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(60, 6, DATE_SUB(CURDATE(), INTERVAL 44 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(60, 7, DATE_SUB(CURDATE(), INTERVAL 29 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(60, 8, DATE_SUB(CURDATE(), INTERVAL 12 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(60, 9, DATE_ADD(CURDATE(), INTERVAL 10 DAY) + INTERVAL 15 HOUR, 'confirmada', NULL);


-- ---------------------------------------------------------------------
-- Ajustes finais
-- ---------------------------------------------------------------------

-- Espalha as consultas já realizadas pela semana (até 4 dias depois, ainda no passado),
-- para não ficarem todas no mesmo dia da semana de hoje
UPDATE consultas SET data_hora = data_hora + INTERVAL (id % 5) DAY
 WHERE status = 'realizada' AND data_hora < CURDATE() - INTERVAL 10 DAY;

-- Consultas só em dias úteis.
-- Passado: sábado vira sexta; domingo vira segunda (ou sexta, se a segunda já for hoje).
UPDATE consultas SET data_hora = data_hora - INTERVAL 1 DAY
 WHERE DATE(data_hora) < CURDATE() AND DAYOFWEEK(data_hora) = 7;
UPDATE consultas SET data_hora = data_hora + INTERVAL IF(DATE(data_hora) < CURDATE() - INTERVAL 1 DAY, 1, -2) DAY
 WHERE DATE(data_hora) < CURDATE() AND DAYOFWEEK(data_hora) = 1;
-- Daqui para frente: sábado vira sexta (se ainda for depois de hoje); o resto vai para o próximo dia útil,
-- pulando também os feriados de fim de ano (24/12, 25/12, 31/12 e 1/1).
UPDATE consultas SET data_hora = data_hora - INTERVAL 1 DAY
 WHERE DATE(data_hora) > CURDATE() + INTERVAL 1 DAY AND DAYOFWEEK(data_hora) = 7
   AND DATE_FORMAT(data_hora - INTERVAL 1 DAY, '%m-%d') NOT IN ('12-24','12-25','12-31','01-01');
UPDATE consultas SET data_hora = data_hora + INTERVAL 1 DAY
 WHERE DATE(data_hora) >= CURDATE() AND (DAYOFWEEK(data_hora) IN (1, 7) OR DATE_FORMAT(data_hora, '%m-%d') IN ('12-24','12-25','12-31','01-01'));
UPDATE consultas SET data_hora = data_hora + INTERVAL 1 DAY
 WHERE DATE(data_hora) >= CURDATE() AND (DAYOFWEEK(data_hora) IN (1, 7) OR DATE_FORMAT(data_hora, '%m-%d') IN ('12-24','12-25','12-31','01-01'));
UPDATE consultas SET data_hora = data_hora + INTERVAL 1 DAY
 WHERE DATE(data_hora) >= CURDATE() AND (DAYOFWEEK(data_hora) IN (1, 7) OR DATE_FORMAT(data_hora, '%m-%d') IN ('12-24','12-25','12-31','01-01'));
UPDATE consultas SET data_hora = data_hora + INTERVAL 1 DAY
 WHERE DATE(data_hora) >= CURDATE() AND (DAYOFWEEK(data_hora) IN (1, 7) OR DATE_FORMAT(data_hora, '%m-%d') IN ('12-24','12-25','12-31','01-01'));

-- Data da 1ª consulta = a primeira consulta realizada de cada pessoa
UPDATE gestantes g SET data_primeira_consulta =
  (SELECT DATE(MIN(c.data_hora)) FROM consultas c WHERE c.gestante_id = g.id AND c.status = 'realizada');

-- Exames de rotina (referência: Caderneta da Gestante). Só nome e janela, sem resultados.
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

-- Na apresentação, só estas contas recebem e-mail de verdade (no endereço da demonstração).
-- As outras têm os lembretes registrados no histórico, sem envio.
UPDATE gestantes SET recebe_email_demo = TRUE WHERE id IN (1, 2, 3, 4, 15);
