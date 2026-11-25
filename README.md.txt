# Biblioteca Digital • Fatec Araraquara (PHP Modular)

1. Coloque a pasta `sistema-biblioteca` dentro de `C:\xampp\htdocs\`.
2. Inicie o módulo **Apache** no painel do XAMPP.
3. Acesse `http://localhost/sistema-biblioteca/` no navegador (Chrome, Edge ou Firefox).

## Estrutura de Pastas
- `index.php` — Ponto de entrada principal que integra todas as seções.
- `php/` — Seções da página (`sidebar.php`, `header.php`, `estantes.php`, `colecoes.php`, `emprestimos.php`, `suporte.php`, `gestao.php`, `modais.php`), dados (`dados.php`), configuração/sessão (`config.php`) e API (`api.php`).
- `css/` — Estilos globais (`global.css`) e um arquivo CSS correspondente para cada seção PHP (`sidebar.css`, `header.css`, `estantes.css`, `colecoes.css`, `emprestimos.css`, `suporte.css`, `gestao.css`, `modais.css`).
- `js/` — Scripts modularizados (`tailwind-config.js`, `app.js`, `estantes.js`, `colecoes.js`, `emprestimos.js`, `suporte.js`, `gestao.js`, `modais.js`).
- `uploads/covers/` — Capas enviadas pelo formulário de gestão.
