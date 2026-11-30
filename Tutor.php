<?php

// Os tutores ficam na tabela usuario, com id_perfil = PERFIL_TUTOR.
// Por isso todas as consultas filtram pelo perfil, para nunca mexer nos funcionários.
// "id_usuario AS id" renomeia a coluna na resposta, para o JSON ficar com "id".

class Tutor {

    private PDO $conexao;

    public function __construct() {
        $this->conexao = Conexao::getConnection();
    }

    public function listar(): array {
        $sql = "SELECT id_usuario AS id, nome, telefone, email
                FROM usuario
                WHERE id_perfil = ?
                ORDER BY id_usuario";
        $stmt = $this->conexao->prepare($sql);
        $stmt->execute([PERFIL_TUTOR]);
        return $stmt->fetchAll();
    }

    // Devolve o tutor ou false quando não encontra
    public function buscarPorId(int $id) {
        $sql = "SELECT id_usuario AS id, nome, telefone, email
                FROM usuario
                WHERE id_usuario = ? AND id_perfil = ?";
        $stmt = $this->conexao->prepare($sql);
        $stmt->execute([$id, PERFIL_TUTOR]);
        return $stmt->fetch();
    }

    public function listarPets(int $id): array {
        $sql = "SELECT id_pets AS id, nome, especie, raca, data_nascimento, peso_kg
                FROM pets
                WHERE id_usuario = ?
                ORDER BY id_pets";
        $stmt = $this->conexao->prepare($sql);
        $stmt->execute([$id]);
        $pets = $stmt->fetchAll();

        // peso_kg é DECIMAL e o PDO devolve como texto ("32.50"): converte para número
        foreach ($pets as $i => $p) {
            $pets[$i]['peso_kg'] = (float) $p['peso_kg'];
        }
        return $pets;
    }

    // Conta os pets do tutor (usado para impedir a exclusão)
    public function contarPets(int $id): int {
        $sql = "SELECT COUNT(*) AS total FROM pets WHERE id_usuario = ?";
        $stmt = $this->conexao->prepare($sql);
        $stmt->execute([$id]);
        return (int) $stmt->fetch()['total'];
    }

    public function gravar(array $dados): int {
        // Tutor não faz login, mas a coluna senha_hash é NOT NULL.
        // Gravamos o hash de um texto aleatório que ninguém conhece.
        $senhaHash = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);

        $sql = "INSERT INTO usuario (nome, id_perfil, email, telefone, senha_hash)
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->conexao->prepare($sql);
        $stmt->execute([
            $dados['nome'],
            PERFIL_TUTOR,
            $dados['email'],
            $dados['telefone'],
            $senhaHash,
        ]);
        return (int) $this->conexao->lastInsertId();
    }

    public function atualizar(int $id, array $dados): void {
        $sql = "UPDATE usuario SET nome = ?, email = ?, telefone = ?
                WHERE id_usuario = ? AND id_perfil = ?";
        $stmt = $this->conexao->prepare($sql);
        $stmt->execute([$dados['nome'], $dados['email'], $dados['telefone'], $id, PERFIL_TUTOR]);
    }

    public function excluir(int $id): void {
        $sql = "DELETE FROM usuario WHERE id_usuario = ? AND id_perfil = ?";
        $stmt = $this->conexao->prepare($sql);
        $stmt->execute([$id, PERFIL_TUTOR]);
    }

}
