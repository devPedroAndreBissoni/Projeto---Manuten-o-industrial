<?php
$conn = mysqli_connect("localhost", "root", "", "db_kdz");
if (!$conn) {
    die("Erro na conexão com o banco.");
}

// Tabela/colunas permitidas (whitelist, nunca vem do usuário)
$mapa = [
    "funcionario"   => ["funcionario",   "id_funcionario",   "senha_funcionario"],
    "administrador" => ["administrador", "id_administrador", "senha_administrador"],
    "gerente"       => ["gerente",       "id_gerente",       "senha_gerente"],
];

$token = $_POST["token"] ?? $_GET["token"] ?? "";
$hash  = hash("sha256", $token);
$erro  = "";
$sucesso = false;

// Busca token válido (não usado e não expirado)
$stmt = mysqli_prepare($conn, "SELECT id_recuperacao, origem, usuario_id FROM recuperacao_senha
                               WHERE token_hash = ? AND usado = 0 AND expira_em > NOW()");
mysqli_stmt_bind_param($stmt, "s", $hash);
mysqli_stmt_execute($stmt);
$rec = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if ($rec && $_SERVER["REQUEST_METHOD"] == "POST") {
    $nova = $_POST["senha"] ?? "";
    $conf = $_POST["confirmar"] ?? "";

    if (strlen($nova) < 8) {
        $erro = "A senha deve ter pelo menos 8 caracteres.";
    } elseif ($nova !== $conf) {
        $erro = "As senhas não coincidem.";
    } else {
        [$tabela, $col_id, $col_senha] = $mapa[$rec["origem"]];
        $novo_hash = password_hash($nova, PASSWORD_DEFAULT);

        $stmt = mysqli_prepare($conn, "UPDATE $tabela SET $col_senha = ? WHERE $col_id = ?");
        mysqli_stmt_bind_param($stmt, "si", $novo_hash, $rec["usuario_id"]);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $stmt = mysqli_prepare($conn, "UPDATE recuperacao_senha SET usado = 1 WHERE id_recuperacao = ?");
        mysqli_stmt_bind_param($stmt, "i", $rec["id_recuperacao"]);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $sucesso = true;
    }
}
mysqli_close($conn);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redefinir senha - Kidzy</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="brand">
        <img src="img/logo2.png" alt="Kidzy Brinquedos" class="logo">
    </div>

    <div class="container">
        <h2 class="titulo">Nova senha</h2>

        <form class="login" action="redefinir_senha.php" method="POST">
            <?php if ($sucesso): ?>
                <div class="msg ok">Senha alterada com sucesso!</div>
                <a class="voltar" href="index.php">Ir para o login</a>

            <?php elseif (!$rec): ?>
                <div class="msg erro">Link inválido ou expirado. Solicite um novo.</div>
                <a class="voltar" href="esqueceu_senha.php">Pedir novo link</a>

            <?php else: ?>
                <?php if ($erro): ?>
                    <div class="msg erro"><?= htmlspecialchars($erro) ?></div>
                <?php endif; ?>
                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                <div class="campo">
                    <label for="senha">Nova senha:</label>
                    <input type="password" id="senha" name="senha" minlength="8" required>
                </div>
                <div class="campo">
                    <label for="confirmar">Confirme a nova senha:</label>
                    <input type="password" id="confirmar" name="confirmar" minlength="8" required>
                </div>
                <button type="submit">Salvar senha</button>
            <?php endif; ?>
        </form>
    </div>
</body>
</html>