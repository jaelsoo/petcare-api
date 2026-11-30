<?php

// No banco, o dono do pet fica em pets.id_usuario.
// Na API ele aparece como "tutor_id" (o nome pedido no trabalho).

class Pet {

    private PDO $conexao;

    public function __construct() {
        $this->conexao = Conexao::getConnection();
    }

    // Lista todos os pets; se $especie vier preenchida, filtra por ela
    public function listar(?string $especie): array {
        $sql = "SELECT p.id_pets AS id, p.nome, p.especie, p.raca, p.data_nascimento,
                       p.peso_kg, p.id_usuario AS tutor_id, u.nome AS tutor_nome
                FROM pets p
                INNER JOIN usuario u ON u.id_usuario = p.id_usuario";
        $valores = [];

        if ($especie !== null) {
            $sql .= " WHERE p.especie = ?";
            $valores[] = $especie;
        }
        $sql .= " ORDER BY p.id_pets";

        $stmt = $this->conexao->prepare($sql);
        $stmt->execute($valores);
        $pets = $stmt->fetchAll();

        foreach ($pets as $i => $p) {
            $pets[$i]['peso_kg'] = (float) $p['peso_kg'];
        }
        return $pets;
    }

    // Um pet com o nome do tutor (JOIN com a tabela usuario). false se não existir.
    public function buscarPorId(int $id) {
        $sql = "SELECT p.id_pets AS id, p.nome, p.especie, p.raca, p.data_nascimento,
                       p.peso_kg, p.id_usuario AS tutor_id, u.nome AS tutor_nome
                FROM pets p
                INNER JOIN usuario u ON u.id_usuario = p.id_usuario
                WHERE p.id_pets = ?";
        $stmt = $this->conexao->prepare($sql);
        $stmt->execute([$id]);
        $pet = $stmt->fetch();

        if ($pet) {
            $pet['peso_kg'] = (float) $pet['peso_kg'];
        }
        return $pet;
    }

    public function gravar(array $dados): int {
        $sql = "INSERT INTO pets (nome, especie, raca, data_nascimento, peso_kg, id_usuario)
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $this->conexao->prepare($sql);
        $stmt->execute([
            $dados['nome'],
            $dados['especie'],
            $dados['raca'],
            $dados['data_nascimento'],
            $dados['peso_kg'],
            $dados['tutor_id'],
        ]);
        return (int) $this->conexao->lastInsertId();
    }

    public function atualizar(int $id, array $dados): void {
        $sql = "UPDATE pets
                SET nome = ?, especie = ?, raca = ?, data_nascimento = ?, peso_kg = ?, id_usuario = ?
                WHERE id_pets = ?";
        $stmt = $this->conexao->prepare($sql);
        $stmt->execute([
            $dados['nome'],
            $dados['especie'],
            $dados['raca'],
            $dados['data_nascimento'],
            $dados['peso_kg'],
            $dados['tutor_id'],
            $id,
        ]);
    }

    public function excluir(int $id): void {
        $sql = "DELETE FROM pets WHERE id_pets = ?";
        $stmt = $this->conexao->prepare($sql);
        $stmt->execute([$id]);
    }

}
