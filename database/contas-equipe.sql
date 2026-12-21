-- Contas de equipe para todas as unidades (dados fictícios). Senha de todas: demo1234
SET @h = '$2y$10$2DcZ5rVskQEq9l/OxrdS/.g60r.XOhf/GwhgrAOpUUeEDot61d3G.';

-- Microárea da aldeia da Kauane (para o AIS enxergar o caso)
UPDATE gestantes SET microarea = 'ALD-01' WHERE id = 5;

INSERT INTO usuarios (id, nome, nome_social, email, senha_hash, perfil, unidade_id, microarea) VALUES
(8,  'Jaci Moreira',  NULL, 'ais@demo.com',               @h, 'agente',     3, 'ALD-01'),
(9,  'Paulo Lima',    NULL, 'enfermagem-dsei@demo.com',   @h, 'enfermagem', 3, NULL),
(25, 'Renata Melo',   NULL, 'enfermagem-belem@demo.com',  @h, 'enfermagem', 2, NULL),
(26, 'Fábio Nunes',   NULL, 'enfermagem-recife@demo.com', @h, 'enfermagem', 4, NULL),
(27, 'Cláudia Reis',  NULL, 'enfermagem-goiania@demo.com',@h, 'enfermagem', 5, NULL),
(28, 'Marcos Weber',  NULL, 'enfermagem-poa@demo.com',    @h, 'enfermagem', 6, NULL);
