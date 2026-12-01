<?php

// ============================================================
// API PetCare - roteador
// Cada rota é um "if" que confere o método e o caminho.
// A última linha responde 404 quando nenhuma rota combinou.
// ============================================================

// Ids da tabela perfil (ver banco.sql)
const PERFIL_FUNCIONARIO = 1;
const PERFIL_TUTOR = 2;

// Horário de Brasília para calcular a validade dos tokens
date_default_timezone_set('America/Sao_Paulo');

require 'funcoes.php';
require 'Conexao.php';
require 'Tutor.php';
require 'Pet.php';
require 'Autenticacao.php';


// Método HTTP da requisição (GET, POST, PUT, DELETE)
$metodo = $_SERVER['REQUEST_METHOD'];
// Caminho da URL sem a query string (ex.: /petcare/pets?especie=gato -> /petcare/pets)
$caminho = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// No XAMPP a URL começa com o nome da pasta (/petcare): tiramos esse prefixo
$base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
if ($base !== '' && str_starts_with($caminho, $base)) {
    $caminho = substr($caminho, strlen($base)) ?: '/';
}


// ======================== LOGS ==============================

// Ao terminar cada requisição, registra: método, rota, status e tempo gasto
$inicio = microtime(true);
register_shutdown_function(function () use ($metodo, $caminho, $inicio) {
    $status = http_response_code();
    $ms = round((microtime(true) - $inicio) * 1000);
    $nivel = $status >= 500 ? 'ERRO' : 'INFO';
    registrarLog($nivel, "{$metodo} {$caminho} -> {$status} ({$ms} ms)");
});

// Qualquer erro inesperado: grava o detalhe no log e responde 500 em JSON,
// sem mostrar o erro interno para quem chamou a API
set_exception_handler(function (Throwable $e) {
    registrarLog('ERRO', get_class($e) . ': ' . $e->getMessage()
        . ' em ' . basename($e->getFile()) . ':' . $e->getLine());
    responder(['detail' => 'Erro interno no servidor'], 500);
});


// ======================= MONITORAMENTO ======================

// GET /health -> diz se a API e o banco estão funcionando (usado pelo Docker e pelo monitoramento).
// Fica ANTES do "new Tutor()" porque essas classes já conectam no banco ao serem criadas:
// se o banco estiver fora do ar, o /health precisa responder mesmo assim.
if ($metodo === 'GET' && $caminho === '/health') {
    $bancoOk = Conexao::bancoDisponivel();
    responder([
        'status' => $bancoOk ? 'ok' : 'erro',
        'banco' => $bancoOk ? 'ok' : 'indisponível',
        'versao' => getenv('APP_VERSION') ?: 'dev',
        'horario' => date('Y-m-d H:i:s'),
    ], $bancoOk ? 200 : 503);
}

$tutor = new Tutor();
$pet = new Pet();
$autenticacao = new Autenticacao();


// GET / -> boas-vindas e lista de rotas
if ($metodo === 'GET' && $caminho === '/') {
    responder([
        'mensagem' => 'Bem-vindos à API PetCare!',
        'rotas' => ['/health', '/login', '/logout', '/tutores', '/tutores/{id}', '/tutores/{id}/pets', '/pets', '/pets/{id}'],
    ]);
}


// ======================= AUTENTICAÇÃO =======================

// POST /login -> confere e-mail e senha e devolve um token novo
if ($metodo === 'POST' && $caminho === '/login') {
    $dados = lerJson();
    $erros = validarLogin($dados);
    if ($erros) {
        responder(['detail' => $erros], 422);
    }

    $usuario = $autenticacao->buscarFuncionario(trim($dados['email']));

    // Mesma mensagem para e-mail inexistente e senha errada (não revela quais e-mails existem)
    if (!$usuario || !password_verify($dados['senha'], $usuario['senha_hash'])) {
        responder(['detail' => 'E-mail ou senha inválidos'], 401);
    }

    $novoToken = $autenticacao->gerarToken($usuario['id_usuario']);
    responder([
        'token' => $novoToken['token'],
        'tipo' => 'Bearer',
        'expira_em' => $novoToken['expira_em'],
    ]);
}

// POST /logout -> apaga o token usado na requisição
if ($metodo === 'POST' && $caminho === '/logout') {
    $token = exigirToken();
    $autenticacao->excluirToken($token);
    http_response_code(204);
    exit;
}


// ========================= TUTORES ==========================

// GET /tutores -> total e lista de tutores
if ($metodo === 'GET' && $caminho === '/tutores') {
    $tutores = $tutor->listar();
    responder([
        'total' => count($tutores),
        'tutores' => $tutores,
    ]);
}

// GET /tutores/{id} -> um tutor
if ($metodo === 'GET' && preg_match('#^/tutores/(\d+)$#', $caminho, $partes)) {
    $encontrado = $tutor->buscarPorId((int) $partes[1]);
    if (!$encontrado) {
        responder(['detail' => 'Tutor não encontrado'], 404);
    }
    responder($encontrado);
}

// GET /tutores/{id}/pets -> pets de um tutor
if ($metodo === 'GET' && preg_match('#^/tutores/(\d+)/pets$#', $caminho, $partes)) {
    $id = (int) $partes[1];
    $encontrado = $tutor->buscarPorId($id);
    if (!$encontrado) {
        responder(['detail' => 'Tutor não encontrado'], 404);
    }
    $pets = $tutor->listarPets($id);
    responder([
        'tutor' => $encontrado,
        'total' => count($pets),
        'pets' => $pets,
    ]);
}

// POST /tutores -> cadastra um tutor (201 com o id criado)
if ($metodo === 'POST' && $caminho === '/tutores') {
    exigirToken();
    $dados = lerJson();
    $erros = validarTutor($dados);
    if ($erros) {
        responder(['detail' => $erros], 422);
    }

    $novo = montarTutor($dados);
    try {
        $id = $tutor->gravar($novo);
    } catch (PDOException $e) {
        // 1062 = valor repetido numa coluna UNIQUE (aqui, o e-mail)
        if ($e->errorInfo[1] == 1062) {
            responder(['detail' => 'Já existe um cadastro com este e-mail'], 409);
        }
        throw $e;
    }

    responder(['id' => $id] + $novo, 201);
}

// PUT /tutores/{id} -> altera um tutor
if ($metodo === 'PUT' && preg_match('#^/tutores/(\d+)$#', $caminho, $partes)) {
    exigirToken();
    $id = (int) $partes[1];
    if (!$tutor->buscarPorId($id)) {
        responder(['detail' => 'Tutor não encontrado'], 404);
    }

    $dados = lerJson();
    $erros = validarTutor($dados);
    if ($erros) {
        responder(['detail' => $erros], 422);
    }

    try {
        $tutor->atualizar($id, montarTutor($dados));
    } catch (PDOException $e) {
        if ($e->errorInfo[1] == 1062) {
            responder(['detail' => 'Já existe um cadastro com este e-mail'], 409);
        }
        throw $e;
    }

    responder($tutor->buscarPorId($id));
}

// DELETE /tutores/{id} -> exclui um tutor
// Regra escolhida: tutor com pets NÃO pode ser excluído (409)
if ($metodo === 'DELETE' && preg_match('#^/tutores/(\d+)$#', $caminho, $partes)) {
    exigirToken();
    $id = (int) $partes[1];
    if (!$tutor->buscarPorId($id)) {
        responder(['detail' => 'Tutor não encontrado'], 404);
    }
    if ($tutor->contarPets($id) > 0) {
        responder(['detail' => 'Tutor possui pets cadastrados. Exclua ou transfira os pets antes.'], 409);
    }

    $tutor->excluir($id);
    http_response_code(204);
    exit;
}


// =========================== PETS ===========================

// GET /pets -> lista de pets, com filtro opcional ?especie=gato
if ($metodo === 'GET' && $caminho === '/pets') {
    // Sem o parâmetro (ou vazio), lista todos
    $especie = $_GET['especie'] ?? '';
    if (!is_string($especie) || trim($especie) === '') {
        $especie = null;
    }
    $pets = $pet->listar($especie);
    responder([
        'total' => count($pets),
        'pets' => $pets,
    ]);
}

// GET /pets/{id} -> um pet, com o nome do tutor (JOIN)
if ($metodo === 'GET' && preg_match('#^/pets/(\d+)$#', $caminho, $partes)) {
    $encontrado = $pet->buscarPorId((int) $partes[1]);
    if (!$encontrado) {
        responder(['detail' => 'Pet não encontrado'], 404);
    }
    responder($encontrado);
}

// POST /pets -> cadastra um pet (201 com o id criado)
if ($metodo === 'POST' && $caminho === '/pets') {
    exigirToken();
    $dados = lerJson();
    $erros = validarPet($dados, $tutor);
    if ($erros) {
        responder(['detail' => $erros], 422);
    }

    try {
        $id = $pet->gravar(montarPet($dados));
    } catch (PDOException $e) {
        // 1452 = chave estrangeira aponta para um registro que não existe
        if ($e->errorInfo[1] == 1452) {
            responder(['detail' => ['tutor_id não corresponde a nenhum tutor cadastrado']], 422);
        }
        throw $e;
    }

    responder($pet->buscarPorId($id), 201);
}

// PUT /pets/{id} -> altera um pet
if ($metodo === 'PUT' && preg_match('#^/pets/(\d+)$#', $caminho, $partes)) {
    exigirToken();
    $id = (int) $partes[1];
    if (!$pet->buscarPorId($id)) {
        responder(['detail' => 'Pet não encontrado'], 404);
    }

    $dados = lerJson();
    $erros = validarPet($dados, $tutor);
    if ($erros) {
        responder(['detail' => $erros], 422);
    }

    try {
        $pet->atualizar($id, montarPet($dados));
    } catch (PDOException $e) {
        if ($e->errorInfo[1] == 1452) {
            responder(['detail' => ['tutor_id não corresponde a nenhum tutor cadastrado']], 422);
        }
        throw $e;
    }

    responder($pet->buscarPorId($id));
}

// DELETE /pets/{id} -> exclui um pet
if ($metodo === 'DELETE' && preg_match('#^/pets/(\d+)$#', $caminho, $partes)) {
    exigirToken();
    $id = (int) $partes[1];
    if (!$pet->buscarPorId($id)) {
        responder(['detail' => 'Pet não encontrado'], 404);
    }

    $pet->excluir($id);
    http_response_code(204);
    exit;
}


// Nenhuma rota respondeu: 404 (sempre a última linha)
responder(['detail' => 'Rota não encontrada'], 404);
