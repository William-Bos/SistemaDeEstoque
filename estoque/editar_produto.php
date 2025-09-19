<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

include '../conexao.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Para debugar, grave os dados recebidos (apague depois)
    file_put_contents(__DIR__ . '/post_debug.log', print_r($_POST, true));

    if (
        isset($_POST['id'], $_POST['nome'], $_POST['descricao'], $_POST['estoque']) &&
        is_numeric($_POST['id']) &&
        is_numeric($_POST['estoque'])
    ) {
        $id = (int)$_POST['id'];
        $nome = trim($_POST['nome']);
        $descricao = trim($_POST['descricao']);
        $estoque = (int)$_POST['estoque'];

        if ($nome === '') {
            header("Location: estoque.php?erro=nome_vazio");
            exit();
        }

        $stmt = $conn->prepare("UPDATE produtos SET nome = ?, descricao = ?, estoque = ? WHERE id = ?");
        if (!$stmt) {
            // Salva erro de SQL no log
            file_put_contents(__DIR__ . '/error_log.txt', "Erro prepare SQL: " . $conn->error . "\n", FILE_APPEND);
            header("Location: estoque.php?erro=sql_error");
            exit();
        }

        $stmt->bind_param("ssii", $nome, $descricao, $estoque, $id);

        if (!$stmt->execute()) {
            file_put_contents(__DIR__ . '/error_log.txt', "Erro execute SQL: " . $stmt->error . "\n", FILE_APPEND);
            $stmt->close();
            header("Location: estoque.php?erro=exec_error");
            exit();
        }

        $stmt->close();

        header("Location: estoque.php?sucesso=1");
        exit();
    } else {
        header("Location: estoque.php?erro=dados_invalidos");
        exit();
    }
} else {
    header("Location: estoque.php");
    exit();
}
