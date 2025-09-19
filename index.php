<?php
session_start();

$erro = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    include 'conexao.php';

    $nome = $_POST['nome'] ?? '';
    $senha = $_POST['senha'] ?? '';

    $stmt = $conn->prepare("SELECT * FROM usuarios WHERE nome = ? LIMIT 1");
    $stmt->bind_param("s", $nome);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows === 1) {
        $row = $result->fetch_assoc();
        if (password_verify($senha, $row['senha'])) {
            $_SESSION['usuario_logado'] = $row['id'];
            $_SESSION['nome_usuario'] = $row['nome'];
            $_SESSION['adm'] = (bool)$row['adm'];

            if ($row['adm']) {
                $_SESSION['adm_logado'] = true; // extra, útil para proteger páginas administrativas
                header('Location: painel/painel_adm.php');
            } else {
                header('Location: painel/painel.php');
            }

            exit();
        } else {
            $erro = true;
        }
    } else {
        $erro = true;
    }
}
?>



<html lang="pt-br">
<head>
    <meta charset="UTF-8" />
    <title>Login do Usuário</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h2>Login do Usuário</h2>
        <?php if ($erro): ?>
            <p class="alert-error">Nome ou senha inválidos.</p>
        <?php endif; ?>
        <form method="post" action="">
            <label for="nome">Nome:</label>
            <input type="text" id="nome" name="nome" required>

            <label for="senha">Senha:</label>
            <input type="password" id="senha" name="senha" required>

            <input type="submit" value="Entrar" />
            
        </form>
    </div>
</body>
</html>
