<?php
session_start();
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$erro_login  = $_SESSION['erro_login']  ?? "";
$email_login = $_SESSION['email_login'] ?? "";
unset($_SESSION['erro_login'], $_SESSION['email_login']);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Kidzy</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" type="image/png" sizes="32x32" href="img/favicon-32x32.png">
    <link rel="manifest" href="/site.webmanifest">
</head>
<body>
    <div class="brand">
        <img src="img/logo2.png" alt="Kidzy Brinquedos" class="logo"><!--classe da logo-->
    </div>

    <div class="container">
        <h2 class="titulo">Bem-vindo à Kidzy!</h2>


        <form class="login" action="conectar.php" method="POST">
            <form class="login" action="conectar.php" method="POST">

            <?php if ($erro_login !== ""): ?>
            <div class="login-erro" role="alert">
            <?= htmlspecialchars($erro_login) ?>
            </div>
            <?php endif; ?>

        <div class="campo">
        <label for="email">Digite o seu email:</label>
        <input type="email" id="email" name="email" required
               value="<?= htmlspecialchars($email_login) ?>"
               <?= $erro_login !== "" ? 'autofocus' : '' ?>>
            </div>
            <div class="campo">
                <label for="senha">Digite a sua Senha:</label>
                <input type="password" id="senha" name="senha" required>
            </div>
            <a class="link-esqueceu" href="#" id="btn-esqueceu">Esqueceu a senha?</a>
            <button type="submit">Entrar</button>
        </form>
    </div>

    <!-- Modal: recuperar senha -->
    <div class="modal" id="modal-esqueceu" hidden>
        <div class="modal-fundo" data-fechar></div>
        <div class="modal-caixa" role="dialog" aria-modal="true" aria-labelledby="esq-titulo">
            <button type="button" class="modal-x" data-fechar aria-label="Fechar">&times;</button>
            <h2 id="esq-titulo">Esqueceu a senha?</h2>

            <!-- Passo 1: e-mail -->
            <form id="form-esq-email" novalidate>
                <input type="hidden" name="acao" value="verificar">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                <div class="msg erro" id="esq-email-erro" role="alert" hidden></div>
                <div class="campo">
                    <label for="esq-email">Digite o seu email:</label>
                    <input type="email" id="esq-email" name="email" required autocomplete="email">
                </div>
                <button type="submit" id="esq-email-btn">Continuar</button>
            </form>

            <!-- Passo 2: nova senha -->
            <form id="form-esq-senha" novalidate hidden>
                <input type="hidden" name="acao" value="redefinir">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                <div class="msg ok" id="esq-info">E-mail encontrado. Defina a nova senha.</div>
                <div class="msg erro" id="esq-senha-erro" role="alert" hidden></div>
                <div class="campo">
                    <label for="esq-nova">Nova senha:</label>
                    <input type="password" id="esq-nova" name="nova_senha" minlength="8" autocomplete="new-password">
                </div>
                <div class="campo">
                    <label for="esq-conf">Confirme a nova senha:</label>
                    <input type="password" id="esq-conf" name="confirmar_senha" minlength="8" autocomplete="new-password">
                </div>
                <label class="mostrar"><input type="checkbox" id="esq-mostrar"> Mostrar senhas</label>
                <button type="submit" id="esq-senha-btn">Salvar senha</button>
            </form>

            <!-- Passo 3: sucesso -->
            <div id="esq-sucesso" hidden>
                <div class="msg ok" id="esq-sucesso-msg"></div>
                <button type="button" data-fechar>Voltar ao login</button>
            </div>
        </div>
    </div>

    <script src="esqueceu.js"></script>
</body>
</html>