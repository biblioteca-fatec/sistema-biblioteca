<?php
/**
 * Dados iniciais da Biblioteca Digital - Fatec Araraquara.
 */

function getInitialLibraryData(): array
{
    $categories = [
        'Programação & Web',
        'Banco de Dados & SQL',
        'Engenharia de Software',
        'Gestão & Negócios',
        'TCCs & Artigos Fatec',
    ];

    $courses = [
        'ADS' => 'Análise e Desenv. de Sistemas',
        'GCO' => 'Gestão Comercial',
        'GEM' => 'Gestão Empresarial',
        'SEG' => 'Segurança da Informação',
    ];

    $users = [
        1 => [
            'role' => 1,
            'name' => 'Ana Laura',
            'fullName' => 'Ana Laura (Aluna/Prof.)',
            'roleLabel' => 'Nível 1 • Aluna',
            'levelBadge' => 'Leitor',
            'badgeClass' => 'text-emerald-700',
            'ra' => '0040482511001',
            'raDisplay' => 'RA: 0040482511001 • Curso: ADS',
            'adminMeta' => 'RA: 0040482511001 • Nível 1 (Aluna)',
            'course' => 'ADS',
            'email' => 'ana.laura@fatec.sp.gov.br',
            'avatar' => 'A',
            'salt' => 'fatec_ara_salt_01',
            'passwordHash' => hash('sha256', 'fatec_ara_salt_01' . '12345678'),
        ],
        2 => [
            'role' => 2,
            'name' => 'Carlos Mendes',
            'fullName' => 'Carlos (Bibliotecário)',
            'roleLabel' => 'Nível 2 • Bibliotecário',
            'levelBadge' => 'Acervo',
            'badgeClass' => 'text-amber-700',
            'ra' => 'BIB-204',
            'raDisplay' => 'Matrícula: BIB-204 • Gestão Acervo',
            'adminMeta' => 'BIB-204 • Nível 2 (Bibliotecário)',
            'course' => 'ADS',
            'email' => 'carlos.mendes@fatec.sp.gov.br',
            'avatar' => 'C',
            'salt' => 'fatec_ara_salt_02',
            'passwordHash' => hash('sha256', 'fatec_ara_salt_02' . '12345678'),
        ],
        3 => [
            'role' => 3,
            'name' => 'Prof. Leonardo',
            'fullName' => 'Prof. Leonardo (Admin)',
            'roleLabel' => 'Nível 3 • Admin',
            'levelBadge' => 'Total',
            'badgeClass' => 'text-red-700',
            'ra' => 'ADM-001',
            'raDisplay' => 'Matrícula: ADM-001 • Acesso Total',
            'adminMeta' => 'ADM-001 • Nível 3 (Administrador)',
            'course' => 'ADS',
            'email' => 'leonardo.ferrucci@fatec.sp.gov.br',
            'avatar' => 'L',
            'salt' => 'fatec_ara_salt_03',
            'passwordHash' => hash('sha256', 'fatec_ara_salt_03' . '12345678'),
        ],
    ];

    $books = [
        [
            'id' => 1,
            'title' => 'PHP & MySQL: Desenvolvimento Web Procedural',
            'author' => 'Prof. Me. Leonardo Ferrucci',
            'category' => 'Programação & Web',
            'course' => 'ADS',
            'format' => 'PDF',
            'stock' => 4,
            'loans' => 54,
            'rating' => 4.9,
            'bg' => 'bg-[#2b579a]',
            'cover' => '',
            'synopsis' => 'Desenvolvimento web seguro utilizando PHP procedural, Prepared Statements, sanitização XSS e hash SHA-256.',
            'excerptPt' => [
                '1. Segurança e Integridade em Sistemas Web: O uso obrigatório de Prepared Statements garante que parâmetros enviados pelo usuário sejam tratados exclusivamente como dados, bloqueando tentativas de injeção SQL.',
                'Além disso, a normalização relacional e a aplicação de hash SHA-256 com salt baseado no login protegem as credenciais acadêmicas contra acesso não autorizado.'
            ],
            'excerptEn' => [
                '1. Security and Integrity in Web Systems (Translated): Mandatory use of Prepared Statements ensures that user-submitted parameters are handled strictly as data, blocking SQL injection attempts.',
                'Furthermore, relational normalization and SHA-256 hashing with login-based salt protect academic credentials against unauthorized access.'
            ],
        ],
        [
            'id' => 2,
            'title' => 'Código Limpo (Clean Code)',
            'author' => 'Robert C. Martin',
            'category' => 'Programação & Web',
            'course' => 'ADS',
            'format' => 'PDF',
            'stock' => 3,
            'loans' => 48,
            'rating' => 5.0,
            'bg' => 'bg-[#2f353b]',
            'cover' => '',
            'synopsis' => 'Boas práticas de legibilidade, organização de funções e manutenção de código.',
            'excerptPt' => [
                '1. Nomes Significativos e Funções Enxutas: Um código limpo lê-se como uma prosa bem escrita. Cada função deve ter uma única responsabilidade clara e previsível.',
                'Evitar duplicação e manter o escopo reduzido facilita a refatoração contínua e reduz o custo de manutenção em equipes acadêmicas e profissionais.'
            ],
            'excerptEn' => [
                '1. Meaningful Names and Small Functions (Translated): Clean code reads like well-written prose. Each function should have a single, clear, and predictable responsibility.',
                'Avoiding duplication and keeping scope small makes continuous refactoring easier and lowers maintenance cost.'
            ],
        ],
        [
            'id' => 3,
            'title' => 'Arquitetura de Redes e Segurança Web',
            'author' => 'Andrew S. Tanenbaum',
            'category' => 'Programação & Web',
            'course' => 'SEG',
            'format' => 'PDF',
            'stock' => 2,
            'loans' => 36,
            'rating' => 4.8,
            'bg' => 'bg-[#0d7a6f]',
            'cover' => '',
            'synopsis' => 'Protocolos HTTP/HTTPS, criptografia, proteção contra ataques e infraestrutura.',
            'excerptPt' => [
                '1. Camada de Transporte e TLS: O protocolo HTTPS encapsula a comunicação HTTP sobre TLS, assegurando confidencialidade, autenticidade e integridade dos pacotes trafegados.',
                'Boas políticas de cabeçalhos HTTP e validação de sessão impedem sequestro de cookies e ataques de interceptação.'
            ],
            'excerptEn' => [
                '1. Transport Layer and TLS (Translated): HTTPS encapsulates HTTP traffic over TLS, ensuring confidentiality, authenticity, and packet integrity.',
                'Strong HTTP header policies and session validation prevent cookie hijacking and interception attacks.'
            ],
        ],
        [
            'id' => 4,
            'title' => 'Algoritmos e Estruturas de Dados em C e PHP',
            'author' => 'Thomas H. Cormen',
            'category' => 'Programação & Web',
            'course' => 'ADS',
            'format' => 'PDF',
            'stock' => 5,
            'loans' => 41,
            'rating' => 4.7,
            'bg' => 'bg-[#4346b5]',
            'cover' => '',
            'synopsis' => 'Estruturas lineares, ordenação, busca eficiente e análise de complexidade.',
            'excerptPt' => [
                '1. Análise Assintótica e Busca Binária: Escolher a estrutura de dados adequada transforma operações quadráticas em consultas logarítmicas.',
                'Listas, pilhas, filas e tabelas hash formam a base para algoritmos escaláveis em sistemas web de alta demanda.'
            ],
            'excerptEn' => [
                '1. Asymptotic Analysis and Binary Search (Translated): Choosing the right data structure transforms quadratic operations into logarithmic queries.',
                'Lists, stacks, queues, and hash tables form the foundation for scalable algorithms in web systems.'
            ],
        ],
        [
            'id' => 5,
            'title' => 'Sistemas de Banco de Dados Relacionais',
            'author' => 'Ramez Elmasri & Shamkant Navathe',
            'category' => 'Banco de Dados & SQL',
            'course' => 'ADS',
            'format' => 'PDF',
            'stock' => 4,
            'loans' => 62,
            'rating' => 4.9,
            'bg' => 'bg-[#9e2622]',
            'cover' => '',
            'synopsis' => 'Modelagem entidade-relacionamento, álgebra relacional, SQL e normalização.',
            'excerptPt' => [
                '1. Integridade Referencial e Formas Normais: A normalização até a Terceira Forma Normal (3FN) elimina anomalias de inserção, atualização e exclusão.',
                'Chaves primárias e estrangeiras garantem integridade referencial consistente entre tabelas de obras, usuários e empréstimos.'
            ],
            'excerptEn' => [
                '1. Referential Integrity and Normal Forms (Translated): Normalization up to Third Normal Form (3NF) eliminates insertion, update, and deletion anomalies.',
                'Primary and foreign keys ensure consistent referential integrity across books, users, and loans tables.'
            ],
        ],
        [
            'id' => 6,
            'title' => 'SQL Prático e Consultas Analíticas',
            'author' => 'Carlos Alberto Heuser',
            'category' => 'Banco de Dados & SQL',
            'course' => 'ADS',
            'format' => 'PDF',
            'stock' => 3,
            'loans' => 39,
            'rating' => 4.8,
            'bg' => 'bg-[#c87408]',
            'cover' => '',
            'synopsis' => 'Joins, índices, transações ACID, views e otimização de consultas no MySQL/MariaDB.',
            'excerptPt' => [
                '1. Junções e Propriedades ACID: Consultas com INNER JOIN e LEFT JOIN permitem cruzar informações normalizadas com alto desempenho quando apoiadas por índices.',
                'Transações asseguram atomicidade e isolamento em reservas simultâneas no acervo.'
            ],
            'excerptEn' => [
                '1. Joins and ACID Properties (Translated): INNER JOIN and LEFT JOIN queries combine normalized records efficiently when backed by indexes.',
                'Transactions ensure atomicity and isolation during concurrent catalog reservations.'
            ],
        ],
        [
            'id' => 7,
            'title' => 'Engenharia de Software Moderna',
            'author' => 'Marco Tulio Valente',
            'category' => 'Engenharia de Software',
            'course' => 'ADS',
            'format' => 'PDF',
            'stock' => 5,
            'loans' => 45,
            'rating' => 4.9,
            'bg' => 'bg-[#0e7c47]',
            'cover' => '',
            'synopsis' => 'Engenharia de requisitos, arquitetura, testes de software e desenvolvimento ágil.',
            'excerptPt' => [
                '1. Requisitos, Arquitetura e Qualidade: A separação de responsabilidades entre interface, lógica de negócio e persistência facilita testes e evolução do sistema.',
                'Ciclos iterativos permitem validar entregas frequentes diretamente com os usuários finais.'
            ],
            'excerptEn' => [
                '1. Requirements, Architecture, and Quality (Translated): Separating presentation, business logic, and persistence simplifies testing and system evolution.',
                'Iterative cycles allow frequent validation directly with end users.'
            ],
        ],
        [
            'id' => 8,
            'title' => 'Modelagem Ágil com UML e Histórias de Usuário',
            'author' => 'Martin Fowler',
            'category' => 'Engenharia de Software',
            'course' => 'ADS',
            'format' => 'PDF',
            'stock' => 2,
            'loans' => 33,
            'rating' => 4.6,
            'bg' => 'bg-[#1e50a2]',
            'cover' => '',
            'synopsis' => 'Diagramas de casos de uso, classes, sequência e documentação enxuta.',
            'excerptPt' => [
                '1. Comunicação Visual com UML: Diagramas devem servir como ferramentas de comunicação objetiva entre analistas e desenvolvedores, evitando burocracia excessiva.',
                'Histórias de usuário bem definidas conectam regras de negócio aos critérios de aceitação.'
            ],
            'excerptEn' => [
                '1. Visual Communication with UML (Translated): Diagrams should serve as objective communication tools between analysts and developers, avoiding excess bureaucracy.',
                'Well-defined user stories connect business rules to acceptance criteria.'
            ],
        ],
        [
            'id' => 9,
            'title' => 'Administração de Marketing e Varejo',
            'author' => 'Philip Kotler',
            'category' => 'Gestão & Negócios',
            'course' => 'GCO',
            'format' => 'FÍSICO',
            'stock' => 4,
            'loans' => 28,
            'rating' => 4.7,
            'bg' => 'bg-[#7c2d12]',
            'cover' => '',
            'synopsis' => 'Posicionamento estratégico, comportamento do consumidor e gestão comercial.',
            'excerptPt' => [
                '1. Proposta de Valor e Segmentação: Compreender as necessidades do público-alvo permite alinhar oferta, canais de distribuição e relacionamento contínuo.',
                'Indicadores comerciais orientam decisões estratégicas no varejo físico e digital.'
            ],
            'excerptEn' => [
                '1. Value Proposition and Segmentation (Translated): Understanding target audience needs aligns offerings, distribution channels, and ongoing engagement.',
                'Commercial metrics guide strategic decisions in physical and digital retail.'
            ],
        ],
        [
            'id' => 10,
            'title' => 'Business Model Canvas na Prática',
            'author' => 'Alexander Osterwalder',
            'category' => 'Gestão & Negócios',
            'course' => 'GEM',
            'format' => 'PDF',
            'stock' => 3,
            'loans' => 31,
            'rating' => 4.8,
            'bg' => 'bg-[#3f3f46]',
            'cover' => '',
            'synopsis' => 'Proposta de valor, segmentos de clientes, canais e estrutura de custos.',
            'excerptPt' => [
                '1. Os Nove Blocos do Modelo de Negócios: Visualizar parceiros, atividades-chave e fontes de receita em um quadro único acelera o alinhamento estratégico.',
                'Prototipar hipóteses reduz riscos antes de escalar um novo empreendimento.'
            ],
            'excerptEn' => [
                '1. The Nine Building Blocks (Translated): Visualizing key partners, activities, and revenue streams on a single canvas speeds up strategic alignment.',
                'Prototyping hypotheses reduces risk before scaling a new venture.'
            ],
        ],
        [
            'id' => 11,
            'title' => 'TCC: Sistema Web para Biblioteca Acadêmica',
            'author' => 'Ana Laura, Ana Carolina, Larissa & Sylvia',
            'category' => 'TCCs & Artigos Fatec',
            'course' => 'ADS',
            'format' => 'PDF',
            'stock' => 1,
            'loans' => 25,
            'rating' => 5.0,
            'bg' => 'bg-[#5b21b6]',
            'cover' => '',
            'synopsis' => 'Projeto de Curricularização da Extensão desenvolvido na Fatec Araraquara.',
            'excerptPt' => [
                '1. Curricularização da Extensão na Fatec Araraquara: O sistema integra acervo físico e digital em uma interface acessível, com controle de acesso em três níveis.',
                'Recursos de acessibilidade em Libras, leitura integrada, grifos e reservas otimizam a experiência acadêmica.'
            ],
            'excerptEn' => [
                '1. University Extension Project at Fatec Araraquara (Translated): The platform integrates physical and digital collections in an accessible interface with three-tier access control.',
                'Libras accessibility, integrated reading, highlights, and reservations enhance the academic experience.'
            ],
        ],
    ];

    $collections = [
        ['id' => 1, 'name' => 'Projeto Biblioteca Fatec (4º Sem)', 'ids' => [1, 5, 7, 11]],
        ['id' => 2, 'name' => 'Leituras para Prova', 'ids' => [2, 6]],
    ];

    $loans = [
        [
            'id' => 101,
            'bookId' => 5,
            'title' => 'Sistemas de Banco de Dados Relacionais',
            'ra' => '0040482511001',
            'date' => '21/11/2026',
            'due' => '05/12/2026',
            'status' => 'Em andamento',
        ],
        [
            'id' => 102,
            'bookId' => 2,
            'title' => 'Código Limpo (Clean Code)',
            'ra' => '0040482511001',
            'date' => '12/11/2026',
            'due' => '26/11/2026',
            'status' => 'Devolvido',
        ],
    ];

    $reviews = [
        1 => [
            ['user' => 'Larissa Rodrigues (ADS)', 'stars' => 5, 'text' => 'Direto ao ponto para aplicar no projeto da disciplina!'],
        ],
        5 => [
            ['user' => 'Ana Carolina (ADS)', 'stars' => 5, 'text' => 'Ótima base para modelar o DER do banco de dados.'],
        ],
    ];

    $highlights = [
        1 => [
            'O uso obrigatório de Prepared Statements separa os comandos SQL dos dados enviados pelo usuário.',
        ],
    ];

    $glossary = [
        'prepared' => 'Instrução SQL pré-compilada que impede ataques de injeção de SQL.',
        'normalização' => 'Organização estrutural das tabelas para eliminar redundância de dados.',
        'procedural' => 'Estilo de programação baseado em funções e procedimentos sequenciais.',
        'integridade' => 'Garantia de consistência e validade das relações entre chaves primárias e estrangeiras.',
        'tls' => 'Protocolo criptográfico que protege a comunicação em redes e navegadores (HTTPS).',
        'acid' => 'Atomicidade, Consistência, Isolamento e Durabilidade em transações de banco de dados.',
        'uml' => 'Linguagem de Modelagem Unificada utilizada para especificar e documentar sistemas.',
    ];

    $notifications = [
        'Nenhum livro em atraso no seu RA.',
        '2 novas obras adicionadas para o curso de ADS.',
        'Sessão integrada com controle de acesso RBAC (3 níveis).',
    ];

    return [
        'currentRole' => 1,
        'categories' => $categories,
        'courses' => $courses,
        'users' => $users,
        'books' => $books,
        'collections' => $collections,
        'loans' => $loans,
        'reviews' => $reviews,
        'highlights' => $highlights,
        'glossary' => $glossary,
        'supportTickets' => [],
        'notifications' => $notifications,
    ];
}
