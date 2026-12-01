<?php

class Conexao {

    // Guarda a conexão depois de criada, para todas as classes usarem a mesma
    private static ?PDO $conexao = null;

    public static function getConnection(): PDO
    {
        // Se já conectou nesta requisição, devolve a mesma conexão
        if (self::$conexao !== null) {
            return self::$conexao;
        }

        $host = getenv('DB_HOST') ?: 'localhost';
        $dbname = getenv('DB_NAME') ?: 'petcare';
        $user = getenv('DB_USER') ?: 'root';
        $pass = getenv('DB_PASS') ?: '';
        $port = getenv('DB_PORT') ?: '3306';

        $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";

        try {
            self::$conexao = new PDO($dsn, $user, $pass, [
                // erros do banco viram PDOException (dá para tratar com try/catch)
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                // fetch() e fetchAll() devolvem arrays associativos (coluna => valor)
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            // Sem banco não tem API: responde 500 em JSON em vez de mostrar o erro do PHP
            responder(['detail' => 'Não foi possível conectar ao banco de dados'], 500);
        }

        return self::$conexao;
    }

}
