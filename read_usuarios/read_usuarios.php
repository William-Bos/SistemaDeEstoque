<?php
session_start();
if (!isset($_SESSION['adm_logado']) || empty($_SESSION['adm_logado'])) {
    header('Location: ../index.php');
    exit();
}

include '../conexao.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['usuarios'])) {
    foreach ($_POST['usuarios'] as $id => $usuario) {
        $id = (int) $id;  // Garante que id é inteiro
        $nome = trim($usuario['nome']);
        $email = trim($usuario['email']);
        $adm = (int) $usuario['adm'];
        $senha = isset($usuario['senha']) ? trim($usuario['senha']) : '';

        if (!empty($nome) && !empty($email)) {
            if (!empty($senha)) {
                $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE usuarios SET nome = ?, email = ?, adm = ?, senha = ? WHERE id = ?");
                if (!$stmt) {
                    die("Erro no prepare (com senha): " . $conn->error);
                }
                $stmt->bind_param("ssisi", $nome, $email, $adm, $senhaHash, $id);
            } else {
                $stmt = $conn->prepare("UPDATE usuarios SET nome = ?, email = ?, adm = ? WHERE id = ?");
                if (!$stmt) {
                    die("Erro no prepare (sem senha): " . $conn->error);
                }
                $stmt->bind_param("ssii", $nome, $email, $adm, $id);
            }
            if (!$stmt->execute()) {
                die("Erro no execute: " . $stmt->error);
            }
        }
    }
}

// Consulta todos os usuários
$sql = "SELECT id, nome, email, adm FROM usuarios ORDER BY nome ASC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8" />
    <title>Lista de Usuários</title>
    <link rel="stylesheet" href="read_usuarios.css">
</head>
<body>
    <div class="container">
        <h2>Lista de Usuários</h2>

        <form method="post">
            <table>
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>Email</th>
                        <th>Função</th>
                        <th>Nova Senha</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($usuario = $result->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <input type="text" name="usuarios[<?= $usuario['id'] ?>][nome]" value="<?= htmlspecialchars($usuario['nome']) ?>">
                        </td>
                        <td>
                            <input type="email" name="usuarios[<?= $usuario['id'] ?>][email]" value="<?= htmlspecialchars($usuario['email']) ?>">
                        </td>
                        <td>
                            <select name="usuarios[<?= $usuario['id'] ?>][adm]">
                                <option value="0" <?= $usuario['adm'] == 0 ? 'selected' : '' ?>>Colaborador</option>
                                <option value="1" <?= $usuario['adm'] == 1 ? 'selected' : '' ?>>Administrador</option>
                            </select>
                        </td>
                        <td>
                            <input type="password" name="usuarios[<?= $usuario['id'] ?>][senha]" value="">
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <div class="button-group">
                <button type="submit" class="button">Salvar Alterações</button>
            
        </form>

        <a href="../painel/painel_adm.php" class="button">Voltar ao Painel</a>
        </div>
    </div>
</body>
</html>
