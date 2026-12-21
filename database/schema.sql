-- =====================================================================
-- Caminho da Gestação — estrutura do banco + dados FICTÍCIOS
-- Protótipo do Hackathon Tech Girls. Nenhum dado real de ninguém.
-- Como usar: phpMyAdmin > selecione o banco > aba "Importar" (ou "SQL")
--            > cole/importe este arquivo > Executar.
-- Senha de todas as contas de teste: demo1234
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS codigos_senha, pedidos_retorno, mensagens_whatsapp, conversas_whatsapp, configuracoes, acessos_log, lembretes, contatos_busca_ativa, exames, consultas, gestantes, usuarios, unidades;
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
  sinal_apoio_social ENUM('nenhum','cras','bvg','cras_bvg') DEFAULT 'nenhum',   -- só na carga inicial; removida no fim
  trabalho ENUM('clt','domestica','mei_autonoma','informal','desempregada','estudante','nao_trabalha','nao_informado') DEFAULT 'nao_informado',
  cadunico BOOLEAN DEFAULT FALSE,                -- inscrita no Cadastro Único (autodeclarado)
  bolsa_familia BOOLEAN DEFAULT FALSE,           -- família recebe Bolsa Família (autodeclarado)
  aceita_contato BOOLEAN DEFAULT TRUE,
  recebe_email_demo BOOLEAN DEFAULT FALSE,       -- demo: lembretes desta conta vão para o e-mail da apresentação
  canal_lembrete ENUM('ambos','whatsapp','email','nenhum') DEFAULT 'ambos',  -- escolha da pessoa (consentimento por canal)
  mensagem_discreta BOOLEAN DEFAULT FALSE,       -- avisos sem a palavra "pré-natal" (celular compartilhado, privacidade)
  situacao ENUM('acompanhamento','puerperio','encerrada') DEFAULT 'acompanhamento',   -- puerpério: até 42 dias após o parto
  data_parto DATE NULL,
  desfecho ENUM('parto','perda','mudanca','privado','outro') NULL,   -- registrado pela enfermagem ao encerrar
  encerrada_em DATE NULL,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
  FOREIGN KEY (unidade_id) REFERENCES unidades(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE consultas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  gestante_id INT NOT NULL,
  numero TINYINT NOT NULL,                       -- 1ª, 2ª, 3ª...
  tipo ENUM('prenatal','puerperio') NOT NULL DEFAULT 'prenatal',   -- puerperio: consulta depois do parto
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

CREATE TABLE pedidos_retorno (                  -- pedido de ligação ou sinal de alerta vindo do WhatsApp
  id INT AUTO_INCREMENT PRIMARY KEY,
  gestante_id INT NOT NULL,
  canal ENUM('whatsapp','site') NOT NULL DEFAULT 'whatsapp',
  tipo ENUM('retorno','alerta') NOT NULL DEFAULT 'retorno',   -- alerta: relatou sintoma de risco no WhatsApp
  texto VARCHAR(300) NULL,                                      -- o que a pessoa escreveu (só no alerta)
  atendido BOOLEAN NOT NULL DEFAULT FALSE,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (gestante_id) REFERENCES gestantes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE configuracoes (                     -- ajustes do protótipo (ex.: e-mail que recebe os lembretes da demo)
  chave VARCHAR(60) PRIMARY KEY,
  valor VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE codigos_senha (                    -- "Esqueci a senha": códigos de verificação (apagados na restauração diária)
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NULL,
  email_destino VARCHAR(190) NOT NULL,
  codigo_hash VARCHAR(255) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  criado_em DATETIME NOT NULL,
  expira_em DATETIME NOT NULL,
  tentativas INT NOT NULL DEFAULT 0,
  usado TINYINT NOT NULL DEFAULT 0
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
(1, 'UBS Jardim das Flores', 'UBS',  'Vitória',   'ES', 'Sudeste', '(27) 3000-0101', '(27) 90000-1001', 'Rua das Margaridas, 500, Jardim das Flores', 'Segunda a sexta, das 7h às 19h'),
(2, 'UBS Vila Esperança',    'UBS',  'Boa Vista', 'RR', 'Norte',   '(95) 3000-0202', '(95) 90000-2002', 'Rua dos Buritis, 210, Vila Esperança',   'Segunda a sexta, das 7h às 17h'),
(3, 'Polo Base Rio Claro',   'DSEI', 'Pacaraima', 'RR', 'Norte',   '(95) 3000-0303', '(95) 90000-3003', 'Margem esquerda do Rio Claro, s/n',         'Segunda a sexta, das 8h às 16h. O AIS atende na aldeia todos os dias');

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
(13, 'Rafaela Costa',   'Rafael Costa', 'rafa@demo.com',    @h, 'gestante', NULL, NULL),
(14, 'Kauane Tupã',     NULL,   'kauane@demo.com',  @h, 'gestante', NULL, NULL),
(15, 'Camila Rocha',    NULL,   'camila@demo.com',  @h, 'gestante', NULL, NULL),
(16, 'Larissa Gomes',   NULL,   'larissa@demo.com', @h, 'gestante', NULL, NULL),
(17, 'Priscila Nunes',  NULL,   'priscila@demo.com',@h, 'gestante', NULL, NULL),
(18, 'Yara Moura',      NULL,   'yara@demo.com',    @h, 'gestante', NULL, NULL);

INSERT INTO gestantes
(id, usuario_id, unidade_id, telefone, endereco, bairro, microarea, data_nascimento, dum, data_primeira_consulta, raca_cor, escolaridade, identidade_genero, sinal_apoio_social) VALUES
-- Joana: a personagem da demo. 19 anos, 24 semanas, começou tarde (14 sem), faltou à 4ª consulta
(1, 10, 1, '(27) 90000-0001', 'Rua das Acácias, 120',  'Jardim das Flores', 'MA-03', DATE_SUB(CURDATE(), INTERVAL 19 YEAR), DATE_SUB(CURDATE(), INTERVAL 24 WEEK), DATE_SUB(CURDATE(), INTERVAL 10 WEEK), 'preta',    'medio',       NULL,        'cras_bvg'),
-- Ana: tudo em dia
(2, 11, 1, '(27) 90000-0002', 'Rua dos Ipês, 45',      'Jardim das Flores', 'MA-03', DATE_SUB(CURDATE(), INTERVAL 28 YEAR), DATE_SUB(CURDATE(), INTERVAL 20 WEEK), DATE_SUB(CURDATE(), INTERVAL 12 WEEK), 'branca',   'superior',    NULL,        'nenhum'),
-- Beatriz: 16 anos, não respondeu aos lembretes
(3, 12, 1, '(27) 90000-0003', 'Travessa Girassol, 8',  'Jardim das Flores', 'MA-03', DATE_SUB(CURDATE(), INTERVAL 16 YEAR), DATE_SUB(CURDATE(), INTERVAL 15 WEEK), DATE_SUB(CURDATE(), INTERVAL 5 WEEK),  'parda',    'fundamental', NULL,        'bvg'),
-- Rafa: homem trans, nome social, em dia
(4, 13, 1, '(27) 90000-0004', 'Rua Hortênsia, 300',    'Jardim das Flores', 'MA-04', DATE_SUB(CURDATE(), INTERVAL 31 YEAR), DATE_SUB(CURDATE(), INTERVAL 18 WEEK), DATE_SUB(CURDATE(), INTERVAL 10 WEEK), 'branca',   'superior',    'homem trans','nenhum'),
-- Kauane: indígena, aldeia, acompanhada pelo DSEI
(5, 14, 3, NULL,               'Aldeia Água Clara',    'Terra Indígena Rio Claro','ALD-01', DATE_SUB(CURDATE(), INTERVAL 22 YEAR), DATE_SUB(CURDATE(), INTERVAL 22 WEEK), DATE_SUB(CURDATE(), INTERVAL 13 WEEK), 'indigena', 'fundamental', NULL,        'nenhum'),
-- Camila: Boa Vista, relatou transporte, faltou
(6, 15, 2, '(95) 90000-0006', 'Rua Esperança, 77','Vila Esperança',    'MA-01', DATE_SUB(CURDATE(), INTERVAL 25 YEAR), DATE_SUB(CURDATE(), INTERVAL 27 WEEK), DATE_SUB(CURDATE(), INTERVAL 14 WEEK), 'parda',    'fundamental', NULL,        'cras'),
-- Larissa: início do pré-natal, 10 semanas
(7, 16, 1, '(27) 90000-0007', 'Rua Violeta, 15',       'Jardim das Flores', 'MA-03', DATE_SUB(CURDATE(), INTERVAL 33 YEAR), DATE_SUB(CURDATE(), INTERVAL 10 WEEK), DATE_SUB(CURDATE(), INTERVAL 2 WEEK),  'parda',    'medio',       NULL,        'nenhum'),
-- Priscila: 36 semanas, quase completa
(8, 17, 1, '(27) 90000-0008', 'Rua Orquídea, 210',     'Jardim das Flores', 'MA-04', DATE_SUB(CURDATE(), INTERVAL 27 YEAR), DATE_SUB(CURDATE(), INTERVAL 36 WEEK), DATE_SUB(CURDATE(), INTERVAL 27 WEEK), 'preta',    'medio',       NULL,        'nenhum'),
-- Yara: Boa Vista, em dia
(9, 18, 2, '(95) 90000-0009', 'Rua do Açaí, 9',        'Vila Esperança',    'MA-01', DATE_SUB(CURDATE(), INTERVAL 20 YEAR), DATE_SUB(CURDATE(), INTERVAL 30 WEEK), DATE_SUB(CURDATE(), INTERVAL 20 WEEK), 'parda',    'medio',       NULL,        'bvg');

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
(4, 'UBS Lagoa Azul',   'UBS', 'São Luís',     'MA', 'Nordeste',     '(98) 3000-0404', '(98) 90000-4004', 'Rua da Juçara, 85, Lagoa Azul',      'Segunda a sexta, das 7h às 17h'),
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
-- Maria (São Luís): começou tarde (16 sem) e faltou
(10, 19, 4, '(98) 90000-0010', 'Rua do Bumba-boi, 52',  'Lagoa Azul',     'MA-02', DATE_SUB(CURDATE(), INTERVAL 23 YEAR), DATE_SUB(CURDATE(), INTERVAL 26 WEEK), DATE_SUB(CURDATE(), INTERVAL 10 WEEK), 'parda',  'fundamental', NULL, 'cras_bvg'),
-- Luana (São Luís): 17 anos, começou no prazo
(11, 20, 4, '(98) 90000-0011', 'Travessa Tambor de Crioula, 3', 'Lagoa Azul',     'MA-02', DATE_SUB(CURDATE(), INTERVAL 17 YEAR), DATE_SUB(CURDATE(), INTERVAL 12 WEEK), DATE_SUB(CURDATE(), INTERVAL 1 WEEK),  'preta',  'medio',       NULL, 'bvg'),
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
(25, 'Renata Melo',   NULL, 'enfermagem-boavista@demo.com',  @h, 'enfermagem', 2, NULL),
(26, 'Fábio Nunes',   NULL, 'enfermagem-saoluis@demo.com', @h, 'enfermagem', 4, NULL),
(27, 'Cláudia Reis',  NULL, 'enfermagem-goiania@demo.com',@h, 'enfermagem', 5, NULL),
(28, 'Marcos Weber',  NULL, 'enfermagem-poa@demo.com',    @h, 'enfermagem', 6, NULL);

-- Mais duas aldeias no DSEI, cada uma com o seu Agente Indígena de Saúde (AIS) e uma pessoa gestante (fictícias)
INSERT INTO usuarios (id, nome, nome_social, email, senha_hash, perfil, unidade_id, microarea) VALUES
(31, 'Kaique Batista',  NULL, 'ais2@demo.com',     @h, 'agente',   3, 'ALD-02'),
(32, 'Potira Lopes',  NULL, 'ais3@demo.com',     @h, 'agente',   3, 'ALD-03'),
(34, 'Edson Pereira', NULL, 'agente-boavista@demo.com', @h, 'agente',     2, 'MA-02'),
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
-- Mais pessoas gestantes: 100 nesta parte, em 6 unidades e 5 regiões (mais 20 no Amapá e no Acre, adiante).
-- Estados do piloto: o de pior proporção de nascidos vivos sem 7 consultas de
-- pré-natal em cada região (SINASC 2025): RR, MA, ES, RS e GO (empatado com o DF).
-- Inclui 5 pessoas trans ou não binárias, uma por região, e indígenas que vivem na cidade.
-- ---------------------------------------------------------------------
INSERT INTO usuarios (id, nome, nome_social, email, senha_hash, perfil, unidade_id, microarea) VALUES
(100, 'Fernanda Oliveira', NULL, 'fernanda.oliveira@demo.com', @h, 'gestante', NULL, NULL),
(101, 'Juliana Matos', NULL, 'juliana.matos@demo.com', @h, 'gestante', NULL, NULL),
(102, 'Daniela Freitas', NULL, 'daniela.freitas@demo.com', @h, 'gestante', NULL, NULL),
(103, 'Bianca Carvalho', NULL, 'bianca.carvalho@demo.com', @h, 'gestante', NULL, NULL),
(161, 'Sueli Andrade', NULL, 'sueli.andrade@demo.com', @h, 'gestante', NULL, NULL),
(162, 'Carolina Mendes', NULL, 'carolina.mendes@demo.com', @h, 'gestante', NULL, NULL),
(163, 'Michele Santana', NULL, 'michele.santana@demo.com', @h, 'gestante', NULL, NULL),
(164, 'Renata Okada', NULL, 'renata.okada@demo.com', @h, 'gestante', NULL, NULL),
(165, 'Gisele Pacheco', NULL, 'gisele.pacheco@demo.com', @h, 'gestante', NULL, NULL),
(104, 'Raimunda Sousa', NULL, 'raimunda.sousa@demo.com', @h, 'gestante', NULL, NULL),
(105, 'Lívia Cardoso', NULL, 'livia.cardoso@demo.com', @h, 'gestante', NULL, NULL),
(106, 'Socorro Barros', NULL, 'socorro.barros@demo.com', @h, 'gestante', NULL, NULL),
(107, 'Thaís Nascimento', NULL, 'thais.nascimento@demo.com', @h, 'gestante', NULL, NULL),
(108, 'Natália Pinheiro', NULL, 'natalia.pinheiro@demo.com', @h, 'gestante', NULL, NULL),
(109, 'Jéssica Monteiro', NULL, 'jessica.monteiro@demo.com', @h, 'gestante', NULL, NULL),
(110, 'Adriana Corrêa', NULL, 'adriana.correa@demo.com', @h, 'gestante', NULL, NULL),
(111, 'Mariana Teixeira', NULL, 'mariana.teixeira@demo.com', @h, 'gestante', NULL, NULL),
(166, 'Ariane Souza', 'Ariel Souza', 'ariel.souza@demo.com', @h, 'gestante', NULL, NULL),
(167, 'Benedita Farias', NULL, 'benedita.farias@demo.com', @h, 'gestante', NULL, NULL),
(168, 'Rosilene Pantoja', NULL, 'rosilene.pantoja@demo.com', @h, 'gestante', NULL, NULL),
(169, 'Jurema Tavares', NULL, 'jurema.tavares@demo.com', @h, 'gestante', NULL, NULL),
(170, 'Keila Monteiro', NULL, 'keila.monteiro@demo.com', @h, 'gestante', NULL, NULL),
(112, 'Moara Cruz', NULL, 'moara.cruz@demo.com', @h, 'gestante', NULL, NULL),
(113, 'Ayla Batista', NULL, 'ayla.batista@demo.com', @h, 'gestante', NULL, NULL),
(114, 'Iraci Lopes', NULL, 'iraci.lopes@demo.com', @h, 'gestante', NULL, NULL),
(115, 'Tainara Silva', NULL, 'tainara.silva@demo.com', @h, 'gestante', NULL, NULL),
(116, 'Nayara Costa', NULL, 'nayara.costa@demo.com', @h, 'gestante', NULL, NULL),
(117, 'Araci Ferreira', NULL, 'araci.ferreira@demo.com', @h, 'gestante', NULL, NULL),
(118, 'Luena Gomes', NULL, 'luena.gomes@demo.com', @h, 'gestante', NULL, NULL),
(171, 'Jupira Santos', NULL, 'jupira.santos@demo.com', @h, 'gestante', NULL, NULL),
(172, 'Inaê Rodrigues', NULL, 'inae.rodrigues@demo.com', @h, 'gestante', NULL, NULL),
(173, 'Francisca Lima', NULL, 'francisca.lima@demo.com', @h, 'gestante', NULL, NULL),
(174, 'Eliane Batalha', NULL, 'eliane.batalha@demo.com', @h, 'gestante', NULL, NULL),
(175, 'Maraisa Cunha', NULL, 'maraisa.cunha@demo.com', @h, 'gestante', NULL, NULL),
(176, 'Lorena Pinto', NULL, 'lorena.pinto@demo.com', @h, 'gestante', NULL, NULL),
(177, 'Ivone Castro', NULL, 'ivone.castro@demo.com', @h, 'gestante', NULL, NULL),
(178, 'Nádia Freire', NULL, 'nadia.freire@demo.com', @h, 'gestante', NULL, NULL),
(179, 'Joelma Araújo', NULL, 'joelma.araujo@demo.com', @h, 'gestante', NULL, NULL),
(180, 'Celina Rocha', NULL, 'celina.rocha@demo.com', @h, 'gestante', NULL, NULL),
(181, 'Graça Nogueira', NULL, 'graca.nogueira@demo.com', @h, 'gestante', NULL, NULL),
(182, 'Ketlen Souza', NULL, 'ketlen.souza@demo.com', @h, 'gestante', NULL, NULL),
(183, 'Andreia Cordeiro', NULL, 'andreia.cordeiro@demo.com', @h, 'gestante', NULL, NULL),
(184, 'Bárbara Siqueira', NULL, 'barbara.siqueira@demo.com', @h, 'gestante', NULL, NULL),
(119, 'Cícera Albuquerque', NULL, 'cicera.albuquerque@demo.com', @h, 'gestante', NULL, NULL),
(120, 'Edileuza Ramos', NULL, 'edileuza.ramos@demo.com', @h, 'gestante', NULL, NULL),
(121, 'Rayssa Lins', NULL, 'rayssa.lins@demo.com', @h, 'gestante', NULL, NULL),
(122, 'Josefa Brandão', NULL, 'josefa.brandao@demo.com', @h, 'gestante', NULL, NULL),
(123, 'Kelly Araújo', NULL, 'kelly.araujo@demo.com', @h, 'gestante', NULL, NULL),
(124, 'Amanda Cavalcanti', NULL, 'amanda.cavalcanti@demo.com', @h, 'gestante', NULL, NULL),
(125, 'Vanessa Silva', NULL, 'vanessa.silva@demo.com', @h, 'gestante', NULL, NULL),
(126, 'Laura Moraes', 'Lucas Moraes', 'lucas.moraes@demo.com', @h, 'gestante', NULL, NULL),
(185, 'Valdirene Lins', NULL, 'valdirene.lins@demo.com', @h, 'gestante', NULL, NULL),
(186, 'Mirela Tavares', NULL, 'mirela.tavares@demo.com', @h, 'gestante', NULL, NULL),
(187, 'Rebeca Galvão', NULL, 'rebeca.galvao@demo.com', @h, 'gestante', NULL, NULL),
(188, 'Poliana Queiroz', NULL, 'poliana.queiroz@demo.com', @h, 'gestante', NULL, NULL),
(189, 'Dayane Ferraz', NULL, 'dayane.ferraz@demo.com', @h, 'gestante', NULL, NULL),
(190, 'Laís Vasconcelos', NULL, 'lais.vasconcelos@demo.com', @h, 'gestante', NULL, NULL),
(127, 'Kátia Rezende', NULL, 'katia.rezende@demo.com', @h, 'gestante', NULL, NULL),
(128, 'Patrícia Borges', NULL, 'patricia.borges@demo.com', @h, 'gestante', NULL, NULL),
(129, 'Simone Dias', NULL, 'simone.dias@demo.com', @h, 'gestante', NULL, NULL),
(130, 'Letícia Campos', NULL, 'leticia.campos@demo.com', @h, 'gestante', NULL, NULL),
(131, 'Débora Machado', NULL, 'debora.machado@demo.com', @h, 'gestante', NULL, NULL),
(132, 'Rosângela Pires', NULL, 'rosangela.pires@demo.com', @h, 'gestante', NULL, NULL),
(133, 'Ingrid Vieira', NULL, 'ingrid.vieira@demo.com', @h, 'gestante', NULL, NULL),
(134, 'Elaine Fonseca', NULL, 'elaine.fonseca@demo.com', @h, 'gestante', NULL, NULL),
(191, 'Tamires Rezende', 'Theo Rezende', 'theo.rezende@demo.com', @h, 'gestante', NULL, NULL),
(192, 'Marlene Batista', NULL, 'marlene.batista@demo.com', @h, 'gestante', NULL, NULL),
(193, 'Stephanie Borba', NULL, 'stephanie.borba@demo.com', @h, 'gestante', NULL, NULL),
(194, 'Viviane Godoy', NULL, 'viviane.godoy@demo.com', @h, 'gestante', NULL, NULL),
(195, 'Raquel Assis', NULL, 'raquel.assis@demo.com', @h, 'gestante', NULL, NULL),
(135, 'Franciele Becker', NULL, 'franciele.becker@demo.com', @h, 'gestante', NULL, NULL),
(136, 'Jaqueline Silveira', NULL, 'jaqueline.silveira@demo.com', @h, 'gestante', NULL, NULL),
(137, 'Bruna Hoffmann', NULL, 'bruna.hoffmann@demo.com', @h, 'gestante', NULL, NULL),
(138, 'Tatiane Rocha', NULL, 'tatiane.rocha@demo.com', @h, 'gestante', NULL, NULL),
(139, 'Cristiane Lopes', NULL, 'cristiane.lopes@demo.com', @h, 'gestante', NULL, NULL),
(140, 'Sheila Pereira', NULL, 'sheila.pereira@demo.com', @h, 'gestante', NULL, NULL),
(141, 'Gabriele Kunz', NULL, 'gabriele.kunz@demo.com', @h, 'gestante', NULL, NULL),
(142, 'Aline Fagundes', NULL, 'aline.fagundes@demo.com', @h, 'gestante', NULL, NULL),
(196, 'Camile Weber', 'Kai Weber', 'kai.weber@demo.com', @h, 'gestante', NULL, NULL),
(197, 'Luciana Bittencourt', NULL, 'luciana.bittencourt@demo.com', @h, 'gestante', NULL, NULL),
(198, 'Daiane Correa', NULL, 'daiane.correa@demo.com', @h, 'gestante', NULL, NULL),
(199, 'Morgana Fiorentin', NULL, 'morgana.fiorentin@demo.com', @h, 'gestante', NULL, NULL),
(200, 'Paola Schuster', NULL, 'paola.schuster@demo.com', @h, 'gestante', NULL, NULL);

INSERT INTO gestantes
(id, usuario_id, unidade_id, telefone, endereco, bairro, microarea, data_nascimento, dum, raca_cor, escolaridade, identidade_genero, trabalho, cadunico, bolsa_familia) VALUES
(18, 100, 1, '(27) 90000-0018', 'Rua Jasmim, 896', 'Jardim das Flores', 'MA-03', DATE_SUB(CURDATE(), INTERVAL 26 YEAR), DATE_SUB(CURDATE(), INTERVAL 30 WEEK), 'parda', 'medio', 'mulher cis', 'clt', 0, 0),
(19, 101, 1, '(27) 90000-0019', 'Rua Azaleia, 199', 'Jardim das Flores', 'MA-03', DATE_SUB(CURDATE(), INTERVAL 21 YEAR), DATE_SUB(CURDATE(), INTERVAL 8 WEEK), 'branca', 'medio', 'mulher cis', 'informal', 1, 0),
(20, 102, 1, '(27) 90000-0020', 'Rua Jasmim, 654', 'Jardim das Flores', 'MA-04', DATE_SUB(CURDATE(), INTERVAL 38 YEAR), DATE_SUB(CURDATE(), INTERVAL 33 WEEK), 'preta', 'superior', 'mulher cis', 'clt', 0, 0),
(21, 103, 1, '(27) 90000-0021', 'Rua Begônia, 619', 'Jardim das Flores', 'MA-03', DATE_SUB(CURDATE(), INTERVAL 18 YEAR), DATE_SUB(CURDATE(), INTERVAL 20 WEEK), 'parda', 'fundamental', 'mulher cis', 'estudante', 1, 1),
(61, 161, 1, '(27) 90000-0061', 'Rua Azaleia, 648', 'Jardim das Flores', 'MA-03', DATE_SUB(CURDATE(), INTERVAL 34 YEAR), DATE_SUB(CURDATE(), INTERVAL 26 WEEK), 'parda', 'medio', 'mulher cis', 'domestica', 1, 0),
(62, 162, 1, '(27) 90000-0062', 'Rua Azaleia, 910', 'Jardim das Flores', 'MA-04', DATE_SUB(CURDATE(), INTERVAL 24 YEAR), DATE_SUB(CURDATE(), INTERVAL 17 WEEK), 'branca', 'superior', 'mulher cis', 'clt', 0, 0),
(63, 163, 1, '(27) 90000-0063', 'Rua Begônia, 806', 'Jardim das Flores', 'MA-03', DATE_SUB(CURDATE(), INTERVAL 29 YEAR), DATE_SUB(CURDATE(), INTERVAL 22 WEEK), 'preta', 'medio', 'mulher cis', 'mei_autonoma', 0, 0),
(64, 164, 1, '(27) 90000-0064', 'Rua Jasmim, 615', 'Jardim das Flores', 'MA-04', DATE_SUB(CURDATE(), INTERVAL 31 YEAR), DATE_SUB(CURDATE(), INTERVAL 13 WEEK), 'amarela', 'superior', 'mulher cis', 'clt', 0, 0),
(65, 165, 1, '(27) 90000-0065', 'Rua Azaleia, 665', 'Jardim das Flores', 'MA-03', DATE_SUB(CURDATE(), INTERVAL 20 YEAR), DATE_SUB(CURDATE(), INTERVAL 28 WEEK), 'parda', 'fundamental', 'mulher cis', 'desempregada', 1, 1),
(22, 104, 2, '(95) 90000-0022', 'Rua do Lavrado, 680', 'Vila Esperança', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 29 YEAR), DATE_SUB(CURDATE(), INTERVAL 25 WEEK), 'parda', 'fundamental', 'mulher cis', 'informal', 1, 1),
(23, 105, 2, '(95) 90000-0023', 'Travessa Monte Roraima, 332', 'Vila Esperança', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 23 YEAR), DATE_SUB(CURDATE(), INTERVAL 14 WEEK), 'parda', 'medio', 'mulher cis', 'clt', 0, 0),
(24, 106, 2, '(95) 90000-0024', 'Travessa Monte Roraima, 40', 'Vila Esperança', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 34 YEAR), DATE_SUB(CURDATE(), INTERVAL 36 WEEK), 'parda', 'fundamental', 'mulher cis', 'nao_trabalha', 1, 1),
(25, 107, 2, '(95) 90000-0025', 'Rua dos Buritis, 877', 'Vila Esperança', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 19 YEAR), DATE_SUB(CURDATE(), INTERVAL 18 WEEK), 'preta', 'medio', 'mulher cis', 'estudante', 1, 1),
(26, 108, 2, '(95) 90000-0026', 'Rua Caimbé, 959', 'Vila Esperança', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 27 YEAR), DATE_SUB(CURDATE(), INTERVAL 22 WEEK), 'branca', 'superior', 'mulher cis', 'clt', 0, 0),
(27, 109, 2, '(95) 90000-0027', 'Rua do Lavrado, 84', 'Vila Esperança', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 16 YEAR), DATE_SUB(CURDATE(), INTERVAL 16 WEEK), 'parda', 'fundamental', 'mulher cis', 'estudante', 1, 1),
(28, 110, 2, '(95) 90000-0028', 'Rua Caimbé, 807', 'Vila Esperança', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 31 YEAR), DATE_SUB(CURDATE(), INTERVAL 28 WEEK), 'parda', 'medio', 'mulher cis', 'informal', 1, 0),
(29, 111, 2, '(95) 90000-0029', 'Travessa Monte Roraima, 350', 'Vila Esperança', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 24 YEAR), DATE_SUB(CURDATE(), INTERVAL 11 WEEK), 'branca', 'medio', 'mulher cis', 'clt', 0, 0),
(66, 166, 2, '(95) 90000-0066', 'Rua do Lavrado, 786', 'Vila Esperança', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 26 YEAR), DATE_SUB(CURDATE(), INTERVAL 21 WEEK), 'parda', 'superior', 'pessoa não binária', 'mei_autonoma', 0, 0),
(67, 167, 2, '(95) 90000-0067', 'Rua dos Buritis, 21', 'Vila Esperança', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 33 YEAR), DATE_SUB(CURDATE(), INTERVAL 31 WEEK), 'preta', 'fundamental', 'mulher cis', 'informal', 1, 1),
(68, 168, 2, '(95) 90000-0068', 'Rua Caimbé, 468', 'Vila Esperança', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 28 YEAR), DATE_SUB(CURDATE(), INTERVAL 15 WEEK), 'parda', 'medio', 'mulher cis', 'clt', 0, 0),
(69, 169, 2, '(95) 90000-0069', 'Rua Caimbé, 439', 'Vila Esperança', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 22 YEAR), DATE_SUB(CURDATE(), INTERVAL 19 WEEK), 'indigena', 'medio', 'mulher cis', 'estudante', 1, 1),
(70, 170, 2, '(95) 90000-0070', 'Rua do Lavrado, 440', 'Vila Esperança', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 19 YEAR), DATE_SUB(CURDATE(), INTERVAL 24 WEEK), 'parda', 'fundamental', 'mulher cis', 'desempregada', 1, 0),
(30, 112, 3, NULL, 'Aldeia Água Clara', 'Terra Indígena Rio Claro', 'ALD-01', DATE_SUB(CURDATE(), INTERVAL 20 YEAR), DATE_SUB(CURDATE(), INTERVAL 19 WEEK), 'indigena', 'fundamental', 'mulher cis', 'nao_trabalha', 1, 1),
(31, 113, 3, NULL, 'Aldeia Água Clara', 'Terra Indígena Rio Claro', 'ALD-01', DATE_SUB(CURDATE(), INTERVAL 24 YEAR), DATE_SUB(CURDATE(), INTERVAL 27 WEEK), 'indigena', 'fundamental', 'mulher cis', 'nao_trabalha', 1, 1),
(32, 114, 3, '(95) 90000-0032', 'Aldeia Boa Esperança', 'Terra Indígena Rio Claro', 'ALD-02', DATE_SUB(CURDATE(), INTERVAL 31 YEAR), DATE_SUB(CURDATE(), INTERVAL 33 WEEK), 'indigena', 'fundamental', 'mulher cis', 'nao_trabalha', 1, 1),
(33, 115, 3, NULL, 'Aldeia Boa Esperança', 'Terra Indígena Rio Claro', 'ALD-02', DATE_SUB(CURDATE(), INTERVAL 17 YEAR), DATE_SUB(CURDATE(), INTERVAL 9 WEEK), 'indigena', 'fundamental', 'mulher cis', 'estudante', 1, 1),
(34, 116, 3, '(95) 90000-0034', 'Aldeia Igarapé Azul', 'Terra Indígena Rio Claro', 'ALD-03', DATE_SUB(CURDATE(), INTERVAL 28 YEAR), DATE_SUB(CURDATE(), INTERVAL 23 WEEK), 'indigena', 'medio', 'mulher cis', 'nao_trabalha', 1, 0),
(35, 117, 3, NULL, 'Aldeia Igarapé Azul', 'Terra Indígena Rio Claro', 'ALD-03', DATE_SUB(CURDATE(), INTERVAL 35 YEAR), DATE_SUB(CURDATE(), INTERVAL 35 WEEK), 'indigena', 'fundamental', 'mulher cis', 'nao_trabalha', 1, 1),
(36, 118, 3, NULL, 'Aldeia Água Clara', 'Terra Indígena Rio Claro', 'ALD-01', DATE_SUB(CURDATE(), INTERVAL 22 YEAR), DATE_SUB(CURDATE(), INTERVAL 15 WEEK), 'indigena', 'medio', 'mulher cis', 'nao_trabalha', 1, 1),
(71, 171, 3, NULL, 'Aldeia Boa Esperança', 'Terra Indígena Rio Claro', 'ALD-02', DATE_SUB(CURDATE(), INTERVAL 27 YEAR), DATE_SUB(CURDATE(), INTERVAL 29 WEEK), 'indigena', 'fundamental', 'mulher cis', 'nao_trabalha', 1, 1),
(72, 172, 3, '(95) 90000-0072', 'Aldeia Igarapé Azul', 'Terra Indígena Rio Claro', 'ALD-03', DATE_SUB(CURDATE(), INTERVAL 19 YEAR), DATE_SUB(CURDATE(), INTERVAL 12 WEEK), 'indigena', 'medio', 'mulher cis', 'estudante', 1, 1),
(73, 173, 2, NULL, 'Vicinal 14, zona rural', 'Vila Esperança', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 30 YEAR), DATE_SUB(CURDATE(), INTERVAL 26 WEEK), 'parda', 'fundamental', 'mulher cis', 'informal', 1, 1),
(74, 174, 4, '(98) 90000-0074', 'Rua dos Azulejos, 862', 'Lagoa Azul', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 27 YEAR), DATE_SUB(CURDATE(), INTERVAL 20 WEEK), 'parda', 'medio', 'mulher cis', 'clt', 0, 0),
(75, 175, 3, NULL, 'Aldeia Boa Esperança', 'Terra Indígena Rio Claro', 'ALD-02', DATE_SUB(CURDATE(), INTERVAL 21 YEAR), DATE_SUB(CURDATE(), INTERVAL 17 WEEK), 'indigena', 'medio', 'mulher cis', 'estudante', 1, 1),
(76, 176, 2, '(95) 90000-0076', 'Travessa Monte Roraima, 940', 'Vila Esperança', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 33 YEAR), DATE_SUB(CURDATE(), INTERVAL 32 WEEK), 'branca', 'superior', 'mulher cis', 'clt', 0, 0),
(77, 177, 4, '(98) 90000-0077', 'Rua do Bumba-boi, 713', 'Lagoa Azul', 'MA-03', DATE_SUB(CURDATE(), INTERVAL 38 YEAR), DATE_SUB(CURDATE(), INTERVAL 23 WEEK), 'parda', 'fundamental', 'mulher cis', 'nao_trabalha', 1, 1),
(78, 178, 2, '(95) 90000-0078', 'Rua dos Buritis, 441', 'Vila Esperança', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 25 YEAR), DATE_SUB(CURDATE(), INTERVAL 14 WEEK), 'parda', 'medio', 'mulher cis', 'mei_autonoma', 0, 0),
(79, 179, 4, '(98) 90000-0079', 'Rua da Juçara, 49', 'Lagoa Azul', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 29 YEAR), DATE_SUB(CURDATE(), INTERVAL 30 WEEK), 'preta', 'medio', 'mulher cis', 'domestica', 1, 0),
(80, 180, 3, NULL, 'Aldeia Igarapé Azul', 'Terra Indígena Rio Claro', 'ALD-03', DATE_SUB(CURDATE(), INTERVAL 24 YEAR), DATE_SUB(CURDATE(), INTERVAL 11 WEEK), 'indigena', 'fundamental', 'mulher cis', 'informal', 1, 1),
(81, 181, 2, NULL, 'Vicinal 2, zona rural', 'Vila Esperança', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 36 YEAR), DATE_SUB(CURDATE(), INTERVAL 34 WEEK), 'parda', 'fundamental', 'mulher cis', 'nao_trabalha', 1, 1),
(82, 182, 4, '(98) 90000-0082', 'Rua do Bumba-boi, 243', 'Lagoa Azul', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 17 YEAR), DATE_SUB(CURDATE(), INTERVAL 21 WEEK), 'parda', 'fundamental', 'mulher cis', 'estudante', 1, 1),
(83, 183, 2, '(95) 90000-0083', 'Rua dos Buritis, 296', 'Vila Esperança', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 31 YEAR), DATE_SUB(CURDATE(), INTERVAL 27 WEEK), 'branca', 'medio', 'mulher cis', 'clt', 0, 0),
(84, 184, 3, NULL, 'Aldeia Água Clara', 'Terra Indígena Rio Claro', 'ALD-01', DATE_SUB(CURDATE(), INTERVAL 23 YEAR), DATE_SUB(CURDATE(), INTERVAL 7 WEEK), 'indigena', 'medio', 'mulher cis', 'nao_trabalha', 1, 0),
(37, 119, 4, '(98) 90000-0037', 'Rua dos Azulejos, 466', 'Lagoa Azul', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 27 YEAR), DATE_SUB(CURDATE(), INTERVAL 21 WEEK), 'parda', 'fundamental', 'mulher cis', 'informal', 1, 1),
(38, 120, 4, '(98) 90000-0038', 'Rua do Bumba-boi, 298', 'Lagoa Azul', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 33 YEAR), DATE_SUB(CURDATE(), INTERVAL 29 WEEK), 'preta', 'medio', 'mulher cis', 'domestica', 1, 0),
(39, 121, 4, '(98) 90000-0039', 'Travessa Tambor de Crioula, 151', 'Lagoa Azul', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 20 YEAR), DATE_SUB(CURDATE(), INTERVAL 13 WEEK), 'parda', 'medio', 'mulher cis', 'estudante', 0, 0),
(40, 122, 4, '(98) 90000-0040', 'Travessa Tambor de Crioula, 682', 'Lagoa Azul', 'MA-03', DATE_SUB(CURDATE(), INTERVAL 36 YEAR), DATE_SUB(CURDATE(), INTERVAL 34 WEEK), 'parda', 'fundamental', 'mulher cis', 'nao_trabalha', 1, 1),
(41, 123, 4, '(98) 90000-0041', 'Travessa Tambor de Crioula, 727', 'Lagoa Azul', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 25 YEAR), DATE_SUB(CURDATE(), INTERVAL 17 WEEK), 'preta', 'medio', 'mulher cis', 'clt', 0, 0),
(42, 124, 4, '(98) 90000-0042', 'Rua da Juçara, 31', 'Lagoa Azul', 'MA-03', DATE_SUB(CURDATE(), INTERVAL 30 YEAR), DATE_SUB(CURDATE(), INTERVAL 24 WEEK), 'branca', 'superior', 'mulher cis', 'clt', 0, 0),
(43, 125, 4, '(98) 90000-0043', 'Travessa Tambor de Crioula, 336', 'Lagoa Azul', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 22 YEAR), DATE_SUB(CURDATE(), INTERVAL 9 WEEK), 'parda', 'medio', 'mulher cis', 'informal', 1, 0),
(44, 126, 4, '(98) 90000-0044', 'Rua do Bumba-boi, 84', 'Lagoa Azul', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 28 YEAR), DATE_SUB(CURDATE(), INTERVAL 19 WEEK), 'branca', 'superior', 'homem trans', 'clt', 0, 0),
(85, 185, 4, '(98) 90000-0085', 'Travessa Tambor de Crioula, 764', 'Lagoa Azul', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 32 YEAR), DATE_SUB(CURDATE(), INTERVAL 28 WEEK), 'parda', 'fundamental', 'mulher cis', 'informal', 1, 1),
(86, 186, 4, '(98) 90000-0086', 'Rua da Juçara, 711', 'Lagoa Azul', 'MA-03', DATE_SUB(CURDATE(), INTERVAL 24 YEAR), DATE_SUB(CURDATE(), INTERVAL 16 WEEK), 'preta', 'medio', 'mulher cis', 'clt', 0, 0),
(87, 187, 4, '(98) 90000-0087', 'Rua dos Azulejos, 976', 'Lagoa Azul', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 15 YEAR), DATE_SUB(CURDATE(), INTERVAL 18 WEEK), 'parda', 'fundamental', 'mulher cis', 'estudante', 1, 1),
(88, 188, 4, '(98) 90000-0088', 'Rua da Juçara, 649', 'Lagoa Azul', 'MA-03', DATE_SUB(CURDATE(), INTERVAL 29 YEAR), DATE_SUB(CURDATE(), INTERVAL 25 WEEK), 'branca', 'medio', 'mulher cis', 'mei_autonoma', 0, 0),
(89, 189, 4, '(98) 90000-0089', 'Rua da Juçara, 92', 'Lagoa Azul', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 26 YEAR), DATE_SUB(CURDATE(), INTERVAL 31 WEEK), 'preta', 'fundamental', 'mulher cis', 'desempregada', 1, 1),
(90, 190, 4, '(98) 90000-0090', 'Travessa Tambor de Crioula, 407', 'Lagoa Azul', 'MA-03', DATE_SUB(CURDATE(), INTERVAL 33 YEAR), DATE_SUB(CURDATE(), INTERVAL 12 WEEK), 'branca', 'superior', 'mulher cis', 'clt', 0, 0),
(45, 127, 5, '(62) 90000-0045', 'Rua Jatobá, 461', 'Setor Cerrado', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 32 YEAR), DATE_SUB(CURDATE(), INTERVAL 27 WEEK), 'parda', 'medio', 'mulher cis', 'clt', 0, 0),
(46, 128, 5, '(62) 90000-0046', 'Rua Buriti, 327', 'Setor Cerrado', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 24 YEAR), DATE_SUB(CURDATE(), INTERVAL 19 WEEK), 'branca', 'medio', 'mulher cis', 'clt', 0, 0),
(47, 129, 5, '(62) 90000-0047', 'Rua Jatobá, 32', 'Setor Cerrado', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 29 YEAR), DATE_SUB(CURDATE(), INTERVAL 31 WEEK), 'preta', 'fundamental', 'mulher cis', 'informal', 1, 1),
(48, 130, 5, '(62) 90000-0048', 'Rua Baru, 927', 'Setor Cerrado', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 19 YEAR), DATE_SUB(CURDATE(), INTERVAL 12 WEEK), 'parda', 'medio', 'mulher cis', 'estudante', 1, 1),
(49, 131, 5, '(62) 90000-0049', 'Rua Baru, 318', 'Setor Cerrado', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 37 YEAR), DATE_SUB(CURDATE(), INTERVAL 37 WEEK), 'branca', 'superior', 'mulher cis', 'clt', 0, 0),
(50, 132, 5, '(62) 90000-0050', 'Rua Jatobá, 691', 'Setor Cerrado', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 26 YEAR), DATE_SUB(CURDATE(), INTERVAL 22 WEEK), 'parda', 'fundamental', 'mulher cis', 'domestica', 1, 0),
(51, 133, 5, '(62) 90000-0051', 'Alameda Cagaita, 911', 'Setor Cerrado', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 21 YEAR), DATE_SUB(CURDATE(), INTERVAL 16 WEEK), 'parda', 'medio', 'mulher cis', 'informal', 1, 0),
(52, 134, 5, '(62) 90000-0052', 'Rua Jatobá, 234', 'Setor Cerrado', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 30 YEAR), DATE_SUB(CURDATE(), INTERVAL 10 WEEK), 'branca', 'superior', 'mulher cis', 'mei_autonoma', 0, 0),
(91, 191, 5, '(62) 90000-0091', 'Rua Baru, 224', 'Setor Cerrado', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 27 YEAR), DATE_SUB(CURDATE(), INTERVAL 23 WEEK), 'parda', 'medio', 'homem trans', 'clt', 0, 0),
(92, 192, 5, '(62) 90000-0092', 'Rua Baru, 867', 'Setor Cerrado', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 35 YEAR), DATE_SUB(CURDATE(), INTERVAL 29 WEEK), 'preta', 'fundamental', 'mulher cis', 'nao_trabalha', 1, 1),
(93, 193, 5, '(62) 90000-0093', 'Rua Buriti, 471', 'Setor Cerrado', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 22 YEAR), DATE_SUB(CURDATE(), INTERVAL 14 WEEK), 'branca', 'medio', 'mulher cis', 'estudante', 0, 0),
(94, 194, 5, '(62) 90000-0094', 'Alameda Cagaita, 860', 'Setor Cerrado', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 31 YEAR), DATE_SUB(CURDATE(), INTERVAL 33 WEEK), 'parda', 'medio', 'mulher cis', 'clt', 0, 0),
(95, 195, 5, '(62) 90000-0095', 'Rua Baru, 86', 'Setor Cerrado', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 18 YEAR), DATE_SUB(CURDATE(), INTERVAL 20 WEEK), 'preta', 'fundamental', 'mulher cis', 'desempregada', 1, 1),
(53, 135, 6, '(51) 90000-0053', 'Rua Bergamota, 704', 'Vale do Sul', 'MA-05', DATE_SUB(CURDATE(), INTERVAL 27 YEAR), DATE_SUB(CURDATE(), INTERVAL 23 WEEK), 'branca', 'medio', 'mulher cis', 'clt', 0, 0),
(54, 136, 6, '(51) 90000-0054', 'Rua Bergamota, 666', 'Vale do Sul', 'MA-05', DATE_SUB(CURDATE(), INTERVAL 22 YEAR), DATE_SUB(CURDATE(), INTERVAL 18 WEEK), 'parda', 'medio', 'mulher cis', 'informal', 1, 1),
(55, 137, 6, '(51) 90000-0055', 'Travessa Coxilha, 204', 'Vale do Sul', 'MA-04', DATE_SUB(CURDATE(), INTERVAL 31 YEAR), DATE_SUB(CURDATE(), INTERVAL 32 WEEK), 'branca', 'superior', 'mulher cis', 'clt', 0, 0),
(56, 138, 6, '(51) 90000-0056', 'Rua Bergamota, 655', 'Vale do Sul', 'MA-05', DATE_SUB(CURDATE(), INTERVAL 18 YEAR), DATE_SUB(CURDATE(), INTERVAL 14 WEEK), 'preta', 'fundamental', 'mulher cis', 'estudante', 1, 1),
(57, 139, 6, '(51) 90000-0057', 'Rua Butiá, 89', 'Vale do Sul', 'MA-05', DATE_SUB(CURDATE(), INTERVAL 34 YEAR), DATE_SUB(CURDATE(), INTERVAL 26 WEEK), 'branca', 'medio', 'mulher cis', 'domestica', 1, 0),
(58, 140, 6, '(51) 90000-0058', 'Rua Butiá, 192', 'Vale do Sul', 'MA-04', DATE_SUB(CURDATE(), INTERVAL 25 YEAR), DATE_SUB(CURDATE(), INTERVAL 30 WEEK), 'parda', 'medio', 'mulher cis', 'clt', 0, 0),
(59, 141, 6, '(51) 90000-0059', 'Rua Pinhão, 288', 'Vale do Sul', 'MA-05', DATE_SUB(CURDATE(), INTERVAL 29 YEAR), DATE_SUB(CURDATE(), INTERVAL 11 WEEK), 'branca', 'superior', 'mulher cis', 'mei_autonoma', 0, 0),
(60, 142, 6, '(51) 90000-0060', 'Rua Pinhão, 412', 'Vale do Sul', 'MA-05', DATE_SUB(CURDATE(), INTERVAL 23 YEAR), DATE_SUB(CURDATE(), INTERVAL 35 WEEK), 'preta', 'medio', 'mulher cis', 'informal', 1, 1),
(96, 196, 6, '(51) 90000-0096', 'Rua Bergamota, 395', 'Vale do Sul', 'MA-05', DATE_SUB(CURDATE(), INTERVAL 30 YEAR), DATE_SUB(CURDATE(), INTERVAL 20 WEEK), 'branca', 'superior', 'pessoa não binária', 'mei_autonoma', 0, 0),
(97, 197, 6, '(51) 90000-0097', 'Rua Butiá, 484', 'Vale do Sul', 'MA-04', DATE_SUB(CURDATE(), INTERVAL 28 YEAR), DATE_SUB(CURDATE(), INTERVAL 27 WEEK), 'branca', 'medio', 'mulher cis', 'clt', 0, 0),
(98, 198, 6, '(51) 90000-0098', 'Rua Pinhão, 258', 'Vale do Sul', 'MA-05', DATE_SUB(CURDATE(), INTERVAL 20 YEAR), DATE_SUB(CURDATE(), INTERVAL 22 WEEK), 'parda', 'fundamental', 'mulher cis', 'desempregada', 1, 1),
(99, 199, 6, '(51) 90000-0099', 'Rua Bergamota, 327', 'Vale do Sul', 'MA-04', DATE_SUB(CURDATE(), INTERVAL 33 YEAR), DATE_SUB(CURDATE(), INTERVAL 15 WEEK), 'branca', 'superior', 'mulher cis', 'clt', 0, 0),
(100, 200, 6, '(51) 90000-0100', 'Rua Butiá, 941', 'Vale do Sul', 'MA-05', DATE_SUB(CURDATE(), INTERVAL 26 YEAR), DATE_SUB(CURDATE(), INTERVAL 9 WEEK), 'branca', 'medio', 'mulher cis', 'informal', 0, 0);

INSERT INTO consultas (gestante_id, numero, data_hora, status, motivo_reagendamento) VALUES
(18, 1, DATE_SUB(CURDATE(), INTERVAL 138 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(18, 2, DATE_SUB(CURDATE(), INTERVAL 111 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(18, 3, DATE_SUB(CURDATE(), INTERVAL 83 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(18, 4, DATE_SUB(CURDATE(), INTERVAL 54 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(18, 5, DATE_SUB(CURDATE(), INTERVAL 26 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(18, 6, DATE_ADD(CURDATE(), INTERVAL 9 DAY) + INTERVAL 10 HOUR, 'confirmada', NULL),
(19, 1, DATE_ADD(CURDATE(), INTERVAL 2 DAY) + INTERVAL 14 HOUR, 'agendada', NULL),
(20, 1, DATE_SUB(CURDATE(), INTERVAL 166 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(20, 2, DATE_SUB(CURDATE(), INTERVAL 141 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(20, 3, DATE_SUB(CURDATE(), INTERVAL 114 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(20, 4, DATE_SUB(CURDATE(), INTERVAL 83 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(20, 5, DATE_SUB(CURDATE(), INTERVAL 56 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(20, 6, DATE_SUB(CURDATE(), INTERVAL 29 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(20, 7, DATE_SUB(CURDATE(), INTERVAL 23 DAY) + INTERVAL 15 HOUR, 'reagendada', 'horario'),
(20, 7, DATE_SUB(CURDATE(), INTERVAL 16 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(20, 8, DATE_ADD(CURDATE(), INTERVAL 12 DAY) + INTERVAL 15 HOUR, 'agendada', NULL),
(21, 1, DATE_SUB(CURDATE(), INTERVAL 62 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(21, 2, DATE_SUB(CURDATE(), INTERVAL 34 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(21, 3, DATE_SUB(CURDATE(), INTERVAL 10 DAY) + INTERVAL 11 HOUR, 'falta', NULL),
(61, 1, DATE_SUB(CURDATE(), INTERVAL 121 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(61, 2, DATE_SUB(CURDATE(), INTERVAL 89 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(61, 3, DATE_SUB(CURDATE(), INTERVAL 65 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(61, 4, DATE_SUB(CURDATE(), INTERVAL 37 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(61, 5, DATE_SUB(CURDATE(), INTERVAL 16 DAY) + INTERVAL 11 HOUR, 'reagendada', 'trabalho'),
(61, 5, DATE_SUB(CURDATE(), INTERVAL 9 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(61, 6, DATE_ADD(CURDATE(), INTERVAL 5 DAY) + INTERVAL 11 HOUR, 'agendada', NULL),
(62, 1, DATE_SUB(CURDATE(), INTERVAL 50 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(62, 2, DATE_SUB(CURDATE(), INTERVAL 19 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(62, 3, DATE_ADD(CURDATE(), INTERVAL 4 DAY) + INTERVAL 16 HOUR, 'confirmada', NULL),
(63, 1, DATE_SUB(CURDATE(), INTERVAL 62 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(63, 2, DATE_SUB(CURDATE(), INTERVAL 35 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(63, 3, DATE_SUB(CURDATE(), INTERVAL 12 DAY) + INTERVAL 13 HOUR, 'falta', NULL),
(63, 4, DATE_ADD(CURDATE(), INTERVAL 3 DAY) + INTERVAL 13 HOUR, 'confirmada', NULL),
(64, 1, DATE_SUB(CURDATE(), INTERVAL 36 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(64, 2, DATE_SUB(CURDATE(), INTERVAL 5 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(64, 3, DATE_ADD(CURDATE(), INTERVAL 11 DAY) + INTERVAL 8 HOUR, 'agendada', NULL),
(65, 1, DATE_SUB(CURDATE(), INTERVAL 112 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(65, 2, DATE_SUB(CURDATE(), INTERVAL 83 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(65, 3, DATE_SUB(CURDATE(), INTERVAL 58 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(65, 4, DATE_SUB(CURDATE(), INTERVAL 30 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(65, 5, DATE_ADD(CURDATE(), INTERVAL 3 DAY) + INTERVAL 9 HOUR, 'agendada', NULL),
(22, 1, DATE_SUB(CURDATE(), INTERVAL 91 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(22, 2, DATE_SUB(CURDATE(), INTERVAL 62 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(22, 3, DATE_SUB(CURDATE(), INTERVAL 33 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(22, 4, DATE_SUB(CURDATE(), INTERVAL 9 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(22, 5, DATE_ADD(CURDATE(), INTERVAL 6 DAY) + INTERVAL 16 HOUR, 'confirmada', NULL),
(23, 1, DATE_SUB(CURDATE(), INTERVAL 36 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(23, 2, DATE_SUB(CURDATE(), INTERVAL 5 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(23, 3, DATE_ADD(CURDATE(), INTERVAL 4 DAY) + INTERVAL 13 HOUR, 'agendada', NULL),
(24, 1, DATE_SUB(CURDATE(), INTERVAL 177 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(24, 2, DATE_SUB(CURDATE(), INTERVAL 145 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(24, 3, DATE_SUB(CURDATE(), INTERVAL 121 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(24, 4, DATE_SUB(CURDATE(), INTERVAL 90 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(24, 5, DATE_SUB(CURDATE(), INTERVAL 65 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(24, 6, DATE_SUB(CURDATE(), INTERVAL 35 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(24, 7, DATE_SUB(CURDATE(), INTERVAL 20 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(24, 8, DATE_SUB(CURDATE(), INTERVAL 9 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(24, 9, DATE_ADD(CURDATE(), INTERVAL 2 DAY) + INTERVAL 8 HOUR, 'confirmada', NULL),
(25, 1, DATE_SUB(CURDATE(), INTERVAL 58 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(25, 2, DATE_SUB(CURDATE(), INTERVAL 36 DAY) + INTERVAL 9 HOUR, 'reagendada', 'transporte'),
(25, 2, DATE_SUB(CURDATE(), INTERVAL 29 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(25, 3, DATE_ADD(CURDATE(), INTERVAL 11 DAY) + INTERVAL 9 HOUR, 'agendada', NULL),
(26, 1, DATE_SUB(CURDATE(), INTERVAL 100 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(26, 2, DATE_SUB(CURDATE(), INTERVAL 69 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(26, 3, DATE_SUB(CURDATE(), INTERVAL 41 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(26, 4, DATE_SUB(CURDATE(), INTERVAL 13 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(26, 5, DATE_ADD(CURDATE(), INTERVAL 15 DAY) + INTERVAL 10 HOUR, 'agendada', NULL),
(27, 1, DATE_SUB(CURDATE(), INTERVAL 5 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(27, 2, DATE_ADD(CURDATE(), INTERVAL 9 DAY) + INTERVAL 14 HOUR, 'agendada', NULL),
(28, 1, DATE_SUB(CURDATE(), INTERVAL 105 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(28, 2, DATE_SUB(CURDATE(), INTERVAL 77 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(28, 3, DATE_SUB(CURDATE(), INTERVAL 51 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(28, 4, DATE_SUB(CURDATE(), INTERVAL 6 DAY) + INTERVAL 15 HOUR, 'falta', 'transporte'),
(29, 1, DATE_SUB(CURDATE(), INTERVAL 16 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(29, 2, DATE_ADD(CURDATE(), INTERVAL 5 DAY) + INTERVAL 11 HOUR, 'confirmada', NULL),
(66, 1, DATE_SUB(CURDATE(), INTERVAL 79 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(66, 2, DATE_SUB(CURDATE(), INTERVAL 50 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(66, 3, DATE_SUB(CURDATE(), INTERVAL 22 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(66, 4, DATE_ADD(CURDATE(), INTERVAL 8 DAY) + INTERVAL 10 HOUR, 'confirmada', NULL),
(67, 1, DATE_SUB(CURDATE(), INTERVAL 142 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(67, 2, DATE_SUB(CURDATE(), INTERVAL 111 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(67, 3, DATE_SUB(CURDATE(), INTERVAL 83 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(67, 4, DATE_SUB(CURDATE(), INTERVAL 57 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(67, 5, DATE_SUB(CURDATE(), INTERVAL 12 DAY) + INTERVAL 14 HOUR, 'reagendada', 'filhos'),
(67, 5, DATE_SUB(CURDATE(), INTERVAL 4 DAY) + INTERVAL 14 HOUR, 'falta', NULL),
(68, 1, DATE_SUB(CURDATE(), INTERVAL 40 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(68, 2, DATE_SUB(CURDATE(), INTERVAL 22 DAY) + INTERVAL 15 HOUR, 'reagendada', 'trabalho'),
(68, 2, DATE_SUB(CURDATE(), INTERVAL 15 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(68, 3, DATE_ADD(CURDATE(), INTERVAL 7 DAY) + INTERVAL 15 HOUR, 'agendada', NULL),
(69, 1, DATE_SUB(CURDATE(), INTERVAL 48 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(69, 2, DATE_SUB(CURDATE(), INTERVAL 23 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(69, 3, DATE_ADD(CURDATE(), INTERVAL 13 DAY) + INTERVAL 11 HOUR, 'confirmada', NULL),
(70, 1, DATE_SUB(CURDATE(), INTERVAL 71 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(70, 2, DATE_SUB(CURDATE(), INTERVAL 44 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(70, 3, DATE_SUB(CURDATE(), INTERVAL 9 DAY) + INTERVAL 13 HOUR, 'falta', NULL),
(70, 4, DATE_ADD(CURDATE(), INTERVAL 10 DAY) + INTERVAL 16 HOUR, 'agendada', NULL),
(30, 1, DATE_SUB(CURDATE(), INTERVAL 56 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(30, 2, DATE_SUB(CURDATE(), INTERVAL 26 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(30, 3, DATE_ADD(CURDATE(), INTERVAL 13 DAY) + INTERVAL 16 HOUR, 'agendada', NULL),
(31, 1, DATE_SUB(CURDATE(), INTERVAL 105 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(31, 2, DATE_SUB(CURDATE(), INTERVAL 79 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(31, 3, DATE_SUB(CURDATE(), INTERVAL 50 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(31, 4, DATE_SUB(CURDATE(), INTERVAL 14 DAY) + INTERVAL 13 HOUR, 'falta', NULL),
(31, 5, DATE_ADD(CURDATE(), INTERVAL 7 DAY) + INTERVAL 13 HOUR, 'confirmada', NULL),
(32, 1, DATE_SUB(CURDATE(), INTERVAL 162 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(32, 2, DATE_SUB(CURDATE(), INTERVAL 132 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(32, 3, DATE_SUB(CURDATE(), INTERVAL 103 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(32, 4, DATE_SUB(CURDATE(), INTERVAL 75 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(32, 5, DATE_SUB(CURDATE(), INTERVAL 51 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(32, 6, DATE_SUB(CURDATE(), INTERVAL 23 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(32, 7, DATE_SUB(CURDATE(), INTERVAL 8 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(32, 8, DATE_ADD(CURDATE(), INTERVAL 8 DAY) + INTERVAL 8 HOUR, 'confirmada', NULL),
(33, 1, DATE_ADD(CURDATE(), INTERVAL 3 DAY) + INTERVAL 9 HOUR, 'agendada', NULL),
(34, 1, DATE_SUB(CURDATE(), INTERVAL 99 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(34, 2, DATE_SUB(CURDATE(), INTERVAL 69 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(34, 3, DATE_SUB(CURDATE(), INTERVAL 42 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(34, 4, DATE_SUB(CURDATE(), INTERVAL 16 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(34, 5, DATE_ADD(CURDATE(), INTERVAL 16 DAY) + INTERVAL 10 HOUR, 'confirmada', NULL),
(35, 1, DATE_SUB(CURDATE(), INTERVAL 159 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(35, 2, DATE_SUB(CURDATE(), INTERVAL 133 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(35, 3, DATE_SUB(CURDATE(), INTERVAL 105 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(35, 4, DATE_SUB(CURDATE(), INTERVAL 76 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(35, 5, DATE_SUB(CURDATE(), INTERVAL 51 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(35, 6, DATE_SUB(CURDATE(), INTERVAL 37 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(35, 7, DATE_SUB(CURDATE(), INTERVAL 23 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(35, 8, DATE_SUB(CURDATE(), INTERVAL 8 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(35, 9, DATE_ADD(CURDATE(), INTERVAL 4 DAY) + INTERVAL 14 HOUR, 'agendada', NULL),
(36, 1, DATE_SUB(CURDATE(), INTERVAL 5 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(36, 2, DATE_ADD(CURDATE(), INTERVAL 10 DAY) + INTERVAL 15 HOUR, 'agendada', NULL),
(71, 1, DATE_SUB(CURDATE(), INTERVAL 127 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(71, 2, DATE_SUB(CURDATE(), INTERVAL 100 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(71, 3, DATE_SUB(CURDATE(), INTERVAL 68 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(71, 4, DATE_SUB(CURDATE(), INTERVAL 42 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(71, 5, DATE_SUB(CURDATE(), INTERVAL 21 DAY) + INTERVAL 13 HOUR, 'reagendada', 'outros'),
(71, 5, DATE_SUB(CURDATE(), INTERVAL 14 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(71, 6, DATE_ADD(CURDATE(), INTERVAL 6 DAY) + INTERVAL 13 HOUR, 'agendada', NULL),
(72, 1, DATE_SUB(CURDATE(), INTERVAL 12 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(72, 2, DATE_ADD(CURDATE(), INTERVAL 12 DAY) + INTERVAL 8 HOUR, 'confirmada', NULL),
(73, 1, DATE_SUB(CURDATE(), INTERVAL 90 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(73, 2, DATE_SUB(CURDATE(), INTERVAL 64 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(73, 3, DATE_SUB(CURDATE(), INTERVAL 33 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(73, 4, DATE_SUB(CURDATE(), INTERVAL 8 DAY) + INTERVAL 9 HOUR, 'falta', NULL),
(74, 1, DATE_SUB(CURDATE(), INTERVAL 75 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(74, 2, DATE_SUB(CURDATE(), INTERVAL 50 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(74, 3, DATE_SUB(CURDATE(), INTERVAL 20 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(74, 4, DATE_ADD(CURDATE(), INTERVAL 7 DAY) + INTERVAL 10 HOUR, 'confirmada', NULL),
(75, 1, DATE_SUB(CURDATE(), INTERVAL 43 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(75, 2, DATE_SUB(CURDATE(), INTERVAL 15 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(75, 3, DATE_ADD(CURDATE(), INTERVAL 5 DAY) + INTERVAL 14 HOUR, 'agendada', NULL),
(76, 1, DATE_SUB(CURDATE(), INTERVAL 155 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(76, 2, DATE_SUB(CURDATE(), INTERVAL 124 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(76, 3, DATE_SUB(CURDATE(), INTERVAL 99 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(76, 4, DATE_SUB(CURDATE(), INTERVAL 71 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(76, 5, DATE_SUB(CURDATE(), INTERVAL 43 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(76, 6, DATE_SUB(CURDATE(), INTERVAL 12 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(76, 7, DATE_ADD(CURDATE(), INTERVAL 3 DAY) + INTERVAL 15 HOUR, 'confirmada', NULL),
(77, 1, DATE_SUB(CURDATE(), INTERVAL 55 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(77, 2, DATE_SUB(CURDATE(), INTERVAL 34 DAY) + INTERVAL 11 HOUR, 'reagendada', 'transporte'),
(77, 2, DATE_SUB(CURDATE(), INTERVAL 27 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(77, 3, DATE_ADD(CURDATE(), INTERVAL 9 DAY) + INTERVAL 11 HOUR, 'agendada', NULL),
(78, 1, DATE_SUB(CURDATE(), INTERVAL 37 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(78, 2, DATE_SUB(CURDATE(), INTERVAL 9 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(78, 3, DATE_ADD(CURDATE(), INTERVAL 13 DAY) + INTERVAL 16 HOUR, 'agendada', NULL),
(79, 1, DATE_SUB(CURDATE(), INTERVAL 124 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(79, 2, DATE_SUB(CURDATE(), INTERVAL 98 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(79, 3, DATE_SUB(CURDATE(), INTERVAL 71 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(79, 4, DATE_SUB(CURDATE(), INTERVAL 41 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(79, 5, DATE_SUB(CURDATE(), INTERVAL 11 DAY) + INTERVAL 13 HOUR, 'falta', NULL),
(79, 6, DATE_ADD(CURDATE(), INTERVAL 10 DAY) + INTERVAL 13 HOUR, 'confirmada', NULL),
(80, 1, DATE_SUB(CURDATE(), INTERVAL 14 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(80, 2, DATE_ADD(CURDATE(), INTERVAL 9 DAY) + INTERVAL 8 HOUR, 'confirmada', NULL),
(81, 1, DATE_SUB(CURDATE(), INTERVAL 160 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(81, 2, DATE_SUB(CURDATE(), INTERVAL 131 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(81, 3, DATE_SUB(CURDATE(), INTERVAL 104 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(81, 4, DATE_SUB(CURDATE(), INTERVAL 77 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(81, 5, DATE_SUB(CURDATE(), INTERVAL 47 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(81, 6, DATE_SUB(CURDATE(), INTERVAL 22 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(81, 7, DATE_SUB(CURDATE(), INTERVAL 9 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(81, 8, DATE_ADD(CURDATE(), INTERVAL 5 DAY) + INTERVAL 9 HOUR, 'confirmada', NULL),
(82, 1, DATE_SUB(CURDATE(), INTERVAL 34 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(82, 2, DATE_SUB(CURDATE(), INTERVAL 5 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(82, 3, DATE_ADD(CURDATE(), INTERVAL 2 DAY) + INTERVAL 10 HOUR, 'agendada', NULL),
(83, 1, DATE_SUB(CURDATE(), INTERVAL 120 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(83, 2, DATE_SUB(CURDATE(), INTERVAL 92 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(83, 3, DATE_SUB(CURDATE(), INTERVAL 65 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(83, 4, DATE_SUB(CURDATE(), INTERVAL 37 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(83, 5, DATE_SUB(CURDATE(), INTERVAL 7 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(83, 6, DATE_ADD(CURDATE(), INTERVAL 14 DAY) + INTERVAL 14 HOUR, 'confirmada', NULL),
(84, 1, DATE_ADD(CURDATE(), INTERVAL 4 DAY) + INTERVAL 15 HOUR, 'agendada', NULL),
(37, 1, DATE_SUB(CURDATE(), INTERVAL 78 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(37, 2, DATE_SUB(CURDATE(), INTERVAL 51 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(37, 3, DATE_SUB(CURDATE(), INTERVAL 23 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(37, 4, DATE_ADD(CURDATE(), INTERVAL 3 DAY) + INTERVAL 11 HOUR, 'confirmada', NULL),
(38, 1, DATE_SUB(CURDATE(), INTERVAL 126 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(38, 2, DATE_SUB(CURDATE(), INTERVAL 96 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(38, 3, DATE_SUB(CURDATE(), INTERVAL 68 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(38, 4, DATE_SUB(CURDATE(), INTERVAL 43 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(38, 5, DATE_SUB(CURDATE(), INTERVAL 16 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(38, 6, DATE_ADD(CURDATE(), INTERVAL 5 DAY) + INTERVAL 16 HOUR, 'agendada', NULL),
(39, 1, DATE_SUB(CURDATE(), INTERVAL 27 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(39, 2, DATE_ADD(CURDATE(), INTERVAL 14 DAY) + INTERVAL 13 HOUR, 'agendada', NULL),
(40, 1, DATE_SUB(CURDATE(), INTERVAL 152 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(40, 2, DATE_SUB(CURDATE(), INTERVAL 124 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(40, 3, DATE_SUB(CURDATE(), INTERVAL 99 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(40, 4, DATE_SUB(CURDATE(), INTERVAL 68 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(40, 5, DATE_SUB(CURDATE(), INTERVAL 44 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(40, 6, DATE_SUB(CURDATE(), INTERVAL 30 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(40, 7, DATE_SUB(CURDATE(), INTERVAL 20 DAY) + INTERVAL 8 HOUR, 'reagendada', 'filhos'),
(40, 7, DATE_SUB(CURDATE(), INTERVAL 13 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(40, 8, DATE_ADD(CURDATE(), INTERVAL 7 DAY) + INTERVAL 8 HOUR, 'agendada', NULL),
(41, 1, DATE_SUB(CURDATE(), INTERVAL 26 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(41, 2, DATE_SUB(CURDATE(), INTERVAL 12 DAY) + INTERVAL 9 HOUR, 'falta', NULL),
(41, 3, DATE_ADD(CURDATE(), INTERVAL 8 DAY) + INTERVAL 9 HOUR, 'confirmada', NULL),
(42, 1, DATE_SUB(CURDATE(), INTERVAL 110 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(42, 2, DATE_SUB(CURDATE(), INTERVAL 86 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(42, 3, DATE_SUB(CURDATE(), INTERVAL 55 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(42, 4, DATE_SUB(CURDATE(), INTERVAL 30 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(42, 5, DATE_ADD(CURDATE(), INTERVAL 18 DAY) + INTERVAL 10 HOUR, 'agendada', NULL),
(43, 1, DATE_ADD(CURDATE(), INTERVAL 6 DAY) + INTERVAL 14 HOUR, 'agendada', NULL),
(44, 1, DATE_SUB(CURDATE(), INTERVAL 65 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(44, 2, DATE_SUB(CURDATE(), INTERVAL 34 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(44, 3, DATE_SUB(CURDATE(), INTERVAL 5 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(44, 4, DATE_ADD(CURDATE(), INTERVAL 11 DAY) + INTERVAL 15 HOUR, 'confirmada', NULL),
(85, 1, DATE_SUB(CURDATE(), INTERVAL 121 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(85, 2, DATE_SUB(CURDATE(), INTERVAL 92 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(85, 3, DATE_SUB(CURDATE(), INTERVAL 63 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(85, 4, DATE_SUB(CURDATE(), INTERVAL 35 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(85, 5, DATE_SUB(CURDATE(), INTERVAL 14 DAY) + INTERVAL 11 HOUR, 'reagendada', 'horario'),
(85, 5, DATE_SUB(CURDATE(), INTERVAL 6 DAY) + INTERVAL 11 HOUR, 'falta', NULL),
(86, 1, DATE_SUB(CURDATE(), INTERVAL 41 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(86, 2, DATE_SUB(CURDATE(), INTERVAL 23 DAY) + INTERVAL 16 HOUR, 'reagendada', 'trabalho'),
(86, 2, DATE_SUB(CURDATE(), INTERVAL 16 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(86, 3, DATE_ADD(CURDATE(), INTERVAL 10 DAY) + INTERVAL 16 HOUR, 'agendada', NULL),
(87, 1, DATE_SUB(CURDATE(), INTERVAL 37 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(87, 2, DATE_SUB(CURDATE(), INTERVAL 6 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(87, 3, DATE_ADD(CURDATE(), INTERVAL 4 DAY) + INTERVAL 13 HOUR, 'confirmada', NULL),
(88, 1, DATE_SUB(CURDATE(), INTERVAL 111 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(88, 2, DATE_SUB(CURDATE(), INTERVAL 83 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(88, 3, DATE_SUB(CURDATE(), INTERVAL 54 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(88, 4, DATE_SUB(CURDATE(), INTERVAL 30 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(88, 5, DATE_ADD(CURDATE(), INTERVAL 15 DAY) + INTERVAL 8 HOUR, 'confirmada', NULL),
(89, 1, DATE_SUB(CURDATE(), INTERVAL 121 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(89, 2, DATE_SUB(CURDATE(), INTERVAL 93 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(89, 3, DATE_SUB(CURDATE(), INTERVAL 63 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(89, 4, DATE_SUB(CURDATE(), INTERVAL 34 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(89, 5, DATE_SUB(CURDATE(), INTERVAL 7 DAY) + INTERVAL 9 HOUR, 'falta', NULL),
(90, 1, DATE_SUB(CURDATE(), INTERVAL 26 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(90, 2, DATE_ADD(CURDATE(), INTERVAL 8 DAY) + INTERVAL 10 HOUR, 'agendada', NULL),
(45, 1, DATE_SUB(CURDATE(), INTERVAL 118 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(45, 2, DATE_SUB(CURDATE(), INTERVAL 89 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(45, 3, DATE_SUB(CURDATE(), INTERVAL 65 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(45, 4, DATE_SUB(CURDATE(), INTERVAL 33 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(45, 5, DATE_SUB(CURDATE(), INTERVAL 5 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(45, 6, DATE_ADD(CURDATE(), INTERVAL 4 DAY) + INTERVAL 11 HOUR, 'confirmada', NULL),
(46, 1, DATE_SUB(CURDATE(), INTERVAL 54 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(46, 2, DATE_SUB(CURDATE(), INTERVAL 37 DAY) + INTERVAL 16 HOUR, 'reagendada', 'trabalho'),
(46, 2, DATE_SUB(CURDATE(), INTERVAL 30 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(46, 3, DATE_ADD(CURDATE(), INTERVAL 6 DAY) + INTERVAL 16 HOUR, 'agendada', NULL),
(47, 1, DATE_SUB(CURDATE(), INTERVAL 134 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(47, 2, DATE_SUB(CURDATE(), INTERVAL 107 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(47, 3, DATE_SUB(CURDATE(), INTERVAL 76 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(47, 4, DATE_SUB(CURDATE(), INTERVAL 47 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(47, 5, DATE_SUB(CURDATE(), INTERVAL 20 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(47, 6, DATE_SUB(CURDATE(), INTERVAL 4 DAY) + INTERVAL 13 HOUR, 'falta', 'filhos'),
(48, 1, DATE_SUB(CURDATE(), INTERVAL 23 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(48, 2, DATE_ADD(CURDATE(), INTERVAL 9 DAY) + INTERVAL 8 HOUR, 'agendada', NULL),
(49, 1, DATE_SUB(CURDATE(), INTERVAL 204 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(49, 2, DATE_SUB(CURDATE(), INTERVAL 173 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(49, 3, DATE_SUB(CURDATE(), INTERVAL 148 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(49, 4, DATE_SUB(CURDATE(), INTERVAL 117 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(49, 5, DATE_SUB(CURDATE(), INTERVAL 92 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(49, 6, DATE_SUB(CURDATE(), INTERVAL 63 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(49, 7, DATE_SUB(CURDATE(), INTERVAL 48 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(49, 8, DATE_SUB(CURDATE(), INTERVAL 34 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(49, 9, DATE_SUB(CURDATE(), INTERVAL 22 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(49, 10, DATE_SUB(CURDATE(), INTERVAL 7 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(49, 11, DATE_ADD(CURDATE(), INTERVAL 2 DAY) + INTERVAL 9 HOUR, 'confirmada', NULL),
(50, 1, DATE_SUB(CURDATE(), INTERVAL 77 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(50, 2, DATE_SUB(CURDATE(), INTERVAL 50 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(50, 3, DATE_SUB(CURDATE(), INTERVAL 27 DAY) + INTERVAL 10 HOUR, 'reagendada', 'horario'),
(50, 3, DATE_SUB(CURDATE(), INTERVAL 20 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(50, 4, DATE_ADD(CURDATE(), INTERVAL 12 DAY) + INTERVAL 10 HOUR, 'agendada', NULL),
(51, 1, DATE_SUB(CURDATE(), INTERVAL 8 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(51, 2, DATE_ADD(CURDATE(), INTERVAL 3 DAY) + INTERVAL 14 HOUR, 'agendada', NULL),
(52, 1, DATE_SUB(CURDATE(), INTERVAL 5 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(52, 2, DATE_ADD(CURDATE(), INTERVAL 20 DAY) + INTERVAL 15 HOUR, 'agendada', NULL),
(91, 1, DATE_SUB(CURDATE(), INTERVAL 85 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(91, 2, DATE_SUB(CURDATE(), INTERVAL 57 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(91, 3, DATE_SUB(CURDATE(), INTERVAL 27 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(91, 4, DATE_ADD(CURDATE(), INTERVAL 6 DAY) + INTERVAL 14 HOUR, 'confirmada', NULL),
(92, 1, DATE_SUB(CURDATE(), INTERVAL 135 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(92, 2, DATE_SUB(CURDATE(), INTERVAL 107 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(92, 3, DATE_SUB(CURDATE(), INTERVAL 77 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(92, 4, DATE_SUB(CURDATE(), INTERVAL 50 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(92, 5, DATE_SUB(CURDATE(), INTERVAL 10 DAY) + INTERVAL 15 HOUR, 'falta', NULL),
(92, 6, DATE_ADD(CURDATE(), INTERVAL 5 DAY) + INTERVAL 15 HOUR, 'agendada', NULL),
(93, 1, DATE_SUB(CURDATE(), INTERVAL 34 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(93, 2, DATE_SUB(CURDATE(), INTERVAL 7 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(93, 3, DATE_ADD(CURDATE(), INTERVAL 10 DAY) + INTERVAL 11 HOUR, 'confirmada', NULL),
(94, 1, DATE_SUB(CURDATE(), INTERVAL 146 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(94, 2, DATE_SUB(CURDATE(), INTERVAL 118 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(94, 3, DATE_SUB(CURDATE(), INTERVAL 89 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(94, 4, DATE_SUB(CURDATE(), INTERVAL 62 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(94, 5, DATE_SUB(CURDATE(), INTERVAL 35 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(94, 6, DATE_SUB(CURDATE(), INTERVAL 19 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(94, 7, DATE_SUB(CURDATE(), INTERVAL 13 DAY) + INTERVAL 16 HOUR, 'reagendada', 'horario'),
(94, 7, DATE_SUB(CURDATE(), INTERVAL 6 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(94, 8, DATE_ADD(CURDATE(), INTERVAL 5 DAY) + INTERVAL 16 HOUR, 'agendada', NULL),
(95, 1, DATE_SUB(CURDATE(), INTERVAL 51 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(95, 2, DATE_SUB(CURDATE(), INTERVAL 21 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(95, 3, DATE_ADD(CURDATE(), INTERVAL 4 DAY) + INTERVAL 13 HOUR, 'agendada', NULL),
(53, 1, DATE_SUB(CURDATE(), INTERVAL 98 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(53, 2, DATE_SUB(CURDATE(), INTERVAL 68 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(53, 3, DATE_SUB(CURDATE(), INTERVAL 42 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(53, 4, DATE_SUB(CURDATE(), INTERVAL 14 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(53, 5, DATE_ADD(CURDATE(), INTERVAL 5 DAY) + INTERVAL 11 HOUR, 'confirmada', NULL),
(54, 1, DATE_SUB(CURDATE(), INTERVAL 57 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(54, 2, DATE_SUB(CURDATE(), INTERVAL 34 DAY) + INTERVAL 16 HOUR, 'reagendada', 'transporte'),
(54, 2, DATE_SUB(CURDATE(), INTERVAL 27 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(54, 3, DATE_ADD(CURDATE(), INTERVAL 8 DAY) + INTERVAL 16 HOUR, 'agendada', NULL),
(55, 1, DATE_SUB(CURDATE(), INTERVAL 170 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(55, 2, DATE_SUB(CURDATE(), INTERVAL 140 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(55, 3, DATE_SUB(CURDATE(), INTERVAL 113 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(55, 4, DATE_SUB(CURDATE(), INTERVAL 85 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(55, 5, DATE_SUB(CURDATE(), INTERVAL 58 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(55, 6, DATE_SUB(CURDATE(), INTERVAL 30 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(55, 7, DATE_SUB(CURDATE(), INTERVAL 13 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(55, 8, DATE_ADD(CURDATE(), INTERVAL 13 DAY) + INTERVAL 13 HOUR, 'agendada', NULL),
(56, 1, DATE_SUB(CURDATE(), INTERVAL 19 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(56, 2, DATE_ADD(CURDATE(), INTERVAL 4 DAY) + INTERVAL 8 HOUR, 'agendada', NULL),
(57, 1, DATE_SUB(CURDATE(), INTERVAL 99 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(57, 2, DATE_SUB(CURDATE(), INTERVAL 71 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(57, 3, DATE_SUB(CURDATE(), INTERVAL 41 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(57, 4, DATE_SUB(CURDATE(), INTERVAL 9 DAY) + INTERVAL 9 HOUR, 'falta', NULL),
(58, 1, DATE_SUB(CURDATE(), INTERVAL 142 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(58, 2, DATE_SUB(CURDATE(), INTERVAL 111 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(58, 3, DATE_SUB(CURDATE(), INTERVAL 82 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(58, 4, DATE_SUB(CURDATE(), INTERVAL 58 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(58, 5, DATE_SUB(CURDATE(), INTERVAL 29 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(58, 6, DATE_ADD(CURDATE(), INTERVAL 1 DAY) + INTERVAL 10 HOUR, 'confirmada', NULL),
(59, 1, DATE_SUB(CURDATE(), INTERVAL 7 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(59, 2, DATE_ADD(CURDATE(), INTERVAL 16 DAY) + INTERVAL 14 HOUR, 'agendada', NULL),
(60, 1, DATE_SUB(CURDATE(), INTERVAL 183 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(60, 2, DATE_SUB(CURDATE(), INTERVAL 156 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(60, 3, DATE_SUB(CURDATE(), INTERVAL 125 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(60, 4, DATE_SUB(CURDATE(), INTERVAL 97 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(60, 5, DATE_SUB(CURDATE(), INTERVAL 71 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(60, 6, DATE_SUB(CURDATE(), INTERVAL 41 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(60, 7, DATE_SUB(CURDATE(), INTERVAL 27 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(60, 8, DATE_SUB(CURDATE(), INTERVAL 15 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(60, 9, DATE_ADD(CURDATE(), INTERVAL 10 DAY) + INTERVAL 15 HOUR, 'confirmada', NULL),
(96, 1, DATE_SUB(CURDATE(), INTERVAL 68 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(96, 2, DATE_SUB(CURDATE(), INTERVAL 40 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(96, 3, DATE_SUB(CURDATE(), INTERVAL 12 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(96, 4, DATE_ADD(CURDATE(), INTERVAL 7 DAY) + INTERVAL 8 HOUR, 'confirmada', NULL),
(97, 1, DATE_SUB(CURDATE(), INTERVAL 112 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(97, 2, DATE_SUB(CURDATE(), INTERVAL 85 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(97, 3, DATE_SUB(CURDATE(), INTERVAL 58 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(97, 4, DATE_SUB(CURDATE(), INTERVAL 37 DAY) + INTERVAL 9 HOUR, 'reagendada', 'filhos'),
(97, 4, DATE_SUB(CURDATE(), INTERVAL 30 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(97, 5, DATE_ADD(CURDATE(), INTERVAL 11 DAY) + INTERVAL 9 HOUR, 'agendada', NULL),
(98, 1, DATE_SUB(CURDATE(), INTERVAL 55 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(98, 2, DATE_SUB(CURDATE(), INTERVAL 8 DAY) + INTERVAL 10 HOUR, 'falta', NULL),
(98, 3, DATE_ADD(CURDATE(), INTERVAL 11 DAY) + INTERVAL 10 HOUR, 'agendada', NULL),
(99, 1, DATE_SUB(CURDATE(), INTERVAL 40 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(99, 2, DATE_SUB(CURDATE(), INTERVAL 14 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(99, 3, DATE_ADD(CURDATE(), INTERVAL 3 DAY) + INTERVAL 14 HOUR, 'confirmada', NULL),
(100, 1, DATE_ADD(CURDATE(), INTERVAL 5 DAY) + INTERVAL 15 HOUR, 'agendada', NULL);

INSERT INTO contatos_busca_ativa (gestante_id, usuario_id, tipo, resultado, motivo_relatado, observacao, criado_em) VALUES
(21, 2, 'ligacao', 'nao_encontrada', NULL, NULL, DATE_SUB(NOW(), INTERVAL 7 DAY)),
(63, 2, 'ligacao', 'reagendou', 'filhos', NULL, DATE_SUB(NOW(), INTERVAL 10 DAY)),
(70, 3, 'ligacao', 'reagendou', 'transporte', NULL, DATE_SUB(NOW(), INTERVAL 7 DAY)),
(31, 8, 'ligacao', 'reagendou', 'transporte', NULL, DATE_SUB(NOW(), INTERVAL 12 DAY)),
(73, 3, 'ligacao', 'contato_feito', 'transporte', NULL, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(79, 5, 'ligacao', 'reagendou', 'horario', NULL, DATE_SUB(NOW(), INTERVAL 9 DAY)),
(41, 5, 'ligacao', 'reagendou', 'trabalho', NULL, DATE_SUB(NOW(), INTERVAL 10 DAY)),
(89, 5, 'ligacao', 'contato_feito', 'filhos', NULL, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(92, 6, 'ligacao', 'reagendou', 'outros', NULL, DATE_SUB(NOW(), INTERVAL 8 DAY)),
(57, 7, 'ligacao', 'nao_encontrada', NULL, NULL, DATE_SUB(NOW(), INTERVAL 6 DAY)),
(98, 7, 'ligacao', 'reagendou', 'horario', NULL, DATE_SUB(NOW(), INTERVAL 6 DAY));


-- ---------------------------------------------------------------------
-- Norte ampliado: Amapá e Acre, o 2º e o 3º estados com maior proporção de nascidos vivos
-- sem 7 consultas de pré-natal (SINASC 2025: AP 39,7%, AC 37,9%; Roraima é o 1º, com 43,0%).
-- Idade e raça/cor calibradas pelo SINASC 2025 de cada estado. Pessoas e endereços fictícios.
-- ---------------------------------------------------------------------
INSERT INTO unidades (id, nome, tipo, municipio, uf, regiao, telefone, whatsapp, endereco, horario) VALUES
(7, 'UBS Beira-Rio',      'UBS', 'Macapá',     'AP', 'Norte', '(96) 3000-0707', '(96) 90000-7007', 'Avenida das Ressacas, 120, Beira-Rio',     'Segunda a sexta, das 7h às 17h'),
(8, 'UBS Seringal Novo',  'UBS', 'Rio Branco', 'AC', 'Norte', '(68) 3000-0808', '(68) 90000-8008', 'Rua da Castanheira, 400, Seringal Novo', 'Segunda a sexta, das 7h às 17h');

INSERT INTO usuarios (id, nome, nome_social, email, senha_hash, perfil, unidade_id, microarea) VALUES
(40, 'Regina Távora',     NULL, 'enfermagem-macapa@demo.com',     @h, 'enfermagem', 7, NULL),
(41, 'Edivaldo Pinheiro', NULL, 'agente10@demo.com',              @h, 'agente',     7, 'MA-01'),
(42, 'Marlúcia Dias',     NULL, 'agente11@demo.com',              @h, 'agente',     7, 'MA-02'),
(43, 'Fátima Albuquerque',NULL, 'enfermagem-riobranco@demo.com',  @h, 'enfermagem', 8, NULL),
(44, 'Josué Bezerra',     NULL, 'agente12@demo.com',              @h, 'agente',     8, 'MA-01'),
(45, 'Neide Batista',     NULL, 'agente13@demo.com',              @h, 'agente',     8, 'MA-02');

INSERT INTO usuarios (id, nome, nome_social, email, senha_hash, perfil, unidade_id, microarea) VALUES
(201, 'Rosiane Picanço', NULL, 'rosiane.picanco@demo.com', @h, 'gestante', NULL, NULL),
(202, 'Elisângela Ramos', NULL, 'elisangela.ramos@demo.com', @h, 'gestante', NULL, NULL),
(203, 'Cleide Monteiro', NULL, 'cleide.monteiro@demo.com', @h, 'gestante', NULL, NULL),
(204, 'Tatiana Brito', NULL, 'tatiana.brito@demo.com', @h, 'gestante', NULL, NULL),
(205, 'Josiane Barbosa', NULL, 'josiane.barbosa@demo.com', @h, 'gestante', NULL, NULL),
(206, 'Marinete Souza', NULL, 'marinete.souza@demo.com', @h, 'gestante', NULL, NULL),
(207, 'Kelen Amoras', NULL, 'kelen.amoras@demo.com', @h, 'gestante', NULL, NULL),
(208, 'Lidiane Gemaque', NULL, 'lidiane.gemaque@demo.com', @h, 'gestante', NULL, NULL),
(209, 'Fabíola Cardoso', NULL, 'fabiola.cardoso@demo.com', @h, 'gestante', NULL, NULL),
(210, 'Sandra Lobato', NULL, 'sandra.lobato@demo.com', @h, 'gestante', NULL, NULL),
(211, 'Antônia Maia', NULL, 'antonia.maia@demo.com', @h, 'gestante', NULL, NULL),
(212, 'Lucinéia Farias', NULL, 'lucineia.farias@demo.com', @h, 'gestante', NULL, NULL),
(213, 'Inara Silva', NULL, 'inara.silva@demo.com', @h, 'gestante', NULL, NULL),
(214, 'Edinéia Rocha', NULL, 'edineia.rocha@demo.com', @h, 'gestante', NULL, NULL),
(215, 'Gleice Brasil', NULL, 'gleice.brasil@demo.com', @h, 'gestante', NULL, NULL),
(216, 'Eduarda Lima', NULL, 'eduarda.lima@demo.com', @h, 'gestante', NULL, NULL),
(217, 'Cristina Macedo', NULL, 'cristina.macedo@demo.com', @h, 'gestante', NULL, NULL),
(218, 'Daniele Oliveira', NULL, 'daniele.oliveira@demo.com', @h, 'gestante', NULL, NULL),
(219, 'Joseane Lopes', NULL, 'joseane.lopes@demo.com', @h, 'gestante', NULL, NULL),
(220, 'Silvana Nascimento', NULL, 'silvana.nascimento@demo.com', @h, 'gestante', NULL, NULL);

INSERT INTO gestantes
(id, usuario_id, unidade_id, telefone, endereco, bairro, microarea, data_nascimento, dum, raca_cor, escolaridade, identidade_genero, trabalho, cadunico, bolsa_familia) VALUES
(101, 201, 7, '(96) 90000-0101', 'Travessa Marabaixo, 438', 'Beira-Rio', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 24 YEAR), DATE_SUB(CURDATE(), INTERVAL 21 WEEK), 'parda', 'medio', 'mulher cis', 'informal', 1, 1),
(102, 202, 7, NULL, 'Comunidade ribeirinha, acesso só de barco', 'Beira-Rio', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 17 YEAR), DATE_SUB(CURDATE(), INTERVAL 15 WEEK), 'parda', 'fundamental', 'mulher cis', 'estudante', 1, 1),
(103, 203, 7, '(96) 90000-0103', 'Avenida das Ressacas, 837', 'Beira-Rio', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 36 YEAR), DATE_SUB(CURDATE(), INTERVAL 30 WEEK), 'preta', 'medio', 'mulher cis', 'domestica', 1, 0),
(104, 204, 7, '(96) 90000-0104', 'Rua do Açaí, 24', 'Beira-Rio', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 27 YEAR), DATE_SUB(CURDATE(), INTERVAL 12 WEEK), 'branca', 'superior', 'mulher cis', 'clt', 0, 0),
(105, 205, 7, '(96) 90000-0105', 'Avenida das Ressacas, 80', 'Beira-Rio', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 22 YEAR), DATE_SUB(CURDATE(), INTERVAL 26 WEEK), 'parda', 'medio', 'mulher cis', 'informal', 1, 1),
(106, 206, 7, '(96) 90000-0106', 'Rua do Açaí, 457', 'Beira-Rio', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 19 YEAR), DATE_SUB(CURDATE(), INTERVAL 9 WEEK), 'parda', 'fundamental', 'mulher cis', 'desempregada', 1, 1),
(107, 207, 7, '(96) 90000-0107', 'Avenida das Ressacas, 640', 'Beira-Rio', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 30 YEAR), DATE_SUB(CURDATE(), INTERVAL 33 WEEK), 'parda', 'medio', 'mulher cis', 'clt', 0, 0),
(108, 208, 7, '(96) 90000-0108', 'Rua do Açaí, 168', 'Beira-Rio', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 28 YEAR), DATE_SUB(CURDATE(), INTERVAL 18 WEEK), 'parda', 'fundamental', 'mulher cis', 'informal', 1, 0),
(109, 209, 7, '(96) 90000-0109', 'Rua do Açaí, 838', 'Beira-Rio', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 32 YEAR), DATE_SUB(CURDATE(), INTERVAL 23 WEEK), 'parda', 'superior', 'mulher cis', 'clt', 0, 0),
(110, 210, 7, '(96) 90000-0110', 'Rua do Equinócio, 420', 'Beira-Rio', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 25 YEAR), DATE_SUB(CURDATE(), INTERVAL 35 WEEK), 'parda', 'medio', 'mulher cis', 'mei_autonoma', 0, 0),
(111, 211, 8, '(68) 90000-0111', 'Rua do Seringueiro, 699', 'Seringal Novo', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 25 YEAR), DATE_SUB(CURDATE(), INTERVAL 22 WEEK), 'parda', 'medio', 'mulher cis', 'informal', 1, 1),
(112, 212, 8, '(68) 90000-0112', 'Rua do Buriti, 582', 'Seringal Novo', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 18 YEAR), DATE_SUB(CURDATE(), INTERVAL 17 WEEK), 'parda', 'fundamental', 'mulher cis', 'estudante', 1, 1),
(113, 213, 8, '(68) 90000-0113', 'Rua do Seringueiro, 359', 'Seringal Novo', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 23 YEAR), DATE_SUB(CURDATE(), INTERVAL 20 WEEK), 'indigena', 'medio', 'mulher cis', 'informal', 1, 1),
(114, 214, 8, NULL, 'Ramal 7, zona rural', 'Seringal Novo', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 37 YEAR), DATE_SUB(CURDATE(), INTERVAL 29 WEEK), 'parda', 'fundamental', 'mulher cis', 'nao_trabalha', 1, 1),
(115, 215, 8, '(68) 90000-0115', 'Rua do Buriti, 335', 'Seringal Novo', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 29 YEAR), DATE_SUB(CURDATE(), INTERVAL 14 WEEK), 'branca', 'superior', 'mulher cis', 'clt', 0, 0),
(116, 216, 8, '(68) 90000-0116', 'Travessa Samaúma, 37', 'Seringal Novo', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 16 YEAR), DATE_SUB(CURDATE(), INTERVAL 11 WEEK), 'parda', 'fundamental', 'mulher cis', 'estudante', 1, 1),
(117, 217, 8, '(68) 90000-0117', 'Rua da Castanheira, 172', 'Seringal Novo', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 31 YEAR), DATE_SUB(CURDATE(), INTERVAL 32 WEEK), 'parda', 'medio', 'mulher cis', 'clt', 0, 0),
(118, 218, 8, '(68) 90000-0118', 'Rua do Seringueiro, 595', 'Seringal Novo', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 27 YEAR), DATE_SUB(CURDATE(), INTERVAL 25 WEEK), 'parda', 'medio', 'mulher cis', 'domestica', 1, 0),
(119, 219, 8, '(68) 90000-0119', 'Rua da Castanheira, 195', 'Seringal Novo', 'MA-02', DATE_SUB(CURDATE(), INTERVAL 22 YEAR), DATE_SUB(CURDATE(), INTERVAL 8 WEEK), 'parda', 'medio', 'mulher cis', 'informal', 1, 0),
(120, 220, 8, '(68) 90000-0120', 'Rua do Seringueiro, 651', 'Seringal Novo', 'MA-01', DATE_SUB(CURDATE(), INTERVAL 33 YEAR), DATE_SUB(CURDATE(), INTERVAL 19 WEEK), 'parda', 'superior', 'mulher cis', 'mei_autonoma', 0, 0);

INSERT INTO consultas (gestante_id, numero, data_hora, status, motivo_reagendamento) VALUES
(101, 1, DATE_SUB(CURDATE(), INTERVAL 76 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(101, 2, DATE_SUB(CURDATE(), INTERVAL 49 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(101, 3, DATE_SUB(CURDATE(), INTERVAL 20 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(101, 4, DATE_ADD(CURDATE(), INTERVAL 5 DAY) + INTERVAL 11 HOUR, 'confirmada', NULL),
(102, 1, DATE_SUB(CURDATE(), INTERVAL 20 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(102, 2, DATE_SUB(CURDATE(), INTERVAL 6 DAY) + INTERVAL 16 HOUR, 'falta', NULL),
(103, 1, DATE_SUB(CURDATE(), INTERVAL 131 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(103, 2, DATE_SUB(CURDATE(), INTERVAL 106 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(103, 3, DATE_SUB(CURDATE(), INTERVAL 75 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(103, 4, DATE_SUB(CURDATE(), INTERVAL 47 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(103, 5, DATE_SUB(CURDATE(), INTERVAL 29 DAY) + INTERVAL 13 HOUR, 'reagendada', 'trabalho'),
(103, 5, DATE_SUB(CURDATE(), INTERVAL 22 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(103, 6, DATE_ADD(CURDATE(), INTERVAL 8 DAY) + INTERVAL 13 HOUR, 'agendada', NULL),
(104, 1, DATE_SUB(CURDATE(), INTERVAL 21 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(104, 2, DATE_ADD(CURDATE(), INTERVAL 9 DAY) + INTERVAL 8 HOUR, 'agendada', NULL),
(105, 1, DATE_SUB(CURDATE(), INTERVAL 99 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(105, 2, DATE_SUB(CURDATE(), INTERVAL 71 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(105, 3, DATE_SUB(CURDATE(), INTERVAL 43 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(105, 4, DATE_SUB(CURDATE(), INTERVAL 10 DAY) + INTERVAL 9 HOUR, 'falta', NULL),
(105, 5, DATE_ADD(CURDATE(), INTERVAL 9 DAY) + INTERVAL 9 HOUR, 'confirmada', NULL),
(106, 1, DATE_ADD(CURDATE(), INTERVAL 4 DAY) + INTERVAL 10 HOUR, 'agendada', NULL),
(107, 1, DATE_SUB(CURDATE(), INTERVAL 160 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(107, 2, DATE_SUB(CURDATE(), INTERVAL 135 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(107, 3, DATE_SUB(CURDATE(), INTERVAL 105 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(107, 4, DATE_SUB(CURDATE(), INTERVAL 75 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(107, 5, DATE_SUB(CURDATE(), INTERVAL 48 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(107, 6, DATE_SUB(CURDATE(), INTERVAL 23 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(107, 7, DATE_SUB(CURDATE(), INTERVAL 7 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(107, 8, DATE_ADD(CURDATE(), INTERVAL 3 DAY) + INTERVAL 14 HOUR, 'confirmada', NULL),
(108, 1, DATE_SUB(CURDATE(), INTERVAL 30 DAY) + INTERVAL 15 HOUR, 'realizada', NULL),
(108, 2, DATE_SUB(CURDATE(), INTERVAL 13 DAY) + INTERVAL 15 HOUR, 'reagendada', 'horario'),
(108, 2, DATE_SUB(CURDATE(), INTERVAL 5 DAY) + INTERVAL 15 HOUR, 'falta', NULL),
(109, 1, DATE_SUB(CURDATE(), INTERVAL 100 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(109, 2, DATE_SUB(CURDATE(), INTERVAL 69 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(109, 3, DATE_SUB(CURDATE(), INTERVAL 43 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(109, 4, DATE_SUB(CURDATE(), INTERVAL 12 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(109, 5, DATE_ADD(CURDATE(), INTERVAL 12 DAY) + INTERVAL 11 HOUR, 'agendada', NULL),
(110, 1, DATE_SUB(CURDATE(), INTERVAL 174 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(110, 2, DATE_SUB(CURDATE(), INTERVAL 148 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(110, 3, DATE_SUB(CURDATE(), INTERVAL 120 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(110, 4, DATE_SUB(CURDATE(), INTERVAL 93 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(110, 5, DATE_SUB(CURDATE(), INTERVAL 62 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(110, 6, DATE_SUB(CURDATE(), INTERVAL 36 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(110, 7, DATE_SUB(CURDATE(), INTERVAL 23 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(110, 8, DATE_SUB(CURDATE(), INTERVAL 8 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(110, 9, DATE_ADD(CURDATE(), INTERVAL 7 DAY) + INTERVAL 16 HOUR, 'confirmada', NULL),
(111, 1, DATE_SUB(CURDATE(), INTERVAL 75 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(111, 2, DATE_SUB(CURDATE(), INTERVAL 51 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(111, 3, DATE_SUB(CURDATE(), INTERVAL 23 DAY) + INTERVAL 13 HOUR, 'realizada', NULL),
(111, 4, DATE_ADD(CURDATE(), INTERVAL 4 DAY) + INTERVAL 13 HOUR, 'confirmada', NULL),
(112, 1, DATE_SUB(CURDATE(), INTERVAL 13 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(112, 2, DATE_ADD(CURDATE(), INTERVAL 3 DAY) + INTERVAL 8 HOUR, 'agendada', NULL),
(113, 1, DATE_SUB(CURDATE(), INTERVAL 71 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(113, 2, DATE_SUB(CURDATE(), INTERVAL 40 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(113, 3, DATE_SUB(CURDATE(), INTERVAL 20 DAY) + INTERVAL 9 HOUR, 'reagendada', 'transporte'),
(113, 3, DATE_SUB(CURDATE(), INTERVAL 13 DAY) + INTERVAL 9 HOUR, 'realizada', NULL),
(113, 4, DATE_ADD(CURDATE(), INTERVAL 9 DAY) + INTERVAL 9 HOUR, 'agendada', NULL),
(114, 1, DATE_SUB(CURDATE(), INTERVAL 119 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(114, 2, DATE_SUB(CURDATE(), INTERVAL 91 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(114, 3, DATE_SUB(CURDATE(), INTERVAL 62 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(114, 4, DATE_SUB(CURDATE(), INTERVAL 33 DAY) + INTERVAL 10 HOUR, 'realizada', NULL),
(114, 5, DATE_SUB(CURDATE(), INTERVAL 8 DAY) + INTERVAL 10 HOUR, 'falta', NULL),
(115, 1, DATE_SUB(CURDATE(), INTERVAL 34 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(115, 2, DATE_SUB(CURDATE(), INTERVAL 6 DAY) + INTERVAL 14 HOUR, 'realizada', NULL),
(115, 3, DATE_ADD(CURDATE(), INTERVAL 10 DAY) + INTERVAL 14 HOUR, 'agendada', NULL),
(116, 1, DATE_ADD(CURDATE(), INTERVAL 6 DAY) + INTERVAL 15 HOUR, 'agendada', NULL),
(117, 1, DATE_SUB(CURDATE(), INTERVAL 153 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(117, 2, DATE_SUB(CURDATE(), INTERVAL 128 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(117, 3, DATE_SUB(CURDATE(), INTERVAL 97 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(117, 4, DATE_SUB(CURDATE(), INTERVAL 72 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(117, 5, DATE_SUB(CURDATE(), INTERVAL 40 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(117, 6, DATE_SUB(CURDATE(), INTERVAL 12 DAY) + INTERVAL 11 HOUR, 'realizada', NULL),
(117, 7, DATE_ADD(CURDATE(), INTERVAL 2 DAY) + INTERVAL 11 HOUR, 'confirmada', NULL),
(118, 1, DATE_SUB(CURDATE(), INTERVAL 82 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(118, 2, DATE_SUB(CURDATE(), INTERVAL 56 DAY) + INTERVAL 16 HOUR, 'realizada', NULL),
(118, 3, DATE_SUB(CURDATE(), INTERVAL 11 DAY) + INTERVAL 16 HOUR, 'falta', NULL),
(118, 4, DATE_ADD(CURDATE(), INTERVAL 4 DAY) + INTERVAL 16 HOUR, 'agendada', NULL),
(119, 1, DATE_ADD(CURDATE(), INTERVAL 5 DAY) + INTERVAL 13 HOUR, 'agendada', NULL),
(120, 1, DATE_SUB(CURDATE(), INTERVAL 63 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(120, 2, DATE_SUB(CURDATE(), INTERVAL 35 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(120, 3, DATE_SUB(CURDATE(), INTERVAL 7 DAY) + INTERVAL 8 HOUR, 'realizada', NULL),
(120, 4, DATE_ADD(CURDATE(), INTERVAL 11 DAY) + INTERVAL 8 HOUR, 'confirmada', NULL);

INSERT INTO contatos_busca_ativa (gestante_id, usuario_id, tipo, resultado, motivo_relatado, observacao, criado_em) VALUES
(102, 41, 'visita', 'nao_encontrada', NULL, NULL, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(105, 41, 'ligacao', 'reagendou', 'filhos', NULL, DATE_SUB(NOW(), INTERVAL 8 DAY)),
(114, 44, 'visita', 'contato_feito', 'transporte', NULL, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(118, 44, 'ligacao', 'reagendou', 'trabalho', NULL, DATE_SUB(NOW(), INTERVAL 9 DAY));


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

-- Situação social e de trabalho das 17 primeiras (as demais já entram com esses dados)
UPDATE gestantes SET cadunico = sinal_apoio_social <> 'nenhum', bolsa_familia = sinal_apoio_social IN ('bvg', 'cras_bvg') WHERE id <= 17;
UPDATE gestantes SET trabalho = 'informal'     WHERE id IN (1, 9);
UPDATE gestantes SET trabalho = 'clt'          WHERE id IN (2, 4, 8, 12, 14);
UPDATE gestantes SET trabalho = 'estudante'    WHERE id IN (3, 11);
UPDATE gestantes SET trabalho = 'nao_trabalha' WHERE id IN (5, 16, 17);
UPDATE gestantes SET trabalho = 'desempregada' WHERE id IN (6, 15);
UPDATE gestantes SET trabalho = 'mei_autonoma' WHERE id IN (7, 13);
UPDATE gestantes SET trabalho = 'domestica'    WHERE id = 10;
UPDATE gestantes SET identidade_genero = 'mulher cis' WHERE identidade_genero IS NULL;
-- Calibração pelo SINASC 2025: idade e raça/cor de cada unidade ficam perto do perfil do estado
UPDATE gestantes SET data_nascimento = DATE_SUB(CURDATE(), INTERVAL 37 YEAR) WHERE id = 2;
UPDATE gestantes SET data_nascimento = DATE_SUB(CURDATE(), INTERVAL 40 YEAR) WHERE id = 7;
UPDATE gestantes SET raca_cor = 'parda' WHERE id = 8;
UPDATE gestantes SET data_nascimento = DATE_SUB(CURDATE(), INTERVAL 18 YEAR) WHERE id = 9;
UPDATE gestantes SET data_nascimento = DATE_SUB(CURDATE(), INTERVAL 16 YEAR) WHERE id = 10;
UPDATE gestantes SET raca_cor = 'parda' WHERE id = 11;
UPDATE gestantes SET data_nascimento = DATE_SUB(CURDATE(), INTERVAL 32 YEAR) WHERE id = 13;
UPDATE gestantes SET raca_cor = 'parda' WHERE id = 13;
UPDATE gestantes SET data_nascimento = DATE_SUB(CURDATE(), INTERVAL 36 YEAR) WHERE id = 14;
UPDATE gestantes SET raca_cor = 'parda' WHERE id = 20;
UPDATE gestantes SET data_nascimento = DATE_SUB(CURDATE(), INTERVAL 26 YEAR) WHERE id = 21;
UPDATE gestantes SET data_nascimento = DATE_SUB(CURDATE(), INTERVAL 40 YEAR) WHERE id = 22;
UPDATE gestantes SET raca_cor = 'parda' WHERE id = 25;
UPDATE gestantes SET raca_cor = 'parda' WHERE id = 26;
UPDATE gestantes SET raca_cor = 'indigena' WHERE id = 29;
UPDATE gestantes SET data_nascimento = DATE_SUB(CURDATE(), INTERVAL 40 YEAR) WHERE id = 32;
UPDATE gestantes SET raca_cor = 'parda' WHERE id = 38;
UPDATE gestantes SET raca_cor = 'parda' WHERE id = 41;
UPDATE gestantes SET raca_cor = 'parda' WHERE id = 42;
UPDATE gestantes SET raca_cor = 'parda' WHERE id = 47;
UPDATE gestantes SET data_nascimento = DATE_SUB(CURDATE(), INTERVAL 40 YEAR) WHERE id = 53;
UPDATE gestantes SET data_nascimento = DATE_SUB(CURDATE(), INTERVAL 35 YEAR) WHERE id = 55;
UPDATE gestantes SET raca_cor = 'branca' WHERE id = 56;
UPDATE gestantes SET raca_cor = 'branca' WHERE id = 60;
UPDATE gestantes SET raca_cor = 'parda' WHERE id = 79;
UPDATE gestantes SET raca_cor = 'parda' WHERE id = 86;
UPDATE gestantes SET raca_cor = 'parda' WHERE id = 88;
UPDATE gestantes SET raca_cor = 'parda' WHERE id = 92;


-- ---------------------------------------------------------------------
-- Puerpério (até 42 dias depois do parto): cinco pessoas da base já tiveram o bebê.
-- Elas saem do pré-natal e entram na fase de puerpério: visita domiciliar do agente na primeira semana
-- e consulta do puerpério até 42 dias. Fernanda (4 dias) ainda espera a visita; Gisele já fez tudo;
-- Priscila faltou à consulta do puerpério; Socorro (Boa Vista) e Josefa (São Luís) acabaram de ter o bebê.
-- ---------------------------------------------------------------------
UPDATE gestantes SET situacao = 'puerperio', desfecho = 'parto', data_parto = DATE_SUB(CURDATE(), INTERVAL 4 DAY), dum = DATE_SUB(CURDATE(), INTERVAL 277 DAY) WHERE id = 18;
DELETE FROM consultas WHERE gestante_id = 18 AND data_hora >= DATE_SUB(CURDATE(), INTERVAL 4 DAY);
UPDATE consultas SET status = 'realizada' WHERE gestante_id = 18 AND status IN ('agendada','confirmada','falta');
INSERT INTO consultas (gestante_id, numero, tipo, data_hora, status) VALUES (18, 1, 'puerperio', DATE_ADD(DATE_ADD(DATE_ADD(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 4 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 4 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 4 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 4 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 4 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 4 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 4 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 4 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 4 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 4 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 4 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 4 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 4 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 4 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 4 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 4 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(DATE_ADD(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 4 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 4 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 4 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 4 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 4 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 4 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 4 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 4 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 4 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 4 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 4 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 4 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 4 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 4 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 4 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 4 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY) + INTERVAL 8 HOUR, 'agendada');
UPDATE gestantes SET situacao = 'puerperio', desfecho = 'parto', data_parto = DATE_SUB(CURDATE(), INTERVAL 20 DAY), dum = DATE_SUB(CURDATE(), INTERVAL 293 DAY) WHERE id = 65;
DELETE FROM consultas WHERE gestante_id = 65 AND data_hora >= DATE_SUB(CURDATE(), INTERVAL 20 DAY);
UPDATE consultas SET status = 'realizada' WHERE gestante_id = 65 AND status IN ('agendada','confirmada','falta');
INSERT INTO consultas (gestante_id, numero, tipo, data_hora, status) VALUES (65, 1, 'puerperio', DATE_ADD(DATE_ADD(DATE_ADD(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL -11 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL -11 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL -11 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL -11 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL -11 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL -11 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL -11 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL -11 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL -11 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL -11 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL -11 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL -11 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL -11 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL -11 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL -11 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL -11 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(DATE_ADD(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL -11 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL -11 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL -11 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL -11 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL -11 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL -11 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL -11 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL -11 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL -11 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL -11 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL -11 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL -11 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL -11 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL -11 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL -11 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL -11 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY) + INTERVAL 9 HOUR, 'realizada');
INSERT INTO contatos_busca_ativa (gestante_id, usuario_id, tipo, resultado, observacao, criado_em) VALUES (65, (SELECT id FROM usuarios WHERE email = 'agente@demo.com'), 'visita', 'contato_feito', 'Visita do puerpério: bebê mamando bem, teste do pezinho feito', DATE_SUB(CURDATE(), INTERVAL 15 DAY) + INTERVAL 10 HOUR);
UPDATE gestantes SET situacao = 'puerperio', desfecho = 'parto', data_parto = DATE_SUB(CURDATE(), INTERVAL 12 DAY), dum = DATE_SUB(CURDATE(), INTERVAL 285 DAY) WHERE id = 8;
DELETE FROM consultas WHERE gestante_id = 8 AND data_hora >= DATE_SUB(CURDATE(), INTERVAL 12 DAY);
UPDATE consultas SET status = 'realizada' WHERE gestante_id = 8 AND status IN ('agendada','confirmada','falta');
INSERT INTO consultas (gestante_id, numero, tipo, data_hora, status) VALUES (8, 1, 'puerperio', DATE_ADD(DATE_ADD(DATE_ADD(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL -4 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL -4 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL -4 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL -4 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL -4 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL -4 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL -4 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL -4 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL -4 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL -4 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL -4 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL -4 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL -4 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL -4 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL -4 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL -4 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(DATE_ADD(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL -4 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL -4 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL -4 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL -4 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL -4 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL -4 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL -4 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL -4 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL -4 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL -4 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL -4 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL -4 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL -4 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL -4 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL -4 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL -4 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY) + INTERVAL 14 HOUR, 'falta');
INSERT INTO contatos_busca_ativa (gestante_id, usuario_id, tipo, resultado, observacao, criado_em) VALUES (8, (SELECT id FROM usuarios WHERE email = 'agente@demo.com'), 'visita', 'contato_feito', 'Visita do puerpério: bebê mamando bem, teste do pezinho feito', DATE_SUB(CURDATE(), INTERVAL 8 DAY) + INTERVAL 10 HOUR);
UPDATE gestantes SET situacao = 'puerperio', desfecho = 'parto', data_parto = DATE_SUB(CURDATE(), INTERVAL 6 DAY), dum = DATE_SUB(CURDATE(), INTERVAL 279 DAY) WHERE id = 24;
DELETE FROM consultas WHERE gestante_id = 24 AND data_hora >= DATE_SUB(CURDATE(), INTERVAL 6 DAY);
UPDATE consultas SET status = 'realizada' WHERE gestante_id = 24 AND status IN ('agendada','confirmada','falta');
INSERT INTO consultas (gestante_id, numero, tipo, data_hora, status) VALUES (24, 1, 'puerperio', DATE_ADD(DATE_ADD(DATE_ADD(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 3 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 3 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 3 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 3 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 3 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 3 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 3 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 3 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 3 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 3 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 3 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 3 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 3 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 3 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 3 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 3 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(DATE_ADD(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 3 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 3 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 3 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 3 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 3 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 3 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 3 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 3 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 3 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 3 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 3 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 3 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 3 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 3 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 3 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 3 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY) + INTERVAL 10 HOUR, 'agendada');
UPDATE gestantes SET situacao = 'puerperio', desfecho = 'parto', data_parto = DATE_SUB(CURDATE(), INTERVAL 2 DAY), dum = DATE_SUB(CURDATE(), INTERVAL 275 DAY) WHERE id = 40;
DELETE FROM consultas WHERE gestante_id = 40 AND data_hora >= DATE_SUB(CURDATE(), INTERVAL 2 DAY);
UPDATE consultas SET status = 'realizada' WHERE gestante_id = 40 AND status IN ('agendada','confirmada','falta');
INSERT INTO consultas (gestante_id, numero, tipo, data_hora, status) VALUES (40, 1, 'puerperio', DATE_ADD(DATE_ADD(DATE_ADD(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 7 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 7 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 7 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 7 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 7 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 7 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 7 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 7 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 7 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 7 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 7 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 7 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 7 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 7 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 7 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 7 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(DATE_ADD(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 7 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 7 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 7 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 7 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 7 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 7 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 7 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 7 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 7 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 7 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 7 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 7 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 7 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 7 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), INTERVAL CASE WHEN DATE_FORMAT(DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 7 DAY), INTERVAL CASE DAYOFWEEK(DATE_ADD(CURDATE(), INTERVAL 7 DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY), '%m-%d') IN ('12-24','12-25','12-31','01-01') THEN 1 ELSE 0 END DAY)) WHEN 1 THEN 1 WHEN 7 THEN 2 ELSE 0 END DAY) + INTERVAL 8 HOUR, 'agendada');
UPDATE gestantes SET recebe_email_demo = TRUE WHERE id = 18;

-- Um agente comunitário de saúde por microárea: contas para as microáreas que ainda não tinham agente (pessoas fictícias)
INSERT INTO usuarios (id, nome, nome_social, email, senha_hash, perfil, unidade_id, microarea) VALUES
(35, 'Marta Rocha',       NULL, 'agente6@demo.com', @h, 'agente', 1, 'MA-04'),
(36, 'Raimundo Sousa',    NULL, 'agente7@demo.com', @h, 'agente', 4, 'MA-03'),
(37, 'Cláudia Ferreira',  NULL, 'agente8@demo.com', @h, 'agente', 5, 'MA-02'),
(38, 'Paulo Schneider',   NULL, 'agente9@demo.com', @h, 'agente', 6, 'MA-04');

-- Contatos de agente ficam com o agente da microárea da pessoa
UPDATE contatos_busca_ativa c
  JOIN gestantes g ON g.id = c.gestante_id
  JOIN usuarios u ON u.id = c.usuario_id
  JOIN usuarios a ON a.perfil = 'agente' AND a.unidade_id = g.unidade_id AND a.microarea = g.microarea
SET c.usuario_id = a.id
WHERE u.perfil = 'agente' AND u.microarea <> g.microarea;

ALTER TABLE gestantes DROP COLUMN sinal_apoio_social;
