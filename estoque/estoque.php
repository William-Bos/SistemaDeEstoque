<?php
session_start();

if (
    (!isset($_SESSION['usuario_logado']) || empty($_SESSION['usuario_logado'])) &&
    (!isset($_SESSION['adm_logado']) || empty($_SESSION['adm_logado']))
) {
    header('Location: usuarios/login_usuario.php');
    exit();
}

include '../conexao.php';

$limite = isset($_GET['limite']) && is_numeric($_GET['limite']) ? (int)$_GET['limite'] : 10;
$pagina = isset($_GET['pagina']) && is_numeric($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$offset = ($pagina - 1) * $limite;

$total_result = $conn->query("SELECT COUNT(*) AS total FROM produtos");
$total_row = $total_result->fetch_assoc();
$total = $total_row['total'];
$total_paginas = ceil($total / $limite);

$sql = "
SELECT 
    p.*, 
    u.nome AS criador,
    m.ultima_movimentacao, 
    um.nome AS movimentado_por
FROM produtos p
LEFT JOIN usuarios u ON p.criado_por = u.id
LEFT JOIN (
    SELECT produto_id, MAX(data) AS ultima_movimentacao
    FROM movimentacoes
    GROUP BY produto_id
) m ON p.id = m.produto_id
LEFT JOIN movimentacoes mov ON mov.produto_id = m.produto_id AND mov.data = m.ultima_movimentacao
LEFT JOIN usuarios um ON mov.usuario_id = um.id
ORDER BY p.data_criacao DESC
LIMIT $limite OFFSET $offset
";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8" />
    <title>Estoque de Produtos</title> 
    <link rel="stylesheet" href="estoque.css">
    <style>
        .botao-editar {
            padding: 6px 12px;
            border: none;
            border-radius: 8px;
            background-color: #5a2d82;
            color: white;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }
        .botao-editar:hover {
            background-color: #7d4bba;
            transform: scale(1.05);
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0; top: 0;
            width: 100%; height: 100%;
            background: rgba(0,0,0,0.5);
        }
        .modal-content {
            background: white;
            width: 400px;
            margin: 10% auto;
            padding: 20px;
            border-radius: 10px;
            position: relative;
        }
        .fechar {
            position: absolute;
            top: 10px; right: 15px;
            font-size: 20px;
            cursor: pointer;
        }
        .modal-content input, .modal-content textarea {
            width: 100%;
            margin-bottom: 10px;
            padding: 6px 10px;
            border: 1px solid #ccc;
            border-radius: 8px;
        }
        .botao-salvar {
            padding: 6px 12px;
            border: none;
            border-radius: 8px;
            background-color: #5a2d82;
            color: white;
            font-weight: 600;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Estoque de Produtos</h1>
        <p class="usuario-logado">
            Usuário logado: 
            <strong>
                <?= 
                    htmlspecialchars(
                        $_SESSION['nome_adm'] ?? $_SESSION['nome_usuario'] ?? 'Desconhecido'
                    ) 
                ?>
            </strong>
        </p>
        <nav class="links-auxiliares">
            <a href="<?= $_SESSION['adm'] == 1 ? '../painel/painel_adm.php' : '../painel/painel.php' ?>">Voltar ao Painel</a>
            <a href="../usuarios/logout.php">Sair</a>
        </nav>

        <form method="get" class="form-limite">
            <label for="limite">Produtos por página:</label>
            <input 
                type="number" 
                name="limite" 
                id="limite" 
                value="<?= $limite ?>" 
                min="1" 
                max="500" 
                required
            >
            <input type="hidden" name="pagina" value="1">
            <button type="submit">Aplicar</button>
        </form>

        <?php if ($result && $result->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>Descrição</th>
                        <th>Estoque</th>
                        <th>Última Movimentação</th>
                        <th>Movimentado por</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($produto = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($produto['nome']) ?></td>
                            <td><?= htmlspecialchars($produto['descricao']) ?></td>
                            <td><?= (int)$produto['estoque'] ?></td>
                            <td>
                                <?= $produto['ultima_movimentacao'] 
                                    ? date('d/m/Y H:i', strtotime($produto['ultima_movimentacao'])) 
                                    : 'Sem movimentações' ?>
                            </td>
                            <td>
                                <?= $produto['movimentado_por'] ? htmlspecialchars($produto['movimentado_por']) : '—' ?>
                            </td>
                            <td>
                                <button type="button" class="botao-editar" 
                                    data-id="<?= $produto['id'] ?>"
                                    data-nome="<?= htmlspecialchars($produto['nome']) ?>"
                                    data-descricao="<?= htmlspecialchars($produto['descricao']) ?>"
                                    data-estoque="<?= (int)$produto['estoque'] ?>"
                                >
                                    Editar
                                </button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

            <nav class="pagination" aria-label="Paginação do estoque">
                <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                    <a href="?pagina=<?= $i ?>&limite=<?= $limite ?>" class="<?= $i === $pagina ? 'active' : '' ?>"><?= $i ?></a>
                <?php endfor; ?>
            </nav>
        <?php else: ?>
            <p>Nenhum produto encontrado.</p>
        <?php endif; ?>
    </div>

    <!-- Modal -->
    <div id="modal-editar" class="modal">
        <div class="modal-content">
            <span class="fechar">&times;</span>
            <h2>Editar Produto</h2>
            <form id="form-editar" action="editar_produto.php" method="post">
                <input type="hidden" name="id" id="edit-id">

                <label>Nome:</label>
                <input type="text" name="nome" id="edit-nome" required>

                <label>Descrição:</label>
                <textarea name="descricao" id="edit-descricao" rows="3" required></textarea>

                <label>Estoque:</label>
                <input type="number" name="estoque" id="edit-estoque" min="0" required>

                <button type="submit" class="botao-salvar">Salvar</button>
            </form>
        </div>
    </div>

<script>
const modal = document.getElementById("modal-editar");
const fechar = document.querySelector(".fechar");

document.querySelectorAll(".botao-editar").forEach(btn => {
    btn.addEventListener("click", () => {
        document.getElementById("edit-id").value = btn.dataset.id;
        document.getElementById("edit-nome").value = btn.dataset.nome;
        document.getElementById("edit-descricao").value = btn.dataset.descricao;
        document.getElementById("edit-estoque").value = btn.dataset.estoque;

        modal.style.display = "block";
    });
});

fechar.addEventListener("click", () => {
    modal.style.display = "none";
});

window.addEventListener("click", e => {
    if (e.target === modal) {
        modal.style.display = "none";
    }
});
</script>

</body>
</html>
