-- Criar banco de dados com nome modificado
CREATE DATABASE biblioteca_virtual;

-- Usar o banco de dados
USE biblioteca_virtual;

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
    genero_literario VARCHAR(50),
    pais VARCHAR(50),
    imagem VARCHAR(255)
);

-- Criar tabela de livros (modificada para incluir link de fora e remover campos)
CREATE TABLE livros (
    id INT AUTO_INCREMENT PRIMARY KEY,
    autores_id INT,
    titulo VARCHAR(100) NOT NULL,
    colecao VARCHAR(100),
    genero VARCHAR(50),
    link VARCHAR(255), -- Novo campo para link externo
    imagem_capa VARCHAR(255),
    FOREIGN KEY (autores_id) REFERENCES autores(id)
);