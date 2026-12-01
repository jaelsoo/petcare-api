<?php

// Funções usadas pelas rotas do index.php

// Opções do json_encode: formatado, com acentos e barras legíveis,
// e mantendo decimais como 6.0 em vez de 6
const OPCOES_JSON = JSON_PRETTY_PRINT
    | JSON_UNESCAPED_UNICODE
    | JSON_UNESCAPED_SLASHES
    | JSON_PRESERVE_ZERO_FRACTION;

// Espécies aceitas para os pets
const ESPECIES = ['cachorro', 'gato', 'ave', 'roedor', 'reptil', 'outro'];


// Envia a resposta em JSON com o status HTTP informado e encerra o script
function responder($dados, $status = 200)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($dados, OPCOES_JSON);
    exit;
}

// Lê o corpo da requisição e converte de JSON para array.
// Se não for um JSON válido, responde 400.
function lerJson(): array
{
    $dados = json_decode(file_get_contents('php://input'), true);
    if (!is_array($dados)) {
        responder(['detail' => 'O corpo da requisição deve ser um JSON válido'], 400);
    }
    return $dados;
}

// Confere o token do cabeçalho Authorization. Chamada no início de toda rota protegida.
// Se estiver tudo certo, devolve o token; se não, responde 401 e o script para ali.
function exigirToken(): string
{
    // O .htaccess repassa o cabeçalho para $_SERVER['HTTP_AUTHORIZATION'].
    // Em alguns Apaches ele chega com o prefixo REDIRECT_, por isso a segunda opção.
    $cabecalho = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';

    if (trim($cabecalho) === '') {
        responder(['detail' => 'Token não informado'], 401);
    }

    // O formato esperado é "Bearer <token>"; o token vai para $partes[1]
    if (!preg_match('/^Bearer\s+(\S+)$/i', trim($cabecalho), $partes)) {
        responder(['detail' => 'Token inválido ou expirado'], 401);
    }
    $token = $partes[1];

    $autenticacao = new Autenticacao();
    if (!$autenticacao->buscarTokenValido($token)) {
        responder(['detail' => 'Token inválido ou expirado'], 401);
    }

    return $token;
}


// ---------- Validações (devolvem a lista de erros; lista vazia = tudo certo) ----------

function validarLogin(array $dados): array
{
    $erros = [];
    if (!is_string($dados['email'] ?? null) || trim($dados['email']) === '') {
        $erros[] = 'email é obrigatório';
    }
    if (!is_string($dados['senha'] ?? null) || $dados['senha'] === '') {
        $erros[] = 'senha é obrigatória';
    }
    return $erros;
}

function validarTutor(array $dados): array
{
    $erros = [];

    $nome = $dados['nome'] ?? null;
    if (!is_string($nome)) {
        $erros[] = 'nome é obrigatório e deve ser texto';
    } elseif (!preg_match('/^.{2,100}$/u', trim($nome))) {
        $erros[] = 'nome deve ter entre 2 e 100 caracteres';
    }

    $telefone = $dados['telefone'] ?? null;
    if (!is_string($telefone) || trim($telefone) === '') {
        $erros[] = 'telefone é obrigatório';
    } elseif (mb_strlen(trim($telefone)) > 20) {
        $erros[] = 'telefone deve ter no máximo 20 caracteres';
    }

    $email = $dados['email'] ?? null;
    if (!is_string($email) || !filter_var(trim($email), FILTER_VALIDATE_EMAIL)) {
        $erros[] = 'email é obrigatório e deve ser um e-mail válido';
    } elseif (mb_strlen(trim($email)) > 100) {
        $erros[] = 'email deve ter no máximo 100 caracteres';
    }

    return $erros;
}

// Recebe também o objeto Tutor para conferir se o tutor_id existe
function validarPet(array $dados, Tutor $tutor): array
{
    $erros = [];

    $nome = $dados['nome'] ?? null;
    if (!is_string($nome)) {
        $erros[] = 'nome é obrigatório e deve ser texto';
    } elseif (!preg_match('/^.{2,60}$/u', trim($nome))) {
        $erros[] = 'nome deve ter entre 2 e 60 caracteres';
    }

    $especie = $dados['especie'] ?? null;
    if (!in_array($especie, ESPECIES, true)) {
        $erros[] = 'especie deve ser uma destas: ' . implode(', ', ESPECIES);
    }

    // raca é opcional: pode faltar, vir null ou vir como texto
    $raca = $dados['raca'] ?? null;
    if ($raca !== null && !is_string($raca)) {
        $erros[] = 'raca deve ser texto ou null';
    } elseif (is_string($raca) && mb_strlen(trim($raca)) > 50) {
        $erros[] = 'raca deve ter no máximo 50 caracteres';
    }

    $peso = $dados['peso_kg'] ?? null;
    if (!is_int($peso) && !is_float($peso)) {
        $erros[] = 'peso_kg é obrigatório e deve ser um número';
    } elseif ($peso <= 0 || $peso > 200) {
        $erros[] = 'peso_kg deve ser maior que 0 e no máximo 200';
    }

    $data = $dados['data_nascimento'] ?? null;
    if (!is_string($data) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $data, $p)) {
        $erros[] = 'data_nascimento é obrigatória no formato AAAA-MM-DD';
    } elseif (!checkdate((int) $p[2], (int) $p[3], (int) $p[1])) {
        $erros[] = 'data_nascimento não é uma data válida';
    } elseif ($data > date('Y-m-d')) {
        // datas no formato AAAA-MM-DD podem ser comparadas como texto
        $erros[] = 'data_nascimento não pode ser uma data futura';
    }

    $tutorId = $dados['tutor_id'] ?? null;
    if (!is_int($tutorId)) {
        $erros[] = 'tutor_id é obrigatório e deve ser um número inteiro';
    } elseif (!$tutor->buscarPorId($tutorId)) {
        $erros[] = 'tutor_id não corresponde a nenhum tutor cadastrado';
    }

    return $erros;
}


// ---------- Montam os dados limpos (sem espaços sobrando) para gravar ----------

function montarTutor(array $dados): array
{
    return [
        'nome' => trim($dados['nome']),
        'telefone' => trim($dados['telefone']),
        'email' => trim($dados['email']),
    ];
}

function montarPet(array $dados): array
{
    $raca = $dados['raca'] ?? null;
    if (is_string($raca)) {
        $raca = trim($raca);
    }
    if ($raca === '') {
        $raca = null; // texto vazio vira "sem raça"
    }

    return [
        'nome' => trim($dados['nome']),
        'especie' => $dados['especie'],
        'raca' => $raca,
        'data_nascimento' => $dados['data_nascimento'],
        'peso_kg' => (float) $dados['peso_kg'],
        'tutor_id' => $dados['tutor_id'],
    ];
}



// ---------- Logs ----------

// Escreve uma linha de log na saída de erro (stderr).
// No Docker, essas linhas aparecem em "docker compose logs api".
// Exemplo: [2026-12-01 10:15:02] INFO GET /tutores -> 200 (8 ms)
function registrarLog(string $nivel, string $mensagem): void
{
    $linha = sprintf("[%s] %s %s\n", date('Y-m-d H:i:s'), $nivel, $mensagem);
    file_put_contents('php://stderr', $linha);
}