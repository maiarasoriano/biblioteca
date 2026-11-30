<?php
// --- Configurações do banco de dados ---
// Altere essas variáveis conforme o seu ambiente
$servername = "localhost";       // Endereço do servidor MySQL (geralmente localhost)
$username   = "root";           // Usuário do MySQL
$password   = "Senai@118";      // Senha do MySQL
$dbname     = "biblioteca_virtual"; // Nome do banco de dados

/*
 * =============================================
 * ARQUIVO: teste_conexao.php
 * FUNÇÃO: Testar a conexão com o banco de dados
 * =============================================
 */
include('conexao.php');
echo "Conectado com sucesso ao banco: " . $dbname;