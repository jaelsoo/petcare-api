-- =========================================================
-- Banco de dados da API PetCare
-- Apaga e recria tudo do zero (pode rodar quantas vezes quiser)
-- =========================================================

-- Garante que os acentos sejam lidos como UTF-8
SET NAMES utf8mb4;

DROP DATABASE IF EXISTS petcare;

CREATE DATABASE petcare
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE petcare;

-- Perfis de usuário: diferencia quem é funcionário da clínica e quem é tutor (dono do pet)
CREATE TABLE perfil (
    id_perfil INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(60) NOT NULL
);

-- Usuários do sistema: funcionários (fazem login) e tutores (donos dos pets)
CREATE TABLE usuario (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    id_perfil INT NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    telefone VARCHAR(20) NOT NULL,
    senha_hash VARCHAR(255) NOT NULL,
    FOREIGN KEY (id_perfil) REFERENCES perfil(id_perfil) ON DELETE RESTRICT
);

-- Pets: cada pet pertence a um tutor (id_usuario)
-- ON DELETE RESTRICT: não deixa excluir um tutor que ainda tem pets
CREATE TABLE pets (
    id_pets INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(60) NOT NULL,
    especie VARCHAR(20) NOT NULL,
    raca VARCHAR(50),
    data_nascimento DATE NOT NULL,
    peso_kg DECIMAL(5,2) NOT NULL,
    id_usuario INT NOT NULL,
    FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario) ON DELETE RESTRICT
);

-- Tokens de acesso gerados no login (validade de 2 horas)
-- ON DELETE CASCADE: se o usuário for apagado, os tokens dele vão junto
CREATE TABLE tokens (
    id_tokens INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    token VARCHAR(64) NOT NULL UNIQUE,
    expira_em DATETIME NOT NULL,
    FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario) ON DELETE CASCADE
);

-- ---------------------------------------------------------
-- Dados de exemplo
-- ---------------------------------------------------------

-- O index.php usa os ids 1 (Funcionário) e 2 (Tutor)
INSERT INTO perfil (id_perfil, nome) VALUES
    (1, 'Funcionário'),
    (2, 'Tutor');

-- Usuário de teste para o login (perfil Funcionário)
-- E-mail: admin@petcare.com  |  Senha: petcare123
-- O hash abaixo foi gerado com password_hash('petcare123', PASSWORD_DEFAULT)
INSERT INTO usuario (id_usuario, nome, id_perfil, email, telefone, senha_hash) VALUES
    (1, 'Recepção PetCare', 1, 'admin@petcare.com', '(11) 3333-4444',
     '$2y$10$uc90AtfD9Y7Htl7GMEMgzersS/3eFFJm3T2Ul4FrtGvYi/luX3.lO');

-- Tutores (perfil Tutor). Tutor não faz login: a senha_hash deles é o hash
-- de um texto aleatório que ninguém conhece, só para cumprir o NOT NULL.
INSERT INTO usuario (id_usuario, nome, id_perfil, email, telefone, senha_hash) VALUES
    (2, 'Ana Souza',       2, 'ana.souza@email.com',       '(11) 98888-1111', '$2y$10$.05YfoSCOeH0umPrQ6smpuPCxu0eEPeBbFmu6u9iRjTPs6EAKMsdi'),
    (3, 'Bruno Lima',      2, 'bruno.lima@email.com',      '(11) 97777-2222', '$2y$10$lxJZ5K/l9FuEb2QCMsZH0ORaMviZD3VJzWKmc.F1mPpfkNSjA8NRm'),
    (4, 'Carla Mendes',    2, 'carla.mendes@email.com',    '(11) 96666-3333', '$2y$10$1GbLcfuEpgJ01Qsv4xz/cOeE3TdL5plEiMEjSARPpHPpIt/x0hFzi'),
    (5, 'Diego Ferreira',  2, 'diego.ferreira@email.com',  '(11) 95555-4444', '$2y$10$bt0M5muL3D7GnSi2FutA2.alD5aZ8OxzXOV7ZY06hxO2Vy.eB6w4W'),
    (6, 'Elisa Rocha',     2, 'elisa.rocha@email.com',     '(11) 94444-5555', '$2y$10$TFpMVUwjgfLFOHO8V7kByOcgm/ryirVHSOKvIn7DHRsz6Ah6yxbbq'),
    (7, 'Fábio Martins',   2, 'fabio.martins@email.com',   '(11) 93333-6666', '$2y$10$bdjE3nK/mYvrpJSrW6kYIuKOm7iGkJz6bkZScs644Pn2VNX6PxJUa');

-- Pets (Ana tem 3 pets, Bruno e Carla têm 2; Fábio não tem nenhum)
INSERT INTO pets (nome, especie, raca, data_nascimento, peso_kg, id_usuario) VALUES
    ('Rex',      'cachorro', 'Labrador',        '2019-03-15', 32.50, 2),
    ('Mia',      'gato',     'Siamês',          '2021-07-02',  4.20, 2),
    ('Piu',      'ave',      'Calopsita',       '2023-01-20',  0.09, 2),
    ('Thor',     'cachorro', 'Pastor Alemão',   '2018-11-08', 38.00, 3),
    ('Luna',     'gato',     NULL,              '2022-05-30',  3.80, 3),
    ('Bolinha',  'roedor',   'Hamster Sírio',   '2024-02-14',  0.15, 4),
    ('Mel',      'cachorro', 'Shih Tzu',        '2020-09-10',  6.40, 4),
    ('Frajola',  'gato',     'Persa',           '2017-04-25',  5.10, 5),
    ('Nemo',     'outro',    'Tartaruga Tigre', '2015-06-18',  1.30, 5),
    ('Pipoca',   'roedor',   'Porquinho-da-índia', '2023-08-05', 0.95, 6),
    ('Zeca',     'ave',      'Papagaio',        '2010-12-01',  0.40, 6);
