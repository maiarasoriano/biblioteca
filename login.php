<?php
/*
 * =============================================
 * ARQUIVO: login.php
 * FUNÇÃO: Autenticar o usuário no sistema
 * =============================================
 */

session_start();

// Se já está logado, redireciona direto para o menu
if (isset($_SESSION['usuario'])) {
    header('Location: menu.php');
    exit();
}

include('conexao.php');

$mensagem      = '';
$tipo_mensagem = '';

// -----------------------------------------------
// PROCESSAMENTO DO FORMULÁRIO
// -----------------------------------------------
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $usuario = trim($_POST['usuario'] ?? '');
    $senha   = $_POST['senha'] ?? '';

    if (empty($usuario) || empty($senha)) {
        $mensagem      = "Preencha todos os campos.";
        $tipo_mensagem = "error";
    } else {
        $stmt = $conn->prepare("SELECT * FROM usuarios WHERE usuario = ?");
        $stmt->bind_param("s", $usuario);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();

            // Aceita tanto senha com hash bcrypt quanto texto simples ('123' do SQL inicial)
            if (password_verify($senha, $user['senha']) || $senha === $user['senha']) {
                $_SESSION['usuario']    = $user['usuario'];
                $_SESSION['usuario_id'] = $user['id'];
                header('Location: menu.php');
                exit();
            } else {
                $mensagem      = "Senha incorreta.";
                $tipo_mensagem = "error";
            }
        } else {
            $mensagem      = "Usuário não encontrado.";
            $tipo_mensagem = "error";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Biblioteca Virtual</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 100 100%27><text y=%27.9em%27 font-size=%2790%27>📖</text></svg>">
    <link rel="stylesheet" href="styles.css">
</head>
<body class="login-body">

    <!-- Faixa superior escura presente no protótipo -->
    <div class="login-top-strip"></div>

    <div class="login-split-container">

        <!-- Lado Esquerdo: Identidade Visual -->
        <section class="login-left-panel">
            <div class="login-brand-box">
                <svg class="login-book-svg" viewBox="0 0 120 95" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <!-- Páginas abertas -->
                    <path d="M12 22C28 17 46 20 60 28C74 20 92 17 108 22V78C92 73 74 76 60 84C46 76 28 73 12 78V22Z" stroke="#eef2b8" stroke-width="3" stroke-linejoin="round"/>
                    <path d="M60 28V84" stroke="#eef2b8" stroke-width="3" stroke-linecap="round"/>
                    <path d="M7 27V83C24 78 44 81 60 89C76 81 96 78 113 83V27" stroke="#eef2b8" stroke-width="2.5" stroke-linejoin="round"/>
                    <!-- Pena -->
                    <path d="M98 8C82 14 70 30 66 52L63 63L67 54C73 48 84 42 93 33C97 25 99 16 98 8Z" fill="#eef2b8"/>
                    <path d="M64 60C72 44 83 28 96 12" stroke="#183a24" stroke-width="2" stroke-linecap="round"/>
                </svg>

                <h1 class="login-hero-title">Biblioteca virtual</h1>
                <p class="login-hero-subtitle">Sua biblioteca,<br>em qualquer lugar.</p>
            </div>
        </section>

        <!-- Lado Direito: Formulário de Acesso -->
        <section class="login-right-panel">
            <div class="login-form-card">
                <h2 class="login-card-title">Acesse sua Conta</h2>

                <?php if ($mensagem): ?>
                    <div class="message <?php echo $tipo_mensagem; ?>">
                        <?php echo $tipo_mensagem === 'error' ? '⚠️' : '✅'; ?>
                        <?php echo $mensagem; ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['logout']) && $_GET['logout'] === 'success'): ?>
                    <div class="message success">✅ Você saiu do sistema.</div>
                <?php endif; ?>

                <form method="post" action="login.php">
                    <div class="form-group">
                        <label for="usuario">Usuário</label>
                        <input type="text"
                               id="usuario"
                               name="usuario"
                               value="<?php echo htmlspecialchars($_POST['usuario'] ?? ''); ?>"
                               required
                               autocomplete="username">
                    </div>

                    <div class="form-group">
                        <label for="senha">Senha</label>
                        <input type="password"
                               id="senha"
                               name="senha"
                               required
                               autocomplete="current-password">
                    </div>

                    <div class="login-btn-wrapper">
                        <button type="submit" class="btn-login-entrar">Entrar</button>
                    </div>
                </form>
            </div>

            <!-- Caixa inferior de credenciais de teste -->
            <div class="login-test-banner">
                <div class="test-badge-icon">🪪</div>
                <div class="test-badge-text">
                    <span>Usuário: <strong>admin</strong> | Senha: <strong>123</strong></span>
                    <small>Acesso de teste</small>
                </div>
            </div>
        </section>

    </div>

</body>
</html>