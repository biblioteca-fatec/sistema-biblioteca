# Biblioteca Digital • Fatec Araraquara

Sistema web de biblioteca digital e física para a Fatec Araraquara. Alunos consultam o acervo em estantes virtuais, leem PDFs, reservam livros físicos e organizam coleções pessoais. Bibliotecários e administradores gerenciam o acervo, os empréstimos e os usuários.

Feito em **PHP + MySQL** (sem framework), com **Tailwind CSS** no front-end. O layout é responsivo (celular, tablet e desktop) e tem modo claro e escuro.

---

## Funcionalidades

**Para todos os usuários**
- **Estantes virtuais** com busca, filtros rápidos (prateleira, curso, formato) e zoom dos livros.
- **Página da obra** com sinopse, ficha técnica, avaliações e livros relacionados.
- **Leitor de PDF** com grifo de trechos e dicionário/glossário.
- **Coleções pessoais** (criar, renomear, excluir e adicionar livros).
- **Avaliações** com estrelas e comentários.
- **Perfil**, troca de senha e **suporte** (envio de mensagens e recuperação de senha).
- **Notificações** e **tema claro/escuro** (preferência salva no navegador).

**Para alunos**
- Pedido de empréstimo de livro físico (fica como *Solicitado* até a aprovação).
- Pedido de renovação do empréstimo.

**Para bibliotecários**
- **Gestão do acervo:** cadastro, edição e exclusão de livros, upload e remoção de capas, relatório com ordenação e paginação.
- **Empréstimos:** aprovar reservas, renovar (+14 dias) e registrar devoluções.

**administradores**
- **Usuários:** cadastro, listagem e exclusão (o bibliotecário só cadastra alunos).

### Níveis de acesso

| Nível | Login | Pode |
|---|---|---|
| 1 · Aluno | aba **Aluno** | Consultar, ler, reservar, avaliar, criar coleções |
| 2 · Bibliotecário | aba **Funcionário** | Tudo do aluno + gestão do acervo e dos empréstimos + cadastro de alunos |
| 3 · Admin | aba **Funcionário** | Tudo do bibliotecário + cadastro e exclusão de qualquer nível de usuário |

### Regras de empréstimo
- Prazo padrão de **14 dias**, contado a partir da aprovação.
- Renovações somam mais **14 dias**.
- Status possíveis: `Solicitado` → `Reservado` → `Em andamento` / `Renovado` → `Devolvido`.

---

## Tecnologias

- **PHP** 7.4+ (mysqli, sessões nativas)
- **MySQL / MariaDB** (charset `utf8mb4`)
- **Tailwind CSS** via CDN (configuração em `js/tailwind-config.js`)
- **JavaScript** puro (sem bundler) e CSS por seção
- **XAMPP** como ambiente de desenvolvimento recomendado

---

## Como rodar (XAMPP)

1. Copie a pasta `sistema-biblioteca` para `C:\xampp\htdocs\`.
2. No painel do XAMPP, inicie o **Apache** e o **MySQL**.
3. Importe o banco: abra o phpMyAdmin (`http://localhost/phpmyadmin`), vá em **Importar** e selecione o arquivo `schema.sql`. Ele cria o banco `biblioteca_fatec`, as tabelas e os dados de teste.
4. Se necessário, ajuste a conexão em `php/conecta.php`:
   ```php
   $computador = "localhost";
   $usuario    = "root";
   $senha      = "";                  // sua senha do MySQL
   $db         = "biblioteca_fatec";
   $porta      = 3308;                // se falhar, tenta a porta 3306 automaticamente
   ```
5. Acesse `http://localhost/sistema-biblioteca/login.php` (Chrome, Edge ou Firefox).

> A pasta `uploads/covers/` e a pasta `php/sessions/` precisam ter permissão de escrita pelo Apache.

### Usuários de teste

A senha padrão de todos é **`12345678`**.

| Nível | RA / Matrícula | Nome |
|---|---|---|
| Aluno | `0040482511001` | Ana Laura |
| Bibliotecário | `BIB-204` | Carlos Mendes |
| Admin | `ADM-001` | Prof. Leonardo |

---

## Estrutura do projeto

```
sistema-biblioteca/
├── index.php              # Página principal (integra todas as seções)
├── login.php              # Tela de login (Aluno / Funcionário)
├── obra.php               # Página de detalhes de uma obra
├── schema.sql             # Banco de dados + dados de teste
├── php/
│   ├── conecta.php        # Conexão com o MySQL
│   ├── config.php         # Sessão, helpers e montagem do estado
│   ├── dados.php          # Consultas ao banco
│   ├── api.php            # API JSON (login, livros, empréstimos, coleções…)
│   ├── sidebar.php  header.php  footer.php  modais.php
│   ├── estantes.php  colecoes.php  emprestimos.php
│   ├── gestao.php  gestao_usuarios.php  usuarios.php
│   └── perfil.php  suporte.php
├── css/                   # global.css + um CSS por seção
├── js/                    # app.js + um JS por seção (estantes, modais, obra…)
├── img/                   # Logos, ícones e capas de exemplo
└── uploads/covers/        # Capas enviadas pelo formulário de gestão
```

---

## Banco de dados

Banco `biblioteca_fatec`, com as tabelas:

| Tabela | Conteúdo |
|---|---|
| `usuarios` | Alunos, bibliotecários e admins (RA, curso, e-mail, senha com salt) |
| `livros` | Acervo (formato PDF ou FÍSICO, estoque, nota, capa, sinopse, trechos) |
| `categorias` / `cursos` | Prateleiras e cursos usados nos filtros |
| `emprestimos` | Pedidos, reservas, renovações e devoluções |
| `colecoes` | Coleções pessoais de cada usuário |
| `avaliacoes` | Notas e comentários |
| `grifos` | Trechos grifados no leitor |
| `glossario` | Termos do dicionário |
| `suporte` | Mensagens enviadas pela central de suporte |

O `php/config.php` também cria tabelas e colunas que faltarem caso você tenha importado uma versão antiga do `schema.sql`.

---

## API

Todas as ações passam por `php/api.php` (JSON), com verificação do nível de acesso no servidor:

`login` · `logout` · `recover_password` · `change_password` · `save_book` · `remove_cover` · `delete_book` · `reserve_book` · `approve_reservation` · `request_renewal` · `renew_loan` · `return_loan` · `create_collection` · `rename_collection` · `delete_collection` · `add_to_collection` · `remove_from_collection` · `add_review` · `add_highlight` · `submit_support` · `create_user` · `list_users` · `delete_user`

---

## Segurança

- Consultas com *prepared statements*.
- Textos escapados no HTML (`e()`), contra XSS.
- Cookie de sessão `HttpOnly` e `SameSite=Lax`.
- Bloqueio de 60 segundos após 5 tentativas de login erradas.
- Permissões conferidas no servidor em cada ação da API.

**Antes de publicar em produção:** troque a senha dos usuários de teste, defina uma senha para o usuário do MySQL (em vez de `root` sem senha) e considere trocar o hash `SHA2 + salt` por `password_hash()` (bcrypt/argon2).

---

## Responsividade

- **Celular:** menu lateral vira barra horizontal no topo, tabelas viram cartões e o modal ocupa quase a tela toda.
- **Tablet:** barra lateral compacta e página da obra em duas colunas.
- **Desktop:** layout completo com barra lateral fixa e controles de zoom das estantes.

---

## Sobre

Projeto acadêmico da **Fatec Araraquara** (CPS).
