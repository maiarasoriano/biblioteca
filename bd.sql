-- Criar banco de dados com nome modificado
CREATE DATABASE sistema_musical_v2;

-- Usar o banco de dados
USE sistema_musical_v2;

-- Criar tabela de usuários
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(50) NOT NULL,
    senha VARCHAR(255) NOT NULL
);

-- Criar tabela de autores (removido biografia, email e website)
CREATE TABLE autores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    genero VARCHAR(50),
    pais VARCHAR(50),
    imagem VARCHAR(255)
);

-- Criar tabela de livros
CREATE TABLE musicas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    autores_id INT,
    titulo VARCHAR(100) NOT NULL,
    genero VARCHAR(50),
    imagem_capa VARCHAR(255),
    FOREIGN KEY (autores.id_id) REFERENCES autores(id)
);

-- Inserir usuário padrão "admin" e senha "123"
INSERT INTO usuarios (usuario, senha) VALUES ('admin', '$2y$12$zw1c2aDgt4HHnAzXc3g3dOV6Mn96Dm2UaSIketIhYe1xmtuaJG6qa');