<?php

// Tudo o que mexe com login, tokens e logout

class Autenticacao {

    private PDO $conexao;

    public function __construct() {
        $this->conexao = Conexao::getConnection();
    }

    // Procura um FUNCIONÁRIO pelo e-mail (tutor não faz login). false se não achar.
    public function buscarFuncionario(string $email) {
        $sql = "SELECT id_usuario, nome, senha_hash
                FROM usuario
                WHERE email = ? AND id_perfil = ?";
        $stmt = $this->conexao->prepare($sql);
        $stmt->execute([$email, PERFIL_FUNCIONARIO]);
        return $stmt->fetch();
    }

    // Cria um token aleatório de 64 caracteres, válido por 2 horas, e grava no banco
    public function gerarToken(int $idUsuario): array {
        $token = bin2hex(random_bytes(32));                  // 32 bytes = 64 caracteres hexadecimais
        $expiraEm = date('Y-m-d H:i:s', time() + 2 * 60 * 60); // agora + 2 horas

        $sql = "INSERT INTO tokens (id_usuario, token, expira_em) VALUES (?, ?, ?)";
        $stmt = $this->conexao->prepare($sql);
        $stmt->execute([$idUsuario, $token, $expiraEm]);

        return ['token' => $token, 'expira_em' => $expiraEm];
    }

    // Devolve o registro do token se ele existir e ainda não tiver expirado; senão, false
    public function buscarTokenValido(string $token) {
        $sql = "SELECT id_usuario, expira_em
                FROM tokens
                WHERE token = ? AND expira_em > ?";
        $stmt = $this->conexao->prepare($sql);
        $stmt->execute([$token, date('Y-m-d H:i:s')]);
        return $stmt->fetch();
    }

    // Logout: apaga o token do banco, então ele não serve mais
    public function excluirToken(string $token): void {
        $sql = "DELETE FROM tokens WHERE token = ?";
        $stmt = $this->conexao->prepare($sql);
        $stmt->execute([$token]);
    }

}
