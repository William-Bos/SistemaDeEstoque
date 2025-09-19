<?php
session_start();
include '../conexao.php';

if (!isset($_SESSION['usuario_logado'])) {
    header('Location: ../usuarios/login_usuario.php');
    exit();
}

$usuario_id_logado = $_SESSION['usuario_logado'];
$eh_adm = $_SESSION['adm'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nova_senha = $_POST['nova_senha'];
    $alvo_id = $_POST['alvo_id'];

    // Verificação de permissão
    if (!$eh_adm && $alvo_id != $usuario_id_logado) {
        $_SESSION['mensagem_senha'] = "❌ Você não tem permissão para trocar a senha de outro usuário.";
    } else {
        $senha_hash = password_hash($nova_senha, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE usuarios SET senha = ? WHERE id = ?");
        $stmt->bind_param("si", $senha_hash, $alvo_id);

        if ($stmt->execute()) {
            $_SESSION['mensagem_senha'] = "✅ Senha atualizada com sucesso.";
        } else {
            $_SESSION['mensagem_senha'] = "❌ Erro ao atualizar a senha.";
        }
    }

    // Redireciona para evitar reenvio do formulário
    header('Location: trocar_senha.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Trocar Senha</title>
    <link rel="stylesheet" href="trocar_senha.css">
</head>
<body>
<div class="form-container">
    <h2 class="form-title">Trocar Senha</h2>

    <?php if (!empty($_SESSION['mensagem_senha'])): ?>
        <p class="form-alert"><?= htmlspecialchars($_SESSION['mensagem_senha']); unset($_SESSION['mensagem_senha']); ?></p>
    <?php endif; ?>

    <form method="POST" action="trocar_senha.php">
        <?php if ($eh_adm): ?>
            <label for="alvo_id" class="form-label">Usuário:</label>
            <select name="alvo_id" id="alvo_id" class="form-input" required>
                <?php
                $result = $conn->query("SELECT id, nome FROM usuarios ORDER BY nome");
                while ($user = $result->fetch_assoc()):
                ?>
                    <option value="<?= $user['id'] ?>"><?= htmlspecialchars($user['nome']) ?></option>
                <?php endwhile; ?>
            </select>
        <?php else: ?>
            <input type="hidden" name="alvo_id" value="<?= $usuario_id_logado ?>">
        <?php endif; ?>

        <label for="nova_senha" class="form-label">Nova Senha:</label>
        <input type="password" name="nova_senha" id="nova_senha" class="form-input" required>

        <input type="submit" value="Atualizar Senha" class="form-button">
    </form>

    <br>
    <a href="../painel/painel<?= $eh_adm ? '_adm' : '' ?>.php" class="form-back">← Voltar ao painel</a>
</div>
</body>
</html>
