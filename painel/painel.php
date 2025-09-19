<?php
session_start();

if (!isset($_SESSION['usuario_logado']) || empty($_SESSION['usuario_logado'])) {
    header("Location: usuarios/login_usuario.php");
    exit();
}

?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8" />
    <title>Painel do Usuário</title>
    <link rel="stylesheet" href="painel.css">
</head>
<body>
    <div class="container">
        <h1>Bem-vindo ao Painel</h1>
        <p>Usuário logado: <?php echo htmlspecialchars($_SESSION['nome_usuario']); ?></p>
        <nav>
            <ul>
                <li><a href="../criar_produto/criar_produto.php">Criar Produto</a></li>
                <li><a href="../estoque/estoque.php">Visualizar Estoque</a></li>
                <li><a href="../movimentacoes/movimentacoes.php">Visualizar Movimentações</a></li>
                <li><a href="../usuarios/trocar_senha.php">Trocar Senha</a></li>
                <li><a href="../usuarios/logout.php">Sair</a></li>
                

            </ul>
        </nav>
    </div>
</body>
</html>
