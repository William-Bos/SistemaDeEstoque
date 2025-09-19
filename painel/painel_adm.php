<?php
session_start();

// Verifica se o usuário está logado
if (!isset($_SESSION['usuario_logado'])) {
    header('Location: ../usuarios/login_usuario.php');
    exit();
}

// Verifica se é administrador
if (!isset($_SESSION['adm']) || $_SESSION['adm'] !== true) {
    header('Location: ../painel.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8" />
    <title>Painel do Administrador</title>
    <link rel="stylesheet" href="painel.css">
</head>
<body>
    <div class="container">
        <h1>Bem-vindo ao Painel Administrativo</h1>
        <p>ADM LOGADO: <?php echo htmlspecialchars($_SESSION['nome_usuario']); ?></p>
        <nav>
            <ul>
                <li><a href="../usuarios/cadastro_usuario.php">Cadastrar usuário</a></li>
                <li><a href="../read_usuarios/read_usuarios.php">Visualizar Usuários</a></li>
                <li><a href="../criar_produto/criar_produto.php">Criar Produto</a></li>
                <li><a href="../estoque/estoque.php">Visualizar Estoque</a></li>
                <li><a href="../movimentacoes/movimentacoes.php">Visualizar Movimentações</a></li>
                <li><a href="../usuarios/logout.php">Sair</a></li>
            </ul>
        </nav>
    </div>
</body>
</html>
