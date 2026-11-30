<?php
/*
 * =============================================
 * ARQUIVO: cadastro_autores.php
 * FUNÇÃO: CRUD completo de Autores + Upload de Foto
 * =============================================
 */
include('valida_sessao.php');
include('conexao.php');

$mensagem = null;
$class    = null;

// -----------------------------------------------
// FUNÇÃO: Redimensionar e salvar imagem
// -----------------------------------------------
function redimensionarESalvarImagem(array $arquivo,$largura = 300, $altura = 300) {$dir     = "img/";
    $nome    = uniqid() . '_' . basename($arquivo["name"]);
    $caminho = $dir .$nome;
    $tipo    = strtolower(pathinfo($caminho, PATHINFO_EXTENSION));

    if (!getimagesize($arquivo["tmp_name"]))   return "Arquivo não é uma imagem válida.";
    if ($arquivo["size"] > 5000000)            return "Imagem muito grande. Máximo: 5 MB.";
    if (!in_array($tipo, ["jpg", "jpeg", "png"])) return "Apenas JPG e PNG são aceitos.";

    $original = imagecreatefromstring(file_get_contents($arquivo["tmp_name"]));
    $w0       = imagesx($original);
    $h0       = imagesy($original);
    $ratio    = min($largura / $w0,$altura / $h0);$nw       = (int)($w0 * $ratio);
    $nh       = (int)($h0 * $ratio);$nova     = imagecreatetruecolor($nw,$nh);

    // Preserva transparência se for PNG
    if ($tipo === "png") {
        imagealphablending($nova, false);
        imagesavealpha($nova, true);
    }

    imagecopyresampled($nova,$original, 0, 0, 0, 0, $nw,$nh, $w0,$h0);

    ($tipo === "png") ? imagepng($nova,$caminho) : imagejpeg($nova,$caminho, 90);

    imagedestroy($original);
    imagedestroy($nova);
    return $caminho;
}

// -----------------------------------------------
// CREATE / UPDATE
// -----------------------------------------------
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id               =$_POST['id']               ?? '';
    $nome             =$_POST['nome']             ?? '';
    $genero_literario =$_POST['genero_literario'] ?? '';
    $pais             =$_POST['pais']             ?? '';

    $imagem = "";
    if (isset($_FILES['imagem']) &&$_FILES['imagem']['error'] == 0) {
        $upload = redimensionarESalvarImagem($_FILES['imagem']);
        if (str_starts_with($upload, 'img/')) {
            $imagem =$upload;
        } else {
            $mensagem =$upload;
            $class    = "error";
        }
    }

    if (!isset($class)) {
        if ($id) {
            // UPDATE — só atualiza a imagem se uma nova foi enviada
            $sql    = "UPDATE autores SET nome=?, genero_literario=?, pais=?";
            $params = [$nome, $genero_literario,$pais];
            if ($imagem) {$sql .= ", imagem=?";
                $params[] =$imagem;
            }
            $sql .= " WHERE id=?";
            $params[] = intval($id);

            $stmt  = $conn->prepare($sql);
            $tipos = str_repeat('s', count($params) - 1) . 'i';
            $stmt->bind_param($tipos, ...$params);$mensagem = "Autor atualizado com sucesso!";
        } else {
            // INSERT
            $stmt =$conn->prepare("INSERT INTO autores (nome, genero_literario, pais, imagem) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $nome, $genero_literario,$pais, $imagem);$mensagem = "Autor cadastrado com sucesso!";
        }
        $class =$stmt->execute() ? "success" : "error";
        if ($class === "error") $mensagem = "Erro: " . $stmt->error;
        $stmt->close();
    }
}

// -----------------------------------------------
// DELETE
// -----------------------------------------------
if (isset($_GET['delete_id'])) {
    $id = intval($_GET['delete_id']);

    // Verifica se o autor possui livros cadastrados
    $chk =$conn->prepare("SELECT COUNT(*) AS total FROM livros WHERE autores_id = ?");
    $chk->bind_param("i", $id);
    $chk->execute();$total = $chk->get_result()->fetch_assoc()['total'];$chk->close();

    if ($total > 0) {$mensagem = "Não é possível excluir: autor possui obras cadastradas.";
        $class    = "error";
    } else {
        // Busca imagem para remover do servidor
        $imgStmt =$conn->prepare("SELECT imagem FROM autores WHERE id = ?");
        $imgStmt->bind_param("i", $id);
        $imgStmt->execute();$arq = $imgStmt->get_result()->fetch_assoc();$imgStmt->close();

        if ($arq && !empty($arq['imagem']) && file_exists($arq['imagem'])) {
            unlink($arq['imagem']);
        }

        $stmt =$conn->prepare("DELETE FROM autores WHERE id = ?");
        $stmt->bind_param("i", $id);
        $class    =$stmt->execute() ? "success" : "error";
        $mensagem =$class === "success" ? "Autor excluído com sucesso!" : "Erro: " . $stmt->error;
        $stmt->close();
    }
}

// -----------------------------------------------
// READ (Edição e Listagem)
// -----------------------------------------------
$autor = null;
if (isset($_GET['edit_id'])) {
    $eid  = intval($_GET['edit_id']);
    $stmt =$conn->prepare("SELECT * FROM autores WHERE id = ?");
    $stmt->bind_param("i", $eid);
    $stmt->execute();$autor = $stmt->get_result()->fetch_assoc();$stmt->close();
}

$autores =$conn->query("SELECT * FROM autores ORDER BY nome");
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $autor ? 'Editar Autor' : 'Novo Autor'; ?> — Biblioteca Virtual</title>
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
            <a href="menu.php" class="btn-voltar">← Voltar ao Menu</a>
            <a href="logout.php" class="profile-icon" title="Sair (<?php echo htmlspecialchars($_SESSION['usuario'] ?? 'Usuário'); ?>)">👤</a>
        </div>
    </header>

    <main class="main-wrapper">
        <?php if (isset($mensagem)): ?>
            <div class="message <?php echo $class; ?>">
                <?php echo $class === 'success' ? '✅' : '⚠️'; ?> <?php echo $mensagem; ?>
            </div>
        <?php endif; ?>

        <!-- Cabeçalho em Duas Colunas -->
        <div class="section-titles">
            <h1 class="page-title">
                <span class="title-emoji">👤</span>
                <?php echo $autor ? 'Editar Autor' : 'Novo Autor'; ?>
            </h1>
            <h1 class="page-title">
                <span class="title-emoji">📋</span>
                Autores Cadastrados
            </h1>
        </div>

        <hr class="divider-line">

        <!-- Grid Principal: Formulário à Esquerda | Tabela à Direita -->
        <div class="split-layout">

            <!-- Coluna Esquerda: Formulário -->
            <div class="form-card">
                <form method="post" action="cadastro_autores.php" enctype="multipart/form-data">
                    <input type="hidden" name="id" value="<?php echo $autor['id'] ?? ''; ?>">

                    <div class="form-group">
                        <label for="nome">Nome do Autor *</label>
                        <input type="text" id="nome" name="nome"
                               value="<?php echo htmlspecialchars($autor['nome'] ?? ''); ?>"
                               required>
                    </div>

                    <div class="form-group">
                        <label for="genero_literario">Gênero literário</label>
                        <input type="text" id="genero_literario" name="genero_literario"
                               value="<?php echo htmlspecialchars($autor['genero_literario'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="pais">País</label>
                        <input type="text" id="pais" name="pais"
                               value="<?php echo htmlspecialchars($autor['pais'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="imagem">Foto do Autor</label>
                        <div class="file-input-wrapper">
                            <input type="file" id="imagem" name="imagem" accept="image/jpeg, image/png">
                        </div>
                        <small class="help-text">
                            JPG ou PNG · Máximo 5 MB
                            <?php echo $autor ? ' · Deixe vazio para manter a atual' : ''; ?>
                        </small>

                        <?php if (!empty($autor['imagem'])): ?>
                            <div class="current-image">
                                <img src="<?php echo htmlspecialchars($autor['imagem']); ?>" alt="Foto atual">
                                <small>Foto atual</small>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn-submit">
                            <?php echo $autor ? 'Atualizar' : 'Cadastrar'; ?>
                        </button>
                        <?php if ($autor): ?>
                            <a href="cadastro_autores.php" class="btn-cancel">Cancelar</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Coluna Direita: Tabela -->
            <div class="table-card">
                <div class="table-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>FOTO</th>
                                <th>NOME</th>
                                <th>GÊNERO</th>
                                <th>PAÍS</th>
                                <th>AÇÕES</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($autores &&$autores->num_rows > 0): ?>
                                <?php while ($row =$autores->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <?php if (!empty($row['imagem'])): ?>
                                                <img src="<?php echo htmlspecialchars($row['imagem']); ?>"
                                                     alt="<?php echo htmlspecialchars($row['nome']); ?>"
                                                     class="table-thumbnail">
                                            <?php else: ?>
                                                <div class="no-image">Sem<br>foto</div>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['nome']); ?></td>
                                        <td><?php echo htmlspecialchars($row['genero_literario']) ?: '—'; ?></td>
                                        <td><?php echo htmlspecialchars($row['pais']) ?: '—'; ?></td>
                                        <td>
                                            <div class="action-buttons-stack">
                                                <a href="?edit_id=<?php echo $row['id']; ?>" class="btn-action btn-edit">✏️ Editar</a>
                                                <a href="cadastro_livros.php?autores_id=<?php echo $row['id']; ?>" class="btn-action btn-obras">📖 Obras</a>
                                                <a href="?delete_id=<?php echo $row['id']; ?>"
                                                   onclick="return confirm('Excluir <?php echo addslashes($row['nome']); ?>?')"
                                                   class="btn-action btn-delete" title="Excluir">🗑️</a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="empty-cell">Nenhum autor cadastrado ainda.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </main>

</body>
</html>