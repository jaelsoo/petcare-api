# PetCare · API REST com CI/CD

[![CI](https://github.com/jaelsoo/petcare-api/actions/workflows/ci.yml/badge.svg)](https://github.com/jaelsoo/petcare-api/actions/workflows/ci.yml)

API REST da clínica veterinária fictícia **PetCare**, feita em **PHP puro** (sem framework), com banco **MariaDB/MySQL** e autenticação por **token**.

**O problema:** a recepção e o site da clínica precisam consultar e cadastrar os **tutores** (donos) e os **pets** atendidos, com segurança.

**Funcionalidades:**
- **Qualquer pessoa** pode consultar tutores e pets.
- **Só funcionários autenticados** (com token) podem cadastrar, alterar e excluir.
- Um **painel web** (HTML + JavaScript) usa a própria API pelo navegador.

**O objetivo deste projeto** (trabalho final de **Integração DevOps**) é colocar essa API, criada na disciplina de Programação Web, dentro de uma **"linha de montagem" automática**:

```
código → branch → Pull Request → pipeline (validação + testes) → imagem Docker
       → publicação no GHCR (com versão) → implantação → monitoramento (/health e logs)
```

## Integrantes

| Nome | RA | Responsabilidade |
|---|---|---|
| Jaelson | __________ | Repositório, Docker, observabilidade e testes (a base) |
| Bruna | __________ | Pipeline de CI, falha controlada, publicação da imagem e DevSecOps (a automação) |
| Matheus | __________ | Deploy e rollback, README, evidências e apresentação (a entrega) |

## Tecnologias e ferramentas

| Área | Ferramenta |
|---|---|
| Aplicação | PHP 8.2 puro, PDO com prepared statements, Apache com `.htaccess` (mod_rewrite) |
| Banco de dados | MariaDB 11.4 |
| Contêineres | Docker e Docker Compose |
| Testes | PHPUnit 11 (instalado pelo Composer) e REST Client do VS Code (`requisicoes.http`) |
| Versionamento | Git e GitHub (GitHub Flow, Pull Requests, Releases) |
| CI/CD | GitHub Actions |
| Artefato | Imagem Docker no GitHub Container Registry (GHCR) |
| Segurança | GitHub Secrets, Trivy, Dependabot |
| Ambiente de desenvolvimento | GitHub Codespaces (opcional: Docker já instalado, roda no navegador) |

## Estrutura dos arquivos

```
petcare/
├── index.php                 # roteador: um "if" para cada rota (inclui o /health)
├── funcoes.php               # responder(), lerJson(), exigirToken(), validações, registrarLog()
├── Conexao.php               # conexão PDO; lê o banco de variáveis de ambiente
├── Tutor.php / Pet.php       # consultas SQL dos tutores e dos pets
├── Autenticacao.php          # login, geração e verificação de tokens, logout
├── .htaccess                 # manda as URLs para o index.php
├── banco.sql                 # cria o banco do zero, com dados de exemplo
├── requisicoes.http          # requisições de teste de todas as rotas
├── painel/                   # telas (HTML + CSS + JS) que usam a API
├── Dockerfile                # imagem da API (PHP 8.2 + Apache)
├── docker-compose.yml        # ambiente de desenvolvimento: API + banco
├── docker-compose.prod.yml   # ambiente de produção: imagem pronta do GHCR
├── deploy.sh                 # implantação e rollback por versão
├── .env.example              # modelo das variáveis (sem senhas reais)
├── composer.json / phpunit.xml
├── tests/
│   ├── Unit/                 # testes das validações (sem banco)
│   └── Api/                  # testes das rotas (com a API rodando)
└── .github/
    ├── workflows/ci.yml      # pipeline de CI/CD
    └── dependabot.yml        # atualizações automáticas de dependências
```

## Como executar (Docker)

Pré-requisito: **Docker com Docker Compose**. Sem Docker no computador? Abra o repositório no **GitHub Codespaces** (*Code → Codespaces → Create codespace on main*): ele já vem com tudo.

```bash
cp .env.example .env          # depois troque as senhas dentro do .env
docker compose up -d --build  # sobe a API e o banco (o banco.sql é carregado sozinho)
docker compose ps             # os dois serviços devem ficar "healthy"
```

| O quê | Endereço |
|---|---|
| API | http://localhost:8080 |
| Saúde da API | http://localhost:8080/health |
| Painel | http://localhost:8080/painel/ |

Para parar: `docker compose down` (com `-v` apaga também os dados do banco).

> O `.env` guarda as senhas do banco e **nunca vai para o Git** (está no `.gitignore`). No repositório fica só o `.env.example`, sem senhas reais.

### Testar a API manualmente
- **REST Client:** abra o `requisicoes.http` no VS Code e clique em **Send Request** em cada requisição, de cima para baixo. A requisição de login guarda o token sozinha para as rotas protegidas.
- **Painel:** abra http://localhost:8080/painel/. O login já vem preenchido com o usuário de teste.

## Testes automatizados

São **17 testes** com **PHPUnit**, que rodam sozinhos no pipeline a cada Pull Request e a cada push.

```bash
composer install
vendor/bin/phpunit --testsuite unit --testdox   # 10 testes (não precisam do banco)
vendor/bin/phpunit --testsuite api --testdox    # 7 testes (precisam da API rodando)
```

| Tipo | Caso testado |
|---|---|
| Unitário | Aceita login com e-mail e senha |
| Unitário | Rejeita login sem e-mail e sem senha |
| Unitário | Aceita tutor válido |
| Unitário | Rejeita tutor com e-mail inválido |
| Unitário | Aceita pet válido |
| Unitário | Rejeita pet com espécie inválida |
| Unitário | Aceita pet da espécie réptil |
| Unitário | Rejeita pet com peso acima de 200 kg |
| Unitário | Rejeita pet com data de nascimento no futuro |
| Unitário | `montarPet` limpa espaços e transforma raça vazia em `null` |
| API | `/health` informa que a API e o banco estão OK (200) |
| API | Lista tutores sem precisar de token (200) |
| API | Login com senha correta devolve token de 64 caracteres (200) |
| API | Login com senha errada (401) |
| API | Cadastrar tutor sem token (401) |
| API | Cadastrar pet com dados inválidos (422) |
| API | Rota inexistente (404) |

## Versionamento e branches

- **GitHub Flow:** a `main` está sempre funcionando. Cada tarefa é feita numa **branch curta** (`feature/...`, `fix/...`, `docs/...`) e volta para a `main` por **Pull Request**.
- **Proteção da `main`:** ninguém faz commit direto nela. Todo PR precisa de **1 aprovação** de outro integrante e do **pipeline verde**.
- **Commits** pequenos, no padrão **Conventional Commits**: `feat:`, `fix:`, `test:`, `ci:`, `docs:`, `chore:`.
- **Versões da aplicação:** tags semânticas (`v1.0.0`, `v1.1.0`) criadas pelas **Releases** do GitHub. Cada tag gera uma imagem Docker com o mesmo número.

## Pipeline de CI/CD (GitHub Actions)

Arquivo: [`.github/workflows/ci.yml`](.github/workflows/ci.yml). Roda a cada **Pull Request** para a `main`, a cada **push na `main`** e a cada **tag `v*`**.

**Job 1: Validar e testar** (todos os eventos)

| # | Etapa | O que faz |
|---|---|---|
| 1 | Checkout | Obtém o código do commit |
| 2 | Trivy: segredos | Procura senhas e tokens esquecidos no código; **bloqueia** se achar |
| 3 | PHP 8.2 + Composer | Prepara o ambiente e instala as dependências |
| 4 | Validação | `php -l` em todos os arquivos PHP (erro de sintaxe derruba o pipeline) |
| 5 | Testes unitários | 10 testes das regras de validação |
| 6 | `.env` pelos Secrets | Cria o `.env` com as senhas guardadas nos GitHub Secrets |
| 7 | API + banco | `docker compose up --wait`: espera os dois ficarem saudáveis |
| 8 | Testes de API | 7 testes contra a API de verdade |
| 9 | Imagem Docker | Constrói o artefato (`docker build`) |
| 10 | Trivy: imagem | Relatório das vulnerabilidades altas e críticas da imagem |

**Job 2: Publicar imagem no GHCR** (só em push na `main` e em tags `v*`, e **só se o job 1 passar**)
Faz login no GHCR com o `GITHUB_TOKEN`, gera as tags da imagem e publica.

Se qualquer etapa falhar, o pipeline fica **vermelho**, o merge do PR é **bloqueado** e **nenhuma imagem é publicada**.

### Execuções de exemplo
- ❌ **Falha controlada:** https://github.com/jaelsoo/petcare-api/actions/runs/46703519927
  Adicionamos a espécie `reptil` sem atualizar o teste `testRejeitaPetComEspecieInvalida`, que esperava a lista antiga de espécies. O log da etapa "Testes unitários" mostrou o teste e a mensagem esperada. O merge ficou bloqueado e a imagem não foi construída.
- ✅ **Correção:** https://github.com/jaelsoo/petcare-api/actions/runs/46706250459
  O teste foi atualizado e ganhou um teste novo (`testAceitaPetDaEspecieReptil`). Pipeline verde, PR integrado.
- ✅ **Publicação da v1.0.0:** https://github.com/jaelsoo/petcare-api/actions/runs/46710157162

## Artefato: imagem Docker

- Construída pelo [`Dockerfile`](Dockerfile): PHP 8.2 + Apache, extensão `pdo_mysql`, `php.ini` de produção e `HEALTHCHECK`.
- Fica no **GitHub Container Registry**: https://github.com/jaelsoo/petcare-api/pkgs/container/petcare-api
- Cada imagem recebe três tags:

| Tag | Significado |
|---|---|
| `1.0.0`, `1.1.0`... | A **versão** (criada por uma Release) |
| `sha-abc1234` | O **commit** exato que gerou a imagem (rastreabilidade) |
| `latest` | A versão mais recente da `main` |

- A versão também vai para dentro da imagem (`APP_VERSION`) e aparece no `/health`.

```bash
docker pull ghcr.io/jaelsoo/petcare-api:1.0.0
```

## Implantação, atualização e rollback

O processo tem quatro etapas:

```
CONSTRUÇÃO (docker build) → TESTE (PHPUnit) → ENTREGA (imagem no GHCR) → IMPLANTAÇÃO (deploy.sh)
└────────────── automático, no GitHub Actions ──────────────┘
```

**Ambientes:**

| Ambiente | Arquivo | Imagem | Porta |
|---|---|---|---|
| Desenvolvimento | `docker-compose.yml` | construída a partir do código | 8080 |
| Produção (local) | `docker-compose.prod.yml` | **baixada pronta do GHCR**, na versão escolhida | 8090 |

Cada ambiente tem o seu próprio banco e o seu próprio volume de dados.

**Implantar, atualizar e fazer rollback:**

```bash
./deploy.sh 1.0.0   # implanta a versão 1.0.0
./deploy.sh 1.1.0   # atualização
./deploy.sh 1.0.0   # rollback: o mesmo comando, com a versão anterior
cat deploys.log     # histórico das implantações
```

O `deploy.sh` baixa a imagem da versão pedida, troca o contêiner da API, **espera o healthcheck** dizer que ela está saudável e mostra o `/health`. Se a versão não existir no GHCR, o script para e a versão atual **continua no ar**. Os dados do banco ficam num volume separado, então trocar de versão **não apaga** os tutores e pets cadastrados.

## Segurança (DevSecOps)

| Prática | Onde | Como protege |
|---|---|---|
| `.env` fora do Git | `.gitignore` | Senhas nunca vão para o repositório |
| GitHub Secrets | pipeline | Senhas do CI guardadas criptografadas e escondidas nos logs (`***`) |
| `GITHUB_TOKEN` | publicação | Credencial temporária para o GHCR, sem senha fixa |
| Permissões mínimas | `ci.yml` (`permissions:`) | O pipeline só lê o código; só o job de publicação escreve pacotes |
| Trivy (segredos) | pipeline | Bloqueia o pipeline se achar senha ou token no código |
| Trivy (imagem) | pipeline | Relatório de vulnerabilidades altas e críticas da imagem |
| Dependabot | `.github/dependabot.yml` | Abre PRs de atualização (Composer, Docker e Actions); cada PR passa pelo pipeline. Saltos incompatíveis com o PHP 8.2 são ignorados. |
| `.dockerignore` | imagem | `.env`, `.git`, testes e arquivos do Composer não entram na imagem |
| Usuário próprio no banco | `docker-compose.yml` | A API não usa o `root` do banco |
| `php.ini` de produção | `Dockerfile` | Erros internos não aparecem para quem chama a API |

**Na própria API:**
- Senha gravada com `password_hash` e conferida com `password_verify`. O hash nunca aparece nas respostas.
- Token aleatório de 64 caracteres (`bin2hex(random_bytes(32))`), válido por **2 horas**. `POST /logout` apaga o token.
- Rotas protegidas exigem `Authorization: Bearer <token>`: sem token ou com token inválido, a resposta é 401.
- Login errado responde sempre "E-mail ou senha inválidos", sem dizer se o erro foi no e-mail ou na senha.
- Todas as consultas usam `prepare()` + `execute()`: nenhum valor do cliente é colado no SQL.

## Observabilidade (monitoramento)

- **`GET /health`**: responde **200** quando a API e o banco estão OK e **503** quando o banco está fora do ar. Informa também a **versão** da aplicação.
  ```json
  {"status": "ok", "banco": "ok", "versao": "1.0.0", "horario": "2026-12-01 18:00:00"}
  ```
- **Logs:** cada requisição (método, rota, status e tempo) e cada erro vão para a saída do contêiner.
  ```bash
  docker compose logs -f api
  ```
- **`HEALTHCHECK` do Docker:** a cada 10 s o Docker chama o `/health`. Depois de 3 falhas seguidas, o contêiner fica **`unhealthy`** (`docker compose ps`).

**Teste rápido de falha:** `docker compose stop db` → o `/health` responde 503, o log mostra o erro e o contêiner da API fica `unhealthy`. `docker compose start db` → tudo volta a `healthy`.

---

## Usuário de teste (login)

| E-mail | Senha |
|---|---|
| `admin@petcare.com` | `petcare123` |

```
POST http://localhost:8080/login
Content-Type: application/json

{"email": "admin@petcare.com", "senha": "petcare123"}
```

A senha está gravada no banco só como hash (`password_hash`), nunca em texto puro.

## Rotas

| Método | Rota | Token | Sucesso | Erros |
|---|---|---|---|---|
| GET | `/health` | não | 200 com status e versão | 503 (banco fora do ar) |
| POST | `/login` | não | 200 com o token | 401, 422, 400 |
| POST | `/logout` | sim | 204 | 401 |
| GET | `/tutores` | não | 200 com total e lista | — |
| GET | `/tutores/{id}` | não | 200 | 404 |
| GET | `/tutores/{id}/pets` | não | 200 com os pets do tutor | 404 |
| POST | `/tutores` | sim | 201 com o id criado | 401, 409, 422, 400 |
| PUT | `/tutores/{id}` | sim | 200 com o tutor alterado | 401, 404, 409, 422, 400 |
| DELETE | `/tutores/{id}` | sim | 204 | 401, 404, 409 (tutor com pets) |
| GET | `/pets` (filtro opcional `?especie=gato`) | não | 200 com total e lista | — |
| GET | `/pets/{id}` | não | 200 com o nome do tutor (JOIN) | 404 |
| POST | `/pets` | sim | 201 com o pet criado | 401, 422, 400 |
| PUT | `/pets/{id}` | sim | 200 com o pet alterado | 401, 404, 422, 400 |
| DELETE | `/pets/{id}` | sim | 204 | 401, 404 |
| qualquer outra | — | — | — | 404 "Rota não encontrada" |

Todo erro segue o formato `{"detail": "mensagem"}`. Nos erros de validação (422), o `detail` é uma **lista** com um texto para cada campo errado.

### Formato dos dados

Tutor:

```json
{"nome": "Ana Souza", "telefone": "(11) 98888-1111", "email": "ana.souza@email.com"}
```

Pet (`raca` é opcional e pode ser `null`; `especie` é uma de `cachorro`, `gato`, `ave`, `roedor`, `reptil`, `outro`):

```json
{"nome": "Rex", "especie": "cachorro", "raca": "Labrador", "data_nascimento": "2019-03-15", "peso_kg": 32.5, "tutor_id": 2}
```

## Modelagem do banco

O banco tem quatro tabelas: `perfil`, `usuario`, `pets` e `tokens`.

- **perfil**: tipos de usuário. `1 = Funcionário`, `2 = Tutor`.
- **usuario**: guarda **funcionários e tutores** na mesma tabela; o `id_perfil` diz quem é quem.
  O `email` é `UNIQUE`; nome, telefone e e-mail são `NOT NULL`.
- **pets**: cada pet tem um dono em `id_usuario` (chave estrangeira para `usuario`). `raca` pode ser nula.
- **tokens**: tokens de acesso gerados no login, com `token UNIQUE` e `expira_em`. `id_usuario` é chave estrangeira para `usuario`.

Como os tutores ficam na tabela `usuario`, a API faz a "tradução":

- `GET /tutores` e as outras rotas de tutores só enxergam usuários com `id_perfil = 2` (Tutor).
- No JSON, a coluna `id_usuario` do pet aparece como **`tutor_id`**, e `id_pets` aparece como **`id`** (com `AS` no SQL).
- Só usuários com perfil **Funcionário** conseguem fazer login.
- Tutor não faz login, mas a coluna `senha_hash` é `NOT NULL`. Por isso, ao cadastrar um tutor,
  a API grava o hash de um texto aleatório que ninguém conhece.
- O `tutor_id` de um pet precisa ser de um usuário com perfil Tutor.

## Regra para excluir tutores

**Escolhemos impedir a exclusão de tutores que ainda têm pets.**

No banco, a chave estrangeira `pets.id_usuario` está com `ON DELETE RESTRICT`. Na API, o `DELETE /tutores/{id}`
confere antes se o tutor tem pets; se tiver, responde **409** com a mensagem
"Tutor possui pets cadastrados. Exclua ou transfira os pets antes.".

Justificativa: o pet tem histórico na clínica. Se o `ON DELETE CASCADE` apagasse os pets junto,
um clique errado faria sumir vários registros sem aviso. Tutor sem pets é excluído normalmente (204).

Já os **tokens** usam `ON DELETE CASCADE`: se um usuário for apagado, os tokens dele vão junto.

## Alternativa: executar no XAMPP (sem Docker)

1. Coloque a pasta do projeto em `C:\xampp\htdocs\petcare` e ligue o **Apache** e o **MySQL**.
2. Importe o `banco.sql` pelo phpMyAdmin (aba **Importar**).
3. Abra `http://localhost/petcare/`. Sem variáveis de ambiente, a conexão usa o padrão do XAMPP (`localhost`, usuário `root`, sem senha).
4. No `requisicoes.http`, troque o `@base` para `http://localhost/petcare`.
