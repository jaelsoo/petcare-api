# PetCare · API REST em PHP

API REST da clínica veterinária fictícia **PetCare**, feita em **PHP puro** (sem framework), com banco **MySQL** e autenticação por **token**.

Com ela, a recepção e o site da clínica podem consultar e cadastrar os **tutores** (donos) e os **pets** atendidos:

- **Qualquer pessoa** pode consultar tutores e pets.
- **Só funcionários autenticados** (com token) podem cadastrar, alterar e excluir.

Trabalho 1 da disciplina de Programação Web com PHP (Prof. Jr).

## Integrantes

| Nome | RA |
|---|---|
| _________________________ | __________ |
| _________________________ | __________ |
| _________________________ | __________ |

## Tecnologias

- PHP 8 puro (sem framework e sem Composer)
- MySQL/MariaDB (o que vem no XAMPP)
- PDO com prepared statements
- Apache do XAMPP com `.htaccess` (mod_rewrite)
- Extensão REST Client do VS Code para os testes (`requisicoes.http`)

## Estrutura dos arquivos

```
petcare/
├── index.php          # roteador: $metodo, $caminho, $base e um "if" para cada rota
├── funcoes.php        # responder(), lerJson(), exigirToken(), validações
├── Conexao.php        # classe Conexao: cria a conexão PDO com o banco
├── Tutor.php          # classe Tutor: consultas SQL dos tutores
├── Pet.php            # classe Pet: consultas SQL dos pets (com JOIN)
├── Autenticacao.php   # classe Autenticacao: login, geração e verificação de tokens, logout
├── .htaccess          # manda as URLs para o index.php e repassa o cabeçalho Authorization
├── banco.sql          # cria o banco petcare do zero, com dados de exemplo
├── requisicoes.http   # requisições de teste de todas as rotas (sucesso e erro)
├── painel/            # telas simples (HTML + CSS + JavaScript) que usam a API
│   ├── index.html
│   ├── estilo.css
│   └── app.js
└── README.md
```

## Requisitos para rodar

- XAMPP com **Apache** e **MySQL** (PHP 8.0 ou mais novo, por causa do `str_starts_with`)
- VS Code com a extensão **REST Client** (Huachao Mao)

## Como instalar e executar no XAMPP

1. Coloque a pasta **`petcare`** dentro de `C:\xampp\htdocs` (por exemplo, clonando o repositório lá dentro).
   O caminho final deve ser `C:\xampp\htdocs\petcare\index.php`.
2. Abra o painel do XAMPP e clique em **Start** no **Apache** e no **MySQL**.
3. Crie o banco (próxima seção).
4. Abra `http://localhost/petcare/` no navegador. Deve aparecer a mensagem de boas-vindas em JSON.

> A API responde em `http://localhost/petcare/`. Se a pasta tiver outro nome, o endereço muda junto
> (o `index.php` descobre a pasta sozinho), mas o `@base` do `requisicoes.http` precisa ser ajustado.

### Como criar o banco

O `banco.sql` **apaga e recria** o banco `petcare` com todas as tabelas e os dados de exemplo.
Pode rodar quantas vezes quiser para voltar ao estado inicial.

**Pelo phpMyAdmin:** abra `http://localhost/phpmyadmin`, vá na aba **Importar**, escolha o `banco.sql` e clique em **Executar**.

**Pelo terminal:**

```
C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\petcare\banco.sql
```

A conexão está em `Conexao.php`: host `localhost`, porta `3306`, usuário `root` e senha vazia (o padrão do XAMPP).
Se o seu MySQL tiver senha, troque a variável `$pass`.

### Como executar as requisições

1. Abra a pasta `petcare` no VS Code e abra o arquivo `requisicoes.http`.
2. Rode o `banco.sql` antes, para os ids baterem com os comentários.
3. Clique em **Send Request** em cada requisição, **de cima para baixo**.
   - A requisição **1.1 (login)** guarda o token sozinha na variável `{{token}}`;
     as rotas protegidas abaixo dela já usam esse token.
   - O título de cada requisição diz o status esperado (ex.: `-> 201`).
   - A seção 6 faz o logout, e a seção 7 mostra como testar um token expirado.

### Painel (telas para usar a API pelo navegador)

Abra **http://localhost/petcare/painel/** com o Apache e o MySQL ligados.

O painel é só uma demonstração: ele não acessa o banco diretamente, faz tudo chamando as rotas da API com `fetch()`.

- **Login / Sair:** já vem preenchido com o usuário de teste. O token fica guardado na aba do navegador.
- **Tutores:** tabela com todos os tutores, botões **Editar**, **Excluir** e **Ver pets**, e um formulário que cadastra (POST) ou altera (PUT).
- **Pets:** tabela com o nome do tutor (vindo do JOIN), filtro por espécie, botões **Editar** e **Excluir**, e um formulário de cadastro e alteração.
- **Mensagens:** cada ação mostra no topo o status HTTP e o `detail` devolvido pela API, inclusive a lista de erros do 422 e os erros 401 e 409.

Sem login, as tabelas aparecem normalmente; ao tentar salvar ou excluir, a API responde 401.

## Usuário de teste (login)

| E-mail | Senha |
|---|---|
| `admin@petcare.com` | `petcare123` |

```
POST http://localhost/petcare/login
Content-Type: application/json

{"email": "admin@petcare.com", "senha": "petcare123"}
```

A senha está gravada no banco só como hash (`password_hash`), nunca em texto puro.

## Rotas

| Método | Rota | Token | Sucesso | Erros |
|---|---|---|---|---|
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

Pet (`raca` é opcional e pode ser `null`; `especie` é uma de `cachorro`, `gato`, `ave`, `roedor`, `outro`):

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

- `GET /tutores` e as outras rotas de tutores só enxergam usuários com `id_perfil = 2` (Tutor). O funcionário de id 1 não aparece como tutor.
- No JSON, a coluna `id_usuario` do pet aparece como **`tutor_id`**, e `id_pets` aparece como **`id`** (com `AS` no SQL).
- Só usuários com perfil **Funcionário** conseguem fazer login.
- Tutor não faz login, mas a coluna `senha_hash` é `NOT NULL`. Por isso, ao cadastrar um tutor,
  a API grava o hash de um texto aleatório que ninguém conhece.
- O `tutor_id` de um pet precisa ser de um usuário com perfil Tutor (não pode ser o funcionário).

## Regra para excluir tutores

**Escolhemos impedir a exclusão de tutores que ainda têm pets.**

No banco, a chave estrangeira `pets.id_usuario` está com `ON DELETE RESTRICT`. Na API, o `DELETE /tutores/{id}`
confere antes se o tutor tem pets; se tiver, responde **409** com a mensagem
"Tutor possui pets cadastrados. Exclua ou transfira os pets antes.".

Justificativa: o pet tem histórico na clínica. Se o `ON DELETE CASCADE` apagasse os pets junto,
um clique errado faria sumir vários registros sem aviso. Com a regra escolhida, quem quiser excluir
o tutor precisa antes excluir os pets ou passar os pets para outro tutor (com `PUT /pets/{id}`, trocando o `tutor_id`).
Tutor sem pets é excluído normalmente (204).

Já os **tokens** usam `ON DELETE CASCADE`: se um usuário for apagado, os tokens dele não servem para mais nada e vão junto.

## Segurança

- Senha gravada com `password_hash` e conferida com `password_verify`. O hash nunca aparece nas respostas.
- Token aleatório de 64 caracteres: `bin2hex(random_bytes(32))`, válido por **2 horas**.
- Rotas protegidas chamam `exigirToken()` logo no início:
  - sem cabeçalho `Authorization`: 401 "Token não informado";
  - token que não existe ou já expirou: 401 "Token inválido ou expirado".
- `POST /logout` apaga o token do banco; depois disso ele dá 401.
- Login errado responde sempre "E-mail ou senha inválidos", sem dizer se o erro foi no e-mail ou na senha.
- Todas as consultas usam `prepare()` + `execute()` com `?`: nenhum valor do cliente é colado no SQL.
- O `.htaccess` tem a linha que repassa o cabeçalho `Authorization` ao PHP, e bloqueia o acesso pelo navegador aos arquivos `.sql`, `.http` e `.md`.
