CREATE DATABASE IF NOT EXISTS biblioteca_fatec CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE biblioteca_fatec;

CREATE TABLE IF NOT EXISTS usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nivel ENUM('Aluno', 'Bibliotecario', 'Admin') NOT NULL DEFAULT 'Aluno',
  ra VARCHAR(30) NOT NULL UNIQUE,
  nome VARCHAR(120) NOT NULL,
  curso VARCHAR(10) NOT NULL DEFAULT 'Outros',
  email VARCHAR(150) NOT NULL UNIQUE,
  salt VARCHAR(64) NOT NULL,
  senha_hash VARCHAR(64) NOT NULL
);

CREATE TABLE IF NOT EXISTS categorias (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(80) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS cursos (
  codigo VARCHAR(10) PRIMARY KEY,
  nome VARCHAR(120) NOT NULL
);

CREATE TABLE IF NOT EXISTS livros (
  id INT AUTO_INCREMENT PRIMARY KEY,
  titulo VARCHAR(200) NOT NULL,
  autor VARCHAR(150) NOT NULL,
  categoria VARCHAR(80) NOT NULL,
  curso VARCHAR(10) NOT NULL,
  formato ENUM('PDF', 'FÍSICO') NOT NULL DEFAULT 'PDF',
  estoque INT NOT NULL DEFAULT 1,
  emprestimos INT NOT NULL DEFAULT 0,
  nota DECIMAL(2,1) NOT NULL DEFAULT 5.0,
  cor_capa VARCHAR(40) NOT NULL DEFAULT 'bg-[#2b579a]',
  imagem_capa VARCHAR(255) DEFAULT NULL COMMENT 'Caminho da foto da capa (ex: img/capas/capa_1.jpg)',
  pdf_url VARCHAR(2048) DEFAULT NULL COMMENT 'Link externo para leitura do PDF',
  sinopse TEXT,
  trecho_pt TEXT DEFAULT NULL,
  trecho_en TEXT DEFAULT NULL
);

CREATE TABLE IF NOT EXISTS emprestimos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  livro_id INT NOT NULL,
  data_emprestimo DATE NOT NULL,
  data_devolucao DATE NOT NULL,
  renovacao_solicitada_at DATETIME DEFAULT NULL,
  status ENUM('Solicitado', 'Reservado', 'Em andamento', 'Renovado', 'Devolvido') NOT NULL DEFAULT 'Reservado',
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  FOREIGN KEY (livro_id) REFERENCES livros(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS colecoes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  livro_id INT NULL,
  nome VARCHAR(100) NOT NULL,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  FOREIGN KEY (livro_id) REFERENCES livros(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS avaliacoes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  livro_id INT NOT NULL,
  usuario_id INT NOT NULL,
  estrelas TINYINT NOT NULL DEFAULT 5,
  comentario TEXT NOT NULL,
  FOREIGN KEY (livro_id) REFERENCES livros(id) ON DELETE CASCADE,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS grifos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  livro_id INT NOT NULL,
  usuario_id INT NOT NULL,
  texto TEXT NOT NULL,
  FOREIGN KEY (livro_id) REFERENCES livros(id) ON DELETE CASCADE,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS suporte (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(150) NOT NULL,
  mensagem TEXT NOT NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'Enviado',
  data_envio DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS glossario (
  id INT AUTO_INCREMENT PRIMARY KEY,
  termo VARCHAR(60) NOT NULL UNIQUE,
  definicao TEXT NOT NULL
);

-- =========================================================================
-- DADOS INICIAIS DE TESTE (Senha padrão: 12345678)
-- =========================================================================

INSERT IGNORE INTO usuarios (id, nivel, ra, nome, curso, email, salt, senha_hash) VALUES
(1, 'Aluno', '0040482511001', 'Ana Laura', 'ADS', 'ana.laura@fatec.sp.gov.br', 'fatec_ara_salt_01', SHA2(CONCAT('fatec_ara_salt_01', '12345678'), 256)),
(2, 'Bibliotecario', 'BIB-204', 'Carlos Mendes', 'ADS', 'carlos.mendes@fatec.sp.gov.br', 'fatec_ara_salt_02', SHA2(CONCAT('fatec_ara_salt_02', '12345678'), 256)),
(3, 'Admin', 'ADM-001', 'Prof. Leonardo', 'ADS', 'leonardo.ferrucci@fatec.sp.gov.br', 'fatec_ara_salt_03', SHA2(CONCAT('fatec_ara_salt_03', '12345678'), 256));

INSERT IGNORE INTO categorias (id, nome) VALUES
(1, 'Programação & Web'),
(2, 'Banco de Dados & SQL'),
(3, 'Engenharia de Software'),
(4, 'Gestão & Negócios'),
(5, 'TCCs & Artigos Fatec');

INSERT IGNORE INTO cursos (codigo, nome) VALUES
('ADS', 'Análise e Desenv. de Sistemas'),
('GCO', 'Gestão Comercial'),
('GEM', 'Gestão Empresarial'),
('SEG', 'Segurança da Informação');

INSERT IGNORE INTO livros (id, titulo, autor, categoria, curso, formato, estoque, emprestimos, nota, cor_capa, imagem_capa, sinopse, trecho_pt, trecho_en) VALUES
(1, 'PHP & MySQL: Desenvolvimento Web Procedural', 'Prof. Me. Leonardo Ferrucci', 'Programação & Web', 'ADS', 'PDF', 4, 54, 4.9, 'bg-[#2b579a]', 'img/capas_livros/php_mysql.jpg', 'Desenvolvimento web seguro utilizando PHP procedural, Prepared Statements, sanitização XSS e hash SHA-256.',
 '1. Segurança e Integridade em Sistemas Web: O uso obrigatório de Prepared Statements garante que parâmetros enviados pelo usuário sejam tratados exclusivamente como dados, bloqueando tentativas de injeção SQL.\n\nAlém disso, a normalização relacional e a aplicação de hash SHA-256 com salt baseado no login protegem as credenciais acadêmicas contra acesso não autorizado.',
 '1. Security and Integrity in Web Systems (Translated): Mandatory use of Prepared Statements ensures that user-submitted parameters are handled strictly as data, blocking SQL injection attempts.\n\nFurthermore, relational normalization and SHA-256 hashing with login-based salt protect academic credentials against unauthorized access.'),
(2, 'Código Limpo (Clean Code)', 'Robert C. Martin', 'Programação & Web', 'ADS', 'PDF', 3, 48, 5.0, 'bg-[#2f353b]', 'img/capas_livros/clean_code.jpg', 'Boas práticas de legibilidade, organização de funções e manutenção de código.',
 '1. Nomes Significativos e Funções Enxutas: Um código limpo lê-se como uma prosa bem escrita. Cada função deve ter uma única responsabilidade clara e previsível.\n\nEvitar duplicação e manter o escopo reduzido facilita a refatoração contínua e reduz o custo de manutenção em equipes acadêmicas e profissionais.',
 '1. Meaningful Names and Small Functions (Translated): Clean code reads like well-written prose. Each function should have a single, clear, and predictable responsibility.\n\nAvoiding duplication and keeping scope small makes continuous refactoring easier and lowers maintenance cost.'),
(3, 'Arquitetura de Redes e Segurança Web', 'Andrew S. Tanenbaum', 'Programação & Web', 'SEG', 'PDF', 2, 36, 4.8, 'bg-[#0d7a6f]', 'img/capas_livros/redes_seguranca.jpg', 'Protocolos HTTP/HTTPS, criptografia, proteção contra ataques e infraestrutura.',
 '1. Camada de Transporte e TLS: O protocolo HTTPS encapsula a comunicação HTTP sobre TLS, assegurando confidencialidade, autenticidade e integridade dos pacotes trafegados.\n\nBoas políticas de cabeçalhos HTTP e validação de sessão impedem sequestro de cookies e ataques de interceptação.',
 '1. Transport Layer and TLS (Translated): HTTPS encapsulates HTTP traffic over TLS, ensuring confidentiality, authenticity, and packet integrity.\n\nStrong HTTP header policies and session validation prevent cookie hijacking and interception attacks.'),
(4, 'Algoritmos e Estruturas de Dados em C e PHP', 'Thomas H. Cormen', 'Programação & Web', 'ADS', 'PDF', 5, 41, 4.7, 'bg-[#4346b5]', 'img/capas_livros/algoritmos.jpg', 'Estruturas lineares, ordenação, busca eficiente e análise de complexidade.',
 '1. Análise Assintótica e Busca Binária: Escolher a estrutura de dados adequada transforma operações quadráticas em consultas logarítmicas.\n\nListas, pilhas, filas e tabelas hash formam a base para algoritmos escaláveis em sistemas web de alta demanda.',
 '1. Asymptotic Analysis and Binary Search (Translated): Choosing the right data structure transforms quadratic operations into logarithmic queries.\n\nLists, stacks, queues, and hash tables form the foundation for scalable algorithms in web systems.'),
(5, 'Sistemas de Banco de Dados Relacionais', 'Ramez Elmasri & Shamkant Navathe', 'Banco de Dados & SQL', 'ADS', 'PDF', 4, 62, 4.9, 'bg-[#9e2622]', 'img/capas_livros/banco_dados.jpg', 'Modelagem entidade-relacionamento, álgebra relacional, SQL e normalização.',
 '1. Integridade Referencial e Formas Normais: A normalização até a Terceira Forma Normal (3FN) elimina anomalias de inserção, atualização e exclusão.\n\nChaves primárias e estrangeiras garantem integridade referencial consistente entre tabelas de obras, usuários e empréstimos.',
 '1. Referential Integrity and Normal Forms (Translated): Normalization up to Third Normal Form (3NF) eliminates insertion, update, and deletion anomalies.\n\nPrimary and foreign keys ensure consistent referential integrity across books, users, and loans tables.'),
(6, 'SQL Prático e Consultas Analíticas', 'Carlos Alberto Heuser', 'Banco de Dados & SQL', 'ADS', 'PDF', 3, 39, 4.8, 'bg-[#c87408]', 'img/capas_livros/sql_pratico.jpg', 'Joins, índices, transações ACID, views e otimização de consultas no MySQL/MariaDB.',
 '1. Junções e Propriedades ACID: Consultas com INNER JOIN e LEFT JOIN permitem cruzar informações normalizadas com alto desempenho quando apoiadas por índices.\n\nTransações asseguram atomicidade e isolamento em reservas simultâneas no acervo.',
 '1. Joins and ACID Properties (Translated): INNER JOIN and LEFT JOIN queries combine normalized records efficiently when backed by indexes.\n\nTransactions ensure atomicity and isolation during concurrent catalog reservations.'),
(7, 'Engenharia de Software Moderna', 'Marco Tulio Valente', 'Engenharia de Software', 'ADS', 'PDF', 5, 45, 4.9, 'bg-[#0e7c47]', 'img/capas_livros/engenharia_software.jpg', 'Engenharia de requisitos, arquitetura, testes de software e desenvolvimento ágil.',
 '1. Requisitos, Arquitetura e Qualidade: A separação de responsabilidades entre interface, lógica de negócio e persistência facilita testes e evolução do sistema.\n\nCiclos iterativos permitem validar entregas frequentes diretamente com os usuários finais.',
 '1. Requirements, Architecture, and Quality (Translated): Separating presentation, business logic, and persistence simplifies testing and system evolution.\n\nIterative cycles allow frequent validation directly with end users.'),
(8, 'Modelagem Ágil com UML e Histórias de Usuário', 'Martin Fowler', 'Engenharia de Software', 'ADS', 'PDF', 2, 33, 4.6, 'bg-[#1e50a2]', 'img/capas_livros/uml_agil.jpg', 'Diagramas de casos de uso, classes, sequência e documentação enxuta.',
 '1. Comunicação Visual com UML: Diagramas devem servir como ferramentas de comunicação objetiva entre analistas e desenvolvedores, evitando burocracia excessiva.\n\nHistórias de usuário bem definidas conectam regras de negócio aos critérios de aceitação.',
 '1. Visual Communication with UML (Translated): Diagrams should serve as objective communication tools between analysts and developers, avoiding excess bureaucracy.\n\nWell-defined user stories connect business rules to acceptance criteria.'),
(9, 'Administração de Marketing e Varejo', 'Philip Kotler', 'Gestão & Negócios', 'GCO', 'FÍSICO', 4, 28, 4.7, 'bg-[#7c2d12]', 'img/capas_livros/marketing_varejo.jpg', 'Posicionamento estratégico, comportamento do consumidor e gestão comercial.',
 '1. Proposta de Valor e Segmentação: Compreender as necessidades do público-alvo permite alinhar oferta, canais de distribuição e relacionamento contínuo.\n\nIndicadores comerciais orientam decisões estratégicas no varejo físico e digital.',
 '1. Value Proposition and Segmentation (Translated): Understanding target audience needs aligns offerings, distribution channels, and ongoing engagement.\n\nCommercial metrics guide strategic decisions in physical and digital retail.'),
(10, 'Business Model Canvas na Prática', 'Alexander Osterwalder', 'Gestão & Negócios', 'GEM', 'PDF', 3, 31, 4.8, 'bg-[#3f3f46]', 'img/capas_livros/business_model_canvas.jpg', 'Proposta de valor, segmentos de clientes, canais e estrutura de custos.',
 '1. Os Nove Blocos do Modelo de Negócios: Visualizar parceiros, atividades-chave e fontes de receita em um quadro único acelera o alinhamento estratégico.\n\nPrototipar hipóteses reduz riscos antes de escalar um novo empreendimento.',
 '1. The Nine Building Blocks (Translated): Visualizing key partners, activities, and revenue streams on a single canvas speeds up strategic alignment.\n\nPrototyping hypotheses reduces risk before scaling a new venture.'),
(11, 'TCC: Sistema Web para Biblioteca Acadêmica', 'Ana Laura, Ana Carolina, Larissa & Sylvia', 'TCCs & Artigos Fatec', 'ADS', 'PDF', 1, 25, 5.0, 'bg-[#5b21b6]', 'img/capas_livros/tcc_biblioteca_fatec.jpg', 'Projeto de Curricularização da Extensão desenvolvido na Fatec Araraquara.',
 '1. Curricularização da Extensão na Fatec Araraquara: O sistema integra acervo físico e digital em uma interface acessível, com controle de acesso em três níveis.\n\nRecursos de acessibilidade em Libras, leitura integrada, grifos e reservas otimizam a experiência acadêmica.',
 '1. University Extension Project at Fatec Araraquara (Translated): The platform integrates physical and digital collections in an accessible interface with three-tier access control.\n\nLibras accessibility, integrated reading, highlights, and reservations enhance the academic experience.');

INSERT IGNORE INTO colecoes (id, usuario_id, livro_id, nome) VALUES
(1, 1, 1, 'Projeto Biblioteca Fatec (4º Sem)'),
(2, 1, 5, 'Projeto Biblioteca Fatec (4º Sem)'),
(3, 1, 7, 'Projeto Biblioteca Fatec (4º Sem)'),
(4, 1, 11, 'Projeto Biblioteca Fatec (4º Sem)'),
(5, 1, 2, 'Leituras para Prova'),
(6, 1, 6, 'Leituras para Prova');

INSERT IGNORE INTO emprestimos (id, usuario_id, livro_id, data_emprestimo, data_devolucao, status) VALUES
(101, 1, 5, '2026-11-21', '2026-12-05', 'Em andamento'),
(102, 1, 2, '2026-11-12', '2026-11-26', 'Devolvido');

INSERT IGNORE INTO avaliacoes (id, livro_id, usuario_id, estrelas, comentario) VALUES
(1, 1, 1, 5, 'Direto ao ponto para aplicar no projeto da disciplina!'),
(2, 5, 1, 5, 'Ótima base para modelar o DER do banco de dados.');

INSERT IGNORE INTO grifos (id, livro_id, usuario_id, texto) VALUES
(1, 1, 1, 'O uso obrigatório de Prepared Statements separa os comandos SQL dos dados enviados pelo usuário.');

INSERT IGNORE INTO glossario (id, termo, definicao) VALUES
(1, 'prepared', 'Instrução SQL pré-compilada que impede ataques de injeção de SQL.'),
(2, 'normalização', 'Organização estrutural das tabelas para eliminar redundância de dados.'),
(3, 'procedural', 'Estilo de programação baseado em funções e procedimentos sequenciais.'),
(4, 'integridade', 'Garantia de consistência e validade das relações entre chaves primárias e estrangeiras.'),
(5, 'tls', 'Protocolo criptográfico que protege a comunicação em redes e navegadores (HTTPS).'),
(6, 'acid', 'Atomicidade, Consistência, Isolamento e Durabilidade em transações de banco de dados.'),
(7, 'uml', 'Linguagem de Modelagem Unificada utilizada para especificar e documentar sistemas.');
