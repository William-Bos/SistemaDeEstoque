<?php
session_start();

header('Content-Type: text/html; charset=utf-8');

if (!isset($_SESSION['usuario_logado']) || empty($_SESSION['usuario_logado'])) {
    header('Location: usuarios/login_usuario.php');
    exit();
}

include '../conexao.php';

$erro = '';
$sucesso = '';

$usuario_id = (int)$_SESSION['usuario_logado'];
$usuario_nome = $_SESSION['nome'] ?? 'Desconhecido';
$usuario_admin = $_SESSION['adm'] ?? 0;

// Buscar lista de produtos
$produtos_result = $conn->query("SELECT id, nome FROM produtos ORDER BY nome");

// Processar movimentação
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $produto_id = intval($_POST['produto_id'] ?? 0);
    $tipo = $_POST['tipo'] ?? '';
    $quantidade = intval($_POST['quantidade'] ?? 0);
    $nome_solicitante = '';
    $numero_solicitante = '';

    if ($tipo === 'saida') {
        $nome_solicitante = trim($_POST['nome_solicitante'] ?? '');
        $numero_solicitante = trim($_POST['numero_solicitante'] ?? '');
    }

    if ($produto_id <= 0 || ($tipo !== 'entrada' && $tipo !== 'saida') || $quantidade <= 0) {
        $erro = "Preencha todos os campos corretamente.";
    } elseif ($tipo === 'saida' && ($nome_solicitante === '' || $numero_solicitante === '')) {
        $erro = "Para saída, preencha o nome e número do solicitante.";
    } else {
        $stmt_estoque = $conn->prepare("SELECT estoque FROM produtos WHERE id = ?");
        $stmt_estoque->bind_param("i", $produto_id);
        $stmt_estoque->execute();
        $result_estoque = $stmt_estoque->get_result();
        $produto = $result_estoque->fetch_assoc();
        $stmt_estoque->close();

        if (!$produto) {
            $erro = "Produto não encontrado.";
        } else {
            $estoque_atual = (int)$produto['estoque'];
            $novo_estoque = $tipo === 'entrada' ? $estoque_atual + $quantidade : $estoque_atual - $quantidade;

            if ($tipo === 'saida' && $quantidade > $estoque_atual) {
                $erro = "Quantidade maior que o estoque disponível.";
            }

            if (!$erro) {
                $stmt_update = $conn->prepare("UPDATE produtos SET estoque = ? WHERE id = ?");
                $stmt_update->bind_param("ii", $novo_estoque, $produto_id);
                $stmt_update->execute();
                $stmt_update->close();

                $stmt_insert = $conn->prepare("
                    INSERT INTO movimentacoes 
                    (produto_id, usuario_id, tipo, quantidade, data, nome_solicitante, numero_solicitante) 
                    VALUES (?, ?, ?, ?, NOW(), ?, ?)
                ");
                $stmt_insert->bind_param("iissss", $produto_id, $usuario_id, $tipo, $quantidade, $nome_solicitante, $numero_solicitante);
                if ($stmt_insert->execute()) {
                    $sucesso = "Movimentação registrada com sucesso!";
                    $_POST = [];
                } else {
                    $erro = "Erro ao registrar movimentação: " . $stmt_insert->error;
                }
                $stmt_insert->close();
            }
        }
    }
}

// Buscar histórico
$sql_mov = "
    SELECT m.id, m.tipo, m.quantidade, m.data,
           p.nome AS nome_produto,
           u.nome AS nome_usuario,
           u.adm AS usuario_admin,
           m.nome_solicitante,
           m.numero_solicitante
    FROM movimentacoes m
    JOIN produtos p ON m.produto_id = p.id
    LEFT JOIN usuarios u ON m.usuario_id = u.id
    ORDER BY m.data DESC
";
$result_mov = $conn->query($sql_mov);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8" />
    <title>Registrar Movimentação</title>
    <link rel="stylesheet" href="movimentacoes.css">

    <!-- DataTables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
</head>
<body>
<div class="container">
    <form method="post" action="">
        <h1>Registrar Movimentação de Estoque</h1>

        <p class="usuario-logado">
            Usuário logado:
            <strong><?= htmlspecialchars($_SESSION['nome_adm'] ?? $_SESSION['nome_usuario'] ?? 'Desconhecido') ?></strong>
        </p>

        <nav class="links-auxiliares">
            <a href="../estoque/estoque.php">Voltar ao Estoque</a> | <a href="../usuarios/logout.php">Sair</a>
        </nav>

        <?php if ($erro): ?>
            <p class="erro"><?= htmlspecialchars($erro) ?></p>
        <?php endif; ?>
        <?php if ($sucesso): ?>
            <p class="sucesso"><?= htmlspecialchars($sucesso) ?></p>
        <?php endif; ?>

        <label for="produto_id">Produto:</label>
        <select name="produto_id" id="produto_id" required>
            <option value="">-- Selecione --</option>
            <?php while ($produto = $produtos_result->fetch_assoc()): ?>
                <option value="<?= $produto['id'] ?>" <?= (isset($_POST['produto_id']) && $_POST['produto_id'] == $produto['id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($produto['nome']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <label for="tipo">Tipo:</label>
        <select name="tipo" id="tipo" required onchange="document.getElementById('solicitante_fields').style.display = this.value === 'saida' ? 'block' : 'none'">
            <option value="">-- Selecione --</option>
            <option value="entrada" <?= (isset($_POST['tipo']) && $_POST['tipo'] === 'entrada') ? 'selected' : '' ?>>Entrada</option>
            <option value="saida" <?= (isset($_POST['tipo']) && $_POST['tipo'] === 'saida') ? 'selected' : '' ?>>Saída</option>
        </select>

        <label for="quantidade">Quantidade:</label>
        <input type="number" name="quantidade" id="quantidade" min="1" required value="<?= isset($_POST['quantidade']) ? (int)$_POST['quantidade'] : '' ?>">

        <div id="solicitante_fields" style="display:<?= (isset($_POST['tipo']) && $_POST['tipo'] === 'saida') ? 'block' : 'none' ?>;">
            <label for="nome_solicitante">Nome do Solicitante:</label>
            <input type="text" name="nome_solicitante" id="nome_solicitante" value="<?= htmlspecialchars($_POST['nome_solicitante'] ?? '') ?>">

            <label for="numero_solicitante">Número da Solicitação:</label>
            <input type="text" name="numero_solicitante" id="numero_solicitante" value="<?= htmlspecialchars($_POST['numero_solicitante'] ?? '') ?>">
        </div>

        <input type="submit" value="Registrar Movimentação">
    </form>

    <div class="table-container">
        <h2>Histórico de Movimentações</h2>

        <?php if ($result_mov && $result_mov->num_rows > 0): ?>
            <table id="tabela-movimentacoes">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Produto</th>
                        <th>Tipo</th>
                        <th>Quantidade</th>
                        <th>Data</th>
                        <th>Usuário</th>
                        <th>Nome Solicitante</th>
                        <th>Número da Solicitação</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($mov = $result_mov->fetch_assoc()): ?>
                        <tr>
                            <td><?= $mov['id'] ?></td>
                            <td><?= htmlspecialchars($mov['nome_produto']) ?></td>
                            <td><?= htmlspecialchars(ucfirst($mov['tipo'])) ?></td>
                            <td><?= $mov['quantidade'] ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($mov['data'])) ?></td>
                            <td><?= htmlspecialchars($mov['nome_usuario'] ?? 'Desconhecido') ?></td>
                            <td><?= htmlspecialchars($mov['nome_solicitante'] ?? '') ?></td>
                            <td><?= htmlspecialchars($mov['numero_solicitante'] ?? '') ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Não há movimentações registradas.</p>
        <?php endif; ?>
    </div>
</div>

<!-- DataTables config com filtro por coluna -->
<script>
$(document).ready(function() {
    $('#tabela-movimentacoes thead tr').clone(true).appendTo('#tabela-movimentacoes thead');
    $('#tabela-movimentacoes thead tr:eq(1) th').each(function(i) {
        $(this).html('<input type="text" placeholder="Filtrar" style="width: 100%; box-sizing: border-box;" />');

        $('input', this).on('keyup change', function() {
            if ($('#tabela-movimentacoes').DataTable().column(i).search() !== this.value) {
                $('#tabela-movimentacoes').DataTable().column(i).search(this.value).draw();
            }
        });
    });

    $('#tabela-movimentacoes').DataTable({
        orderCellsTop: true,
        fixedHeader: true,
        language: {
            url: "//cdn.datatables.net/plug-ins/1.13.6/i18n/pt-BR.json"
        }
    });
});
</script>

</body>
</html>
