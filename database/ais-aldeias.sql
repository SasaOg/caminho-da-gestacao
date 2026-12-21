-- Rodar uma vez no banco já existente (não apaga nada). Senha das contas: demo1234
SET @h = '$2y$10$2DcZ5rVskQEq9l/OxrdS/.g60r.XOhf/GwhgrAOpUUeEDot61d3G.';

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
