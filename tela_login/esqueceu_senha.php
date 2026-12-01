<?php
/*
 * esqueceu_senha.php  (endpoint JSON, usado pelo modal do index.php)
 *   POST acao=verificar  -> confere se o e-mail existe e está ativo; libera a troca
 *   POST acao=redefinir  -> grava a nova senha (só vale após "verificar" na mesma sessão)
 * A pessoa liberada fica registrada SOMENTE na sessão (nunca vem do navegador).
 */
session_start();
header('Content-Type: application/json; charset=utf-8');

function responder(bool $ok, string $mensagem, array $extra = [], int $status = 200): void
{
    http_response_code($status);
    echo json_encode(array_merge(['ok' => $ok, 'mensagem' => $mensagem], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(false, 'Método não permitido.', [], 405);
}

/* CSRF */
$tokenSessao  = $_SESSION['csrf_token'] ?? '';
$tokenEnviado = $_POST['csrf_token'] ?? '';
if ($tokenSessao === '' || !hash_equals($tokenSessao, $tokenEnviado)) {
    responder(false, 'Sessão expirada. Recarregue a página e tente novamente.', [], 403);
}

/* Tabelas/colunas permitidas (lista fixa, nada vindo do navegador entra no SQL) */
$TABELAS = [
    'funcionario'   => ['funcionario',   'id_funcionario',   'email_funcionario',   'senha_funcionario',   'ativo_funcionario'],
    'administrador' => ['administrador', 'id_administrador', 'email_administrador', 'senha_administrador', 'ativo_administrador'],
    'gerente'       => ['gerente',       'id_gerente',       'email_gerente',       'senha_gerente',       'ativo_gerente'],
];

$conn = mysqli_connect('localhost', 'root', '', 'db_kdz');
if (!$conn) {
    responder(false, 'Erro ao acessar o banco de dados.', [], 500);
}
mysqli_set_charset($conn, 'utf8mb4');

$acao = $_POST['acao'] ?? '';

/* ---------- 1) VERIFICAR E-MAIL ---------- */
if ($acao === 'verificar') {

    // Limite simples de tentativas: 5 por 10 minutos por sessão
    $agora = time();
    $tent  = array_filter($_SESSION['rec_tentativas'] ?? [], fn($t) => $t > $agora - 600);
    if (count($tent) >= 5) {
        responder(false, 'Muitas tentativas. Aguarde alguns minutos.', [], 429);
    }
    $tent[] = $agora;
    $_SESSION['rec_tentativas'] = $tent;

    $email = trim($_POST['email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100) {
        responder(false, 'E-mail inválido.', ['campo' => 'email'], 422);
    }

    $achado = null;
    foreach ($TABELAS as $origem => [$tabela, $colId, $colEmail, $colSenha, $colAtivo]) {
        $stmt = mysqli_prepare($conn, "SELECT $colId AS id, $colAtivo AS ativo FROM $tabela WHERE $colEmail = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $linha = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);
        if ($linha) {
            $achado = ['origem' => $origem, 'id' => (int) $linha['id'], 'ativo' => (int) $linha['ativo']];
            break;
        }
    }

    if (!$achado) {
        responder(false, 'E-mail inválido.', ['campo' => 'email'], 422);
    }
    if ($achado['ativo'] !== 1) {
        responder(false, 'Esta conta está inativa. Procure um administrador.', ['campo' => 'email'], 403);
    }

    // Libera a troca por 10 minutos, apenas nesta sessão
    $_SESSION['rec_origem'] = $achado['origem'];
    $_SESSION['rec_id']     = $achado['id'];
    $_SESSION['rec_expira'] = $agora + 600;

    responder(true, 'E-mail encontrado. Defina a nova senha.');
}

/* ---------- 2) REDEFINIR SENHA ---------- */
if ($acao === 'redefinir') {
    $origem = $_SESSION['rec_origem'] ?? '';
    $id     = (int) ($_SESSION['rec_id'] ?? 0);
    $expira = (int) ($_SESSION['rec_expira'] ?? 0);

    if (!isset($TABELAS[$origem]) || $id <= 0 || $expira < time()) {
        unset($_SESSION['rec_origem'], $_SESSION['rec_id'], $_SESSION['rec_expira']);
        responder(false, 'Tempo esgotado. Informe o e-mail novamente.', ['voltar' => true], 403);
    }

    $nova      = (string) ($_POST['nova_senha'] ?? '');
    $confirmar = (string) ($_POST['confirmar_senha'] ?? '');

    if (strlen($nova) < 8) {
        responder(false, 'A senha deve ter pelo menos 8 caracteres.', ['campo' => 'nova_senha'], 422);
    }
    if (strlen($nova) > 72) {
        responder(false, 'A senha deve ter no máximo 72 caracteres.', ['campo' => 'nova_senha'], 422);
    }
    if (!hash_equals($nova, $confirmar)) {
        responder(false, 'As senhas não conferem.', ['campo' => 'confirmar_senha'], 422);
    }

    [$tabela, $colId, , $colSenha, $colAtivo] = $TABELAS[$origem];
    $hash = password_hash($nova, PASSWORD_BCRYPT, ['cost' => 12]);

    $stmt = mysqli_prepare($conn, "UPDATE $tabela SET $colSenha = ? WHERE $colId = ? AND $colAtivo = 1");
    mysqli_stmt_bind_param($stmt, 'si', $hash, $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // Uso único: encerra a liberação
    unset($_SESSION['rec_origem'], $_SESSION['rec_id'], $_SESSION['rec_expira']);
    session_regenerate_id(true);

    responder(true, 'Senha alterada com sucesso! Já pode entrar.');
}

responder(false, 'Ação inválida.', [], 400);