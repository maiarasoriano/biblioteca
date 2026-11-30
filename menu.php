<?php
/*
 * =============================================
 * ARQUIVO: menu.php
 * FUNÇÃO: Menu principal da Biblioteca Virtual
 * =============================================
 */
include('valida_sessao.php');
include('conexao.php');

// Consulta dinâmica dos totais para os cards superiores
$total_autores = 0;
$total_livros  = 0;

$res_autores = $conn->query("SELECT COUNT(*) AS total FROM autores");
if ($res_autores) {
    $total_autores = $res_autores->fetch_assoc()['total'];
}

$res_livros = $conn->query("SELECT COUNT(*) AS total FROM livros");
if ($res_livros) {
    $total_livros = $res_livros->fetch_assoc()['total'];
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu Principal — Biblioteca Virtual</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 100 100%27><text y=%27.9em%27 font-size=%2790%27>📖</text></svg>">
    <link rel="stylesheet" href="styles.css">
</head>
<body>

    <!-- Barra Superior do Protótipo -->
    <header class="navbar">
        <a href="menu.php" class="navbar-brand">
            <span class="brand-icon">📖</span>
            <span class="brand-title">Biblioteca Virtual</span>
        </a>
        <div class="navbar-right">
            <a href="logout.php" class="btn-sair-pill">← sair</a>
            <a href="logout.php" class="profile-icon" title="Sair (<?php echo htmlspecialchars($_SESSION['usuario'] ?? 'Usuário'); ?>)">👤</a>
        </div>
    </header>

    <main class="menu-wrapper">

        <!-- Linha 1: Cards de Estatísticas (Amarelo Claro) -->
        <section class="stats-grid">
            <div class="stat-card">
                <span class="stat-number"><?php echo $total_autores; ?></span>
                <span class="stat-label">Autores Cadastrados</span>
            </div>

            <div class="stat-card">
                <span class="stat-number"><?php echo $total_livros; ?></span>
                <span class="stat-label">Livros no acervo</span>
            </div>
        </section>

        <!-- Linha 2: Cards de Navegação (Verde Sálvia) -->
        <section class="menu-cards-grid">

            <a href="cadastro_autores.php" class="nav-card">
                <div class="nav-card-icon">
                    <svg viewBox="0 0 80 80" fill="none" stroke="#184a2c" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="34" cy="24" r="11"/>
                        <path d="M14 62C14 48 23 41 34 41C40 41 45 43 49 47"/>
                        <path d="M47 62L64 45L70 51L53 68L45 70L47 62Z"/>
                    </svg>
                </div>
                <div class="nav-card-title">Gerenciar<br>Autores</div>
            </a>

            <a href="cadastro_livros.php" class="nav-card">
                <div class="nav-card-icon">
                    <svg viewBox="0 0 80 80" fill="none" stroke="#184a2c" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 18H60V64H22C18.5 64 16 61.5 16 58V24C16 20.5 18.5 18 22 18Z"/>
                        <path d="M16 58C16 54.5 18.5 52 22 52H60"/>
                    </svg>
                </div>
                <div class="nav-card-title">Cadastrar<br>Livros</div>
            </a>

            <a href="explorar_biblioteca.php" class="nav-card">
                <div class="nav-card-icon">
                    <svg viewBox="0 0 80 80" fill="none" stroke="#184a2c" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 22C24 19 33 21 40 26C47 21 56 19 66 22V60C56 57 47 59 40 64C33 59 24 57 14 60V22Z"/>
                        <line x1="40" y1="26" x2="40" y2="64"/>
                    </svg>
                </div>
                <div class="nav-card-title">Explorar<br>biblioteca</div>
            </a>

        </section>

    </main>

</body>
</html>