<?php
/*
 * contato.php
 * Devolve (JSON) os dados de contato exibidos no modal "Contato" da tela inicial.
 * Só lê: nome, cargo, e-mail e telefone. CPF e senha NUNCA saem daqui.
 */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

const EMAIL_CONTATO = 'lucasemanuelbrazleite@gmail.com';

function responder(bool $ok, string $mensagem, array $extra = [], int $status = 200): void
{
    http_response_code($status);
    echo json_encode(array_merge(['ok' => $ok, 'mensagem' => $mensagem], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

mysqli_report(MYSQLI_REPORT_OFF);
$conn = mysqli_connect('localhost', 'root', '', 'db_kdz');
if (!$conn) {
    error_log('contato.php: ' . mysqli_connect_error());
    responder(false, 'Não foi possível carregar o contato agora.', [], 500);
}
mysqli_set_charset($conn, 'utf8mb4');

$sql = "SELECT a.nome_administrador AS nome, a.email_administrador AS email,
               a.telefone_administrador AS telefone, c.nome_cargo AS cargo
        FROM administrador a
        LEFT JOIN cargo c ON c.id_cargo = a.id_cargo
        WHERE a.email_administrador = ? AND a.ativo_administrador = 1
        LIMIT 1";
$stmt = mysqli_prepare($conn, $sql);
$email = EMAIL_CONTATO;
mysqli_stmt_bind_param($stmt, 's', $email);
mysqli_stmt_execute($stmt);
$dados = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);
mysqli_close($conn);

if (!$dados) {
    responder(false, 'Contato não encontrado.', [], 404);
}

responder(true, 'ok', ['dados' => [
    'nome'     => $dados['nome'],
    'cargo'    => $dados['cargo'] ?: 'Administrador',
    'email'    => $dados['email'],
    'telefone' => $dados['telefone'],
]]);