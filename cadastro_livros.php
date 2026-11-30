<?php
/*
 * =============================================
 * ARQUIVO: cadastro_livros.php
 * FUNÇÃO: CRUD completo de Livros + Upload de Capa
 * =============================================
 */
include('valida_sessao.php');
include('conexao.php');

$mensagem = null;
$class    = null;

// -----------------------------------------------
// FUNÇÃO: Redimensionar e salvar imagem
// -----------------------------------------------
function redimensionarESalvarImagem(array $arquivo, $largura = 300, $altura = 300) {
    $dir     = "img/";
    $nome    = uniqid() . '_' . basename($arquivo["name"]);
    $caminho = $dir . $nome;
    $tipo    = strtolower(pathinfo($caminho, PATHINFO_EXTENSION));

    if (!getimagesize($arquivo["tmp_name"]))      return "Arquivo não é uma imagem válida.";
    if ($arquivo["size"] > 5000000)               return "Imagem muito grande. Máximo: 5 MB.";
    if (!in_array($tipo, ["jpg", "jpeg", "png"])) return "Apenas JPG e PNG são aceitos.";

    $original = imagecreatefromstring(file_get_contents($arquivo["tmp_name"]));
    $w0       = imagesx($original);
    $h0       = imagesy($original);
    $ratio    = min($largura / $w0, $altura / $h0);
    $nw       = (int)($w0 * $ratio);
    $nh       = (int)($h0 * $ratio);
    $nova     = imagecreatetruecolor($nw, $nh);

    if ($tipo === "png") {
        imagealphablending($nova, false);
        imagesavealpha($nova, true);
    }

    imagecopyresampled($nova, $original, 0, 0, 0, 0, $nw, $nh, $w0, $h0);

    ($tipo === "png") ? imagepng($nova, $caminho) : imagejpeg($nova, $caminho, 90);

    imagedestroy($original);
    imagedestroy($nova);
    return $caminho;
}

// -----------------------------------------------
// CREATE / UPDATE
// -----------------------------------------------
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id         = $_POST['id']         ?? '';
    $autores_id = $_POST['autores_id'] ?? '';
    $titulo     = $_POST['titulo']     ?? '';
    $colecao    = $_POST['colecao']    ?? '';
    $genero     = $_POST['genero']     ?? '';
    $link       = trim($_POST['link']  ?? '');

    // Valida URL apenas se o usuário preencheu o campo opcional de link
    if (!empty($link) && !filter_var($link, FILTER_VALIDATE_URL)) {
        $mensagem = "Insira um link válido (ex: https://...).";
        $class    = "error";
    } else {
        $imagem_capa = "";
        if (isset($_FILES['imagem_capa']) && $_FILES['imagem_capa']['error'] == 0) {
            $upload = redimensionarESalvarImagem($_FILES['imagem_capa']);
            if (str_starts_with($upload, 'img/')) {
                $imagem_capa = $upload;
            } else {
                $mensagem = $upload;
                $class    = "error";
            }
        }

        if (!isset($class)) {
            if ($id) {
                // UPDATE
                $sql    = "UPDATE livros SET autores_id=?, titulo=?, colecao=?, genero=?, link=?";
                $params = [$autores_id, $titulo, $colecao, $genero, $link];
                if ($imagem_capa) {
                    $sql .= ", imagem_capa=?";
                    $params[] = $imagem_capa;
                }
                $sql .= " WHERE id=?";
                $params[] = intval($id);

                $stmt  = $conn->prepare($sql);
                $tipos = str_repeat('s', count($params) - 1) . 'i';
                $stmt->bind_param($tipos, ...$params);
                $mensagem = "Livro atualizado com sucesso!";
            } else {
                // INSERT
                $stmt = $conn->prepare("INSERT INTO livros (autores_id, titulo, colecao, genero, link, imagem_capa) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssssss", $autores_id, $titulo, $colecao, $genero, $link, $imagem_capa);
                $mensagem = "Livro cadastrado com sucesso!";
            }
            $class = $stmt->execute() ? "success" : "error";
            if ($class === "error") $mensagem = "Erro: " . $stmt->error;
            $stmt->close();
        }
    }
}

// -----------------------------------------------
// DELETE
// -----------------------------------------------
if (isset($_GET['delete_id'])) {
    $id   = intval($_GET['delete_id']);
    $stmt = $conn->prepare("SELECT imagem_capa FROM livros WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $arq = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($arq && !empty($arq['imagem_capa']) && file_exists($arq['imagem_capa'])) {
        unlink($arq['imagem_capa']);
    }

    $stmt = $conn->prepare("DELETE FROM livros WHERE id = ?");
    $stmt->bind_param("i", $id);
    $class    = $stmt->execute() ? "success" : "error";
    $mensagem = $class === "success" ? "Livro excluído com sucesso!" : "Erro: " . $stmt->error;
    $stmt->close();
}

// -----------------------------------------------
// READ (Edição e Listagem)
// -----------------------------------------------
$livro = null;
if (isset($_GET['edit_id'])) {
    $eid  = intval($_GET['edit_id']);
    $stmt = $conn->prepare("SELECT * FROM livros WHERE id = ?");
    $stmt->bind_param("i", $eid);
    $stmt->execute();
    $livro = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$autores           = $conn->query("SELECT id, nome FROM autores ORDER BY nome");
$autores_id_filtro = isset($_GET['autores_id']) ? intval($_GET['autores_id'])
                   : ($livro['autores_id'] ?? null);

// Se houver filtro por autor, lista apenas os livros daquele autor; caso contrário, lista todos
if ($autores_id_filtro) {
    $stmt = $conn->prepare("
        SELECT l.*, a.nome AS autor_nome
        FROM livros l
        JOIN autores a ON l.autores_id = a.id
        WHERE l.autores_id = ?
        ORDER BY l.titulo
    ");
    $stmt->bind_param("i", $autores_id_filtro);
    $stmt->execute();
    $livros = $stmt->get_result();
    $stmt->close();
} else {
    $livros = $conn->query("
        SELECT l.*, a.nome AS autor_nome
        FROM livros l
        LEFT JOIN autores a ON l.autores_id = a.id
        ORDER BY l.titulo
    ");
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $livro ? 'Editar Livro' : 'Novo Livro'; ?> — Biblioteca Virtual</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 100 100%27><text y=%27.9em%27 font-size=%2790%27>📚</text></svg>">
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
            <a href="cadastro_autores.php" class="btn-voltar">← Voltar para Autores</a>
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
                <span class="title-emoji">📚</span>
                <?php echo $livro ? 'Editar Livro' : 'Novo Livro'; ?>
            </h1>
            <h1 class="page-title">
                <span class="title-emoji">📖</span>
                Livros Cadastrados
            </h1>
        </div>

        <hr class="divider-line">

        <!-- Grid Principal: Formulário à Esquerda | Tabela à Direita -->
        <div class="split-layout">

            <!-- Coluna Esquerda: Formulário -->
            <div class="form-card">
                <form method="post" action="cadastro_livros.php<?php echo $autores_id_filtro ? '?autores_id='.$autores_id_filtro : ''; ?>" enctype="multipart/form-data">
                    <input type="hidden" name="id" value="<?php echo $livro['id'] ?? ''; ?>">

                    <div class="form-group">
                        <label for="autores_id">Autor *</label>
                        <select name="autores_id" id="autores_id" required
                                <?php echo isset($_GET['autores_id']) ? 'disabled' : ''; ?>>
                            <option value="">Selecione um autor</option>
                            <?php while ($row = $autores->fetch_assoc()): ?>
                                <?php $sel = $livro['autores_id'] ?? ($_GET['autores_id'] ?? ''); ?>
                                <option value="<?php echo $row['id']; ?>"
                                    <?php echo ($sel == $row['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($row['nome']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                        <?php if (isset($_GET['autores_id'])): ?>
                            <input type="hidden" name="autores_id" value="<?php echo intval($_GET['autores_id']); ?>">
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="titulo">Título *</label>
                        <input type="text" id="titulo" name="titulo"
                               value="<?php echo htmlspecialchars($livro['titulo'] ?? ''); ?>"
                               required>
                    </div>

                    <div class="form-group">
                        <label for="colecao">Coleção *</label>
                        <input type="text" id="colecao" name="colecao"
                               value="<?php echo htmlspecialchars($livro['colecao'] ?? ''); ?>"
                               required>
                    </div>

                    <div class="form-group">
                        <label for="genero">Gênero *</label>
                        <input type="text" id="genero" name="genero"
                               value="<?php echo htmlspecialchars($livro['genero'] ?? ''); ?>"
                               required>
                    </div>

                    <div class="form-group">
                        <label for="link">Link</label>
                        <input type="url" id="link" name="link"
                               value="<?php echo htmlspecialchars($livro['link'] ?? ''); ?>"
                               placeholder="https://...">
                    </div>

                    <div class="form-group">
                        <label for="imagem_capa">Capa da coleção</label>
                        <div class="file-input-wrapper">
                            <input type="file" id="imagem_capa" name="imagem_capa" accept="image/jpeg, image/png">
                        </div>
                        <small class="help-text">
                            JPG ou PNG · Máximo 5 MB
                            <?php echo $livro ? ' · Deixe vazio para manter a atual' : ''; ?>
                        </small>

                        <?php if (!empty($livro['imagem_capa'])): ?>
                            <div class="current-image">
                                <img src="<?php echo htmlspecialchars($livro['imagem_capa']); ?>" alt="Capa atual">
                                <small>Capa atual</small>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn-submit">
                            <?php echo $livro ? 'Atualizar' : 'Cadastrar'; ?>
                        </button>
                        <?php if ($livro): ?>
                            <a href="cadastro_livros.php<?php echo $autores_id_filtro ? '?autores_id='.$autores_id_filtro : ''; ?>"
                               class="btn-cancel">Cancelar</a>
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
                                <th>CAPA</th>
                                <th>TÍTULO</th>
                                <th>COLEÇÃO</th>
                                <th>LINK</th>
                                <th>AÇÕES</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($livros && $livros->num_rows > 0): ?>
                                <?php while ($row = $livros->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <?php if (!empty($row['imagem_capa'])): ?>
                                                <img src="<?php echo htmlspecialchars($row['imagem_capa']); ?>"
                                                     alt="Capa" class="table-thumbnail">
                                            <?php else: ?>
                                                <div class="no-image">Sem<br>foto</div>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['titulo']); ?></td>
                                        <td><?php echo htmlspecialchars($row['colecao']) ?: '—'; ?></td>
                                        <td>
                                            <?php if (!empty($row['link'])): ?>
                                                <a href="<?php echo htmlspecialchars($row['link']); ?>"
                                                   target="_blank" rel="noopener noreferrer"
                                                   class="btn-link">🔗 Acessar</a>
                                            <?php else: ?>
                                                <span class="text-muted"></span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="action-buttons-stack">
                                                <?php $queryPrefix = $autores_id_filtro ? "autores_id={$autores_id_filtro}&" : ""; ?>
                                                <a href="?<?php echo $queryPrefix; ?>edit_id=<?php echo $row['id']; ?>"
                                                   class="btn-action btn-edit">✏️ Editar</a>
                                                <a href="explorar_biblioteca.php?busca=<?php echo urlencode($row['titulo']); ?>"
                                                   class="btn-action btn-obras">📖 Obras</a>
                                                <a href="?<?php echo $queryPrefix; ?>delete_id=<?php echo $row['id']; ?>"
                                                   onclick="return confirm('Excluir <?php echo addslashes($row['titulo']); ?>?')"
                                                   class="btn-action btn-delete" title="Excluir">🗑️</a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="empty-cell">Nenhum livro cadastrado ainda.</td>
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