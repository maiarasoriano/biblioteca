<?php
/*
 * =============================================
 * ARQUIVO: explorar_biblioteca.php
 * FUNÇÃO: Biblioteca Virtual — listar e filtrar obras
 * =============================================
 */
include('valida_sessao.php');
include('conexao.php');

// -----------------------------------------------
// MONTAGEM DOS FILTROS DINÂMICOS
// -----------------------------------------------
$where  = "1=1";
$params = [];
$types  = "";

if (!empty($_GET['autor'])) {
    $where   .= " AND a.id = ?";
    $params[] = intval($_GET['autor']);
    $types   .= "i";
}

if (!empty($_GET['genero'])) {
    $where   .= " AND l.genero LIKE ?";
    $params[] = "%" . $_GET['genero'] . "%";
    $types   .= "s";
}

if (!empty($_GET['busca'])) {
    $where   .= " AND (l.titulo LIKE ? OR l.colecao LIKE ? OR a.nome LIKE ?)";
    $busca    = "%" . $_GET['busca'] . "%";
    $params[] = $busca;
    $params[] = $busca;
    $params[] = $busca;
    $types   .= "sss";
}

// Carrega os selects de filtro
$autores = $conn->query("SELECT id, nome FROM autores ORDER BY nome");
$generos = $conn->query("SELECT DISTINCT genero FROM livros WHERE genero IS NOT NULL AND genero != '' ORDER BY genero");

// -----------------------------------------------
// CONSULTA PRINCIPAL COM FILTROS
// -----------------------------------------------
$sql = "SELECT l.*, a.nome AS autor_nome
        FROM livros l
        LEFT JOIN autores a ON l.autores_id = a.id
        WHERE $where
        ORDER BY l.titulo, a.nome";

if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $livros = $stmt->get_result();
} else {
    $livros = $conn->query($sql);
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Biblioteca — Biblioteca Virtual</title>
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
            <a href="menu.php" class="btn-voltar">← Voltar ao Menu</a>
            <a href="logout.php" class="profile-icon" title="Sair (<?php echo htmlspecialchars($_SESSION['usuario'] ?? 'Usuário'); ?>)">👤</a>
        </div>
    </header>

    <main class="main-wrapper">

        <!-- Título Centralizado do Protótipo -->
        <div class="center-header">
            <h1 class="page-title">
                <span class="title-emoji">📚</span>
                Biblioteca
            </h1>
        </div>

        <hr class="divider-line">

        <!-- Grid Principal: Filtros à Esquerda | Tabela à Direita -->
        <div class="split-layout">

            <!-- Coluna Esquerda: Card de Filtros -->
            <div class="form-card">
                <form method="get" action="explorar_biblioteca.php">
                    <div class="form-group">
                        <label for="busca">Busca geral</label>
                        <input type="text" id="busca" name="busca"
                               value="<?php echo htmlspecialchars($_GET['busca'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="autor">Autor</label>
                        <select name="autor" id="autor">
                            <option value="">Todos os autores</option>
                            <?php while ($a = $autores->fetch_assoc()): ?>
                                <option value="<?php echo $a['id']; ?>"
                                    <?php echo (isset($_GET['autor']) && $_GET['autor'] == $a['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($a['nome']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="genero">Gênero</label>
                        <select name="genero" id="genero">
                            <option value="">Todos os gêneros</option>
                            <?php while ($g = $generos->fetch_assoc()): ?>
                                <option value="<?php echo htmlspecialchars($g['genero']); ?>"
                                    <?php echo (isset($_GET['genero']) && $_GET['genero'] == $g['genero']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($g['genero']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn-submit">🔍 Filtrar</button>
                        <?php if (!empty($_GET['busca']) || !empty($_GET['autor']) || !empty($_GET['genero'])): ?>
                            <a href="explorar_biblioteca.php" class="btn-cancel">Limpar</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Coluna Direita: Tabela de Livros -->
            <div class="table-card">
                <div class="table-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>CAPA</th>
                                <th>TÍTULO</th>
                                <th>AUTOR</th>
                                <th>COLEÇÃO</th>
                                <th>GÊNERO</th>
                                <th>LINK</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($livros && $livros->num_rows > 0): ?>
                                <?php while ($row = $livros->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <?php if (!empty($row['imagem_capa'])): ?>
                                                <img src="<?php echo htmlspecialchars($row['imagem_capa']); ?>"
                                                     alt="Capa" class="table-thumbnail" loading="lazy">
                                            <?php else: ?>
                                                <div class="no-image">Sem<br>foto</div>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['titulo']); ?></td>
                                        <td><?php echo htmlspecialchars($row['autor_nome'] ?? '—'); ?></td>
                                        <td><?php echo htmlspecialchars($row['colecao']) ?: '—'; ?></td>
                                        <td><?php echo htmlspecialchars($row['genero']) ?: '—'; ?></td>
                                        <td>
                                            <?php if (!empty($row['link'])): ?>
                                                <a href="<?php echo htmlspecialchars($row['link']); ?>"
                                                   target="_blank"
                                                   rel="noopener noreferrer"
                                                   class="btn-link-circle"
                                                   title="Acessar obra">🔗</a>
                                            <?php else: ?>
                                                <span class="text-muted">—</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="empty-cell">
                                        <?php echo !empty($_GET) ? 'Nenhum livro encontrado com esses filtros.' : 'Nenhum livro cadastrado ainda.'; ?>
                                    </td>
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