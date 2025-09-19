<?php
session_start();
//if (!isset($_SESSION['adm_logado']) || empty($_SESSION['adm_logado'])) {
    //header('Location: ../index.php');
   // exit();
//}

include '../conexao.php';

$mensagem = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nome = $_POST['nome'];
    $email = $_POST['email'];
    $senha = $_POST['senha'];
    $adm = isset($_POST['adm']) ? 1 : 0;  // Se checkbox marcado, adm=1, senão 0

    // Verificar se o email já existe
    $stmt = $conn->prepare("SELECT id FROM usuarios WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $mensagem = "❌ O email informado já está cadastrado.";
        $stmt->close();
    } else {
        $stmt->close();

        // Verificar se o nome já existe
        $stmt = $conn->prepare("SELECT id FROM usuarios WHERE nome = ?");
        $stmt->bind_param("s", $nome);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $mensagem = "❌ O nome informado já está cadastrado.";
            $stmt->close();
        } else {
            $stmt->close();

            // Criptografa a senha
            $senhaCriptografada = password_hash($senha, PASSWORD_DEFAULT);

            // Inserir novo usuário com o campo adm
            $stmt = $conn->prepare("INSERT INTO usuarios (nome, email, senha, adm) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("sssi", $nome, $email, $senhaCriptografada, $adm);

            if ($stmt->execute()) {
                $mensagem = "✅ Usuário cadastrado com sucesso!";
            } else {
                $mensagem = "❌ Erro: " . $stmt->error;
            }
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Cadastro de Usuário</title>
    <link rel="stylesheet" href="cadastro_usuario.css">
</head>
<body>
    <div class="container">
        <h2>Cadastro de Usuário</h2>

        <?php if (!empty($mensagem)) echo "<p class='mensagem'>" . htmlspecialchars($mensagem) . "</p>"; ?>

        <form method="post">
            <label>Nome:</label><br>
            <input type="text" name="nome" required><br>

            <label>Email:</label><br>
            <input type="email" name="email" required><br>

            <label>Senha:</label><br>
            <input type="password" name="senha" required><br>

            <label>
                <input type="checkbox" name="adm" value="1"> É administrador
            </label><br><br>

            <input type="submit" value="Cadastrar">
        </form>

        <a href="../painel/painel_adm.php">Voltar ao painel</a>
        <a href="../index.php">Login de Usuário</a><br>
    </div>
</body>
</html>
