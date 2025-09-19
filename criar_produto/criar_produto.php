<?php
session_start();

if (!isset($_SESSION['adm_logado']) && !isset($_SESSION['usuario_logado'])) {
    header("Location: login_adm.php"); // Ou redirecionar para login usuário se quiser
    exit();
}

include '../conexao.php';

$erro = '';
$sucesso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome_produto = trim($_POST['nome_produto'] ?? '');
    $descricao = trim($_POST['descricao'] ?? '');
    $estoque = trim($_POST['estoque'] ?? '');

    if ($nome_produto === '' || $estoque === '') {
        $erro = 'Preencha os campos obrigatórios: nome e estoque.';
    } elseif (!is_numeric($estoque) || (int)$estoque < 0) {
        $erro = 'O campo estoque deve ser um número inteiro positivo.';
    } else {
        // Verificar se já existe produto com esse nome
        $stmt_check = $conn->prepare("SELECT id FROM produtos WHERE nome = ? LIMIT 1");

        $stmt_check->bind_param('s', $nome_produto);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();

        if ($result_check && $result_check->num_rows > 0) {
            $erro = 'Já existe um produto cadastrado com esse nome.';
            $stmt_check->close();
        } else {
            $stmt_check->close();

            // Determinar criado_por e criado_por_tipo baseado na sessão
            if (isset($_SESSION['adm_logado']) && !empty($_SESSION['adm_logado'])) {
                $criado_por = (int)$_SESSION['adm_logado']; // id do admin logado
                $criado_por_tipo = 'adm';
            } elseif (isset($_SESSION['usuario_logado']) && !empty($_SESSION['usuario_logado'])) {
                $criado_por = (int)$_SESSION['usuario_logado']; // id do usuário logado
                $criado_por_tipo = 'usuario';
            } else {
                $erro = 'Usuário ou administrador não identificado.';
            }

            if (!$erro) {
                $estoque_int = (int)$estoque;

                // Inserir produto incluindo criado_por_tipo
                $stmt = $conn->prepare("INSERT INTO produtos (nome, descricao, estoque, criado_por, criado_por_tipo, data_criacao) VALUES (?, ?, ?, ?, ?, NOW())");
                if ($stmt === false) {
                    $erro = 'Erro na preparação da consulta: ' . $conn->error;
                } else {
                    $stmt->bind_param('ssiss', $nome_produto, $descricao, $estoque_int, $criado_por, $criado_por_tipo);
                    if ($stmt->execute()) {
                        $sucesso = 'Produto criado com sucesso!';
                    } else {
                        $erro = 'Erro ao criar produto: ' . $stmt->error;
                    }
                    $stmt->close();
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8" />
    <title>Criar Produto</title>
    <link rel="stylesheet" href="criar_produto.css" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
</head>
<body>
    <main class="container">
        <h1 class="title">Criar Produto</h1>

        <p class="user-info">
            Usuário logado:
            <strong>
                <?= htmlspecialchars($_SESSION['nome_adm'] ?? $_SESSION['nome_usuario'] ?? 'Desconhecido') ?>
            </strong>
        </p>

        <?php if ($erro): ?>
            <div class="alert alert-error"><?= htmlspecialchars($erro) ?></div>
        <?php endif; ?>

        <?php if ($sucesso): ?>
            <div class="alert alert-success"><?= htmlspecialchars($sucesso) ?></div>
        <?php endif; ?>

        <form method="post" action="" class="form-produto" novalidate>
            <label for="nome_produto">Nome do Produto*:</label>
            <input
                type="text"
                id="nome_produto"
                name="nome_produto"
                required
                value="<?= isset($_POST['nome_produto']) ? htmlspecialchars($_POST['nome_produto']) : '' ?>"
                placeholder="Digite o nome do produto"
                autofocus
            />

            <label for="descricao">Descrição:</label>
            <textarea
                id="descricao"
                name="descricao"
                rows="4"
                placeholder="Descreva o produto (opcional)"
            ><?= isset($_POST['descricao']) ? htmlspecialchars($_POST['descricao']) : '' ?></textarea>

            <label for="estoque">Estoque Inicial*:</label>
            <input
                type="number"
                id="estoque"
                name="estoque"
                min="0"
                required
                value="<?= isset($_POST['estoque']) ? htmlspecialchars($_POST['estoque']) : '' ?>"
                placeholder="Quantidade em estoque"
            />

            <button type="submit" class="btn-submit">Criar Produto</button>
        </form>

        <nav class="links-rodape">
            <a href="<?= $_SESSION['adm'] == 1 ? '../painel/painel_adm.php' : '../painel/painel.php' ?>">Voltar ao Painel</a>
            <a href="../usuarios/logout.php">Sair</a>
        </nav>
    </main>
</body>
</html>
