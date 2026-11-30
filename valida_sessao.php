<?php
/*
 * =============================================
 * ARQUIVO: valida_sessao.php
 * FUNÇÃO: Proteger páginas de usuários não logados
 * =============================================
 */

// Inicia ou retoma a sessão do usuário
session_start();

// Verifica se o usuário está autenticado na sessão
if (!isset($_SESSION['usuario'])) {
    header('Location: login.php');
    exit();
}