<?php

class Conexao {

    // Guarda a conexão depois de criada, para todas as classes usarem a mesma
    private static ?PDO $conexao = null;

    // Cria uma conexão nova com o banco. Se o banco não responder, lança PDOException.
    // A configuração vem de variáveis de ambiente (Docker, .env);
    // sem elas, usa o padrão do XAMPP (localhost, root, sem senha).
    private static function conectar(): PDO
    {
        $host = getenv('DB_HOST') ?: 'localhost';
        $dbname = getenv('DB_NAME') ?: 'petcare';
        $user = getenv('DB_USER') ?: 'root';
        $pass = getenv('DB_PASS') ?: '';
        $port = getenv('DB_PORT') ?: '3306';

        $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";

        return new PDO($dsn, $user, $pass, [
            // erros do banco viram PDOException (dá para tratar com try/catch)
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            // fetch() e fetchAll() devolvem arrays associativos (coluna => valor)
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // não fica esperando muito tempo se o banco estiver fora do ar
            PDO::ATTR_TIMEOUT => 3,
        ]);
    }

    // Usada pelas rotas: devolve a conexão ou responde 500 se o banco estiver fora do ar
    public static function getConnection(): PDO
    {
        // Se já conectou nesta requisição, devolve a mesma conexão
        if (self::$conexao !== null) {
            return self::$conexao;
        }

        try {
            self::$conexao = self::conectar();
        } catch (PDOException $e) {
            // O detalhe técnico vai para o log; o cliente recebe só uma mensagem simples
            registrarLog('ERRO', 'Falha ao conectar no banco: ' . $e->getMessage());
            responder(['detail' => 'Não foi possível conectar ao banco de dados'], 500);
        }

        return self::$conexao;
    }

    // Usada pelo /health: testa o banco com um "SELECT 1" sem encerrar a requisição se falhar
    public static function bancoDisponivel(): bool
    {
        try {
            self::conectar()->query('SELECT 1');
            return true;
        } catch (PDOException $e) {
            registrarLog('ERRO', 'Health check: banco indisponível: ' . $e->getMessage());
            return false;
        }
    }

}