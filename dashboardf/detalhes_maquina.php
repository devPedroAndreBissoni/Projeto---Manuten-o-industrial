<?php
/*
 * detalhes_maquina.php
 * Devolve (em JSON) todas as informações de uma máquina para o modal de detalhes
 * da tela de Histórico: dados principais, responsáveis (administradores) e últimas ordens de serviço.
 * Só lê o banco (nenhum INSERT/UPDATE). Mostra máquinas ativas e inativas.
 */

require_once 'conexao.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

ini_set('display_errors', '0'); // avisos do PHP não podem quebrar o JSON (continuam no log)

header('Content-Type: application/json; charset=utf-8');

function responder(bool $ok, string $mensagem, array $extra = [], int $status = 200): void
{
    http_response_code($status);
    echo json_encode(array_merge(['ok' => $ok, 'mensagem' => $mensagem], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

/* 1) Só aceita POST */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(false, 'Método não permitido.', [], 405);
}

/* 2) Mesmo token CSRF das outras telas */
$tokenSessao  = $_SESSION['csrf_token'] ?? '';
$tokenEnviado = $_POST['csrf_token'] ?? '';
if ($tokenSessao === '' || !hash_equals($tokenSessao, (string) $tokenEnviado)) {
    responder(false, 'Sessão expirada. Recarregue a página e tente novamente.', [], 403);
}

/* 3) Validação */
$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
if (!$id) {
    responder(false, 'Registro inválido.', [], 422);
}

try {
    /* 4) Dados principais */
    $q = $pdo->prepare(
        "SELECT id_maquina            AS id,
                nome_maquina          AS nome,
                tipo_maquina          AS modelo,
                funcionamento_maquina AS funcionamento,
                ativo_maquina         AS ativo
           FROM maquina
          WHERE id_maquina = :id"
    );
    $q->execute([':id' => $id]);
    $dados = $q->fetch();

    if (!$dados) {
        responder(false, 'Registro não encontrado.', [], 404);
    }

    $dados['ativo'] = (int) $dados['ativo'] === 1;

    /* 5) Responsáveis. Em try próprio: se falhar, o resto do modal ainda abre. */
    $responsaveis = [];
    try {
        $r = $pdo->prepare(
            "SELECT a.nome_administrador AS nome, 'Administrador' AS papel
               FROM gerencia_administrador_maquina g
         INNER JOIN administrador a ON a.id_administrador = g.id_administrador
              WHERE g.id_maquina = :id AND g.ativo_administrador_maquina = 1"
        );
        $r->execute([':id' => $id]);
        $responsaveis = $r->fetchAll();
    } catch (PDOException $e) {
        error_log('Erro ao buscar responsáveis da máquina: ' . $e->getMessage());
    }

    /* 6) Últimas ordens de serviço da máquina */
    $ordens = [];
    try {
        $o = $pdo->prepare(
            "SELECT os.id_ords              AS id,
                    os.datetime_ords        AS data,
                    os.urgencia_ords        AS urgencia,
                    os.nomeresponsavel_ords AS responsavel,
                    mt.tipo_manutencao      AS manutencao
               FROM recebe_maquina_ords r
         INNER JOIN `ordem_de_serviço` os ON os.id_ords = r.id_ords
          LEFT JOIN manutencao mt ON mt.id_manutencao = os.`id_manutenção`
              WHERE r.id_maquina = :id
           ORDER BY os.datetime_ords DESC
              LIMIT 10"
        );
        $o->execute([':id' => $id]);
        $ordens = $o->fetchAll();
    } catch (PDOException $e) {
        error_log('Erro ao buscar ordens da máquina: ' . $e->getMessage());
    }

    responder(true, 'OK', [
        'dados'        => $dados,
        'responsaveis' => $responsaveis,
        'ordens'       => $ordens,
    ]);

} catch (PDOException $e) {
    error_log('Erro ao buscar detalhes da máquina: ' . $e->getMessage());
    responder(false, 'Erro ao consultar o banco de dados.', [], 500);
}