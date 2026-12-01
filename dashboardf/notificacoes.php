<?php
/*
 * notificacoes.php
 * Notificações de ordem de serviço do usuário logado (botão do sino).
 * Responde sempre em JSON.
 *
 * Cada linha de chama_funcionario_ords / chama_administrador_ords / chama_gerente_ords
 * (pessoa recebeu a ordem) é UMA notificação. Quem é o usuário vem da sessão do login
 * (usuario_tipo + usuario_id): o tipo diz em qual das três tabelas procurar.
 *
 * Ações (POST, campo "acao"):
 *   listar  -> devolve as últimas 50 notificações (mais nova primeiro) e quantas não foram vistas
 *   visto   -> marca UMA notificação como vista (campo "id_notificacao"); só vale para as do próprio usuário
 *
 * Requer ter rodado notificacoes_banco.sql (colunas visto_notificacao e data_visto_notificacao).
 */

require_once 'conexao.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// se o dashboard tem o resolver_usuario.php, usa (garante usuario_id/usuario_tipo na sessão)
if (is_file(__DIR__ . '/resolver_usuario.php')) {
    require_once __DIR__ . '/resolver_usuario.php';
    if (function_exists('resolverUsuarioSessao')) {
        resolverUsuarioSessao($pdo);
    }
}

header('Content-Type: application/json; charset=utf-8');

function responder(bool $ok, string $mensagem, array $extra = [], int $status = 200): void
{
    http_response_code($status);
    echo json_encode(array_merge(['ok' => $ok, 'mensagem' => $mensagem], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

/* Lista FIXA: tipo do usuário => [tabela de ligação, coluna da pessoa, coluna do id da ligação].
   Os nomes de tabela/coluna vêm só daqui, nunca de dados digitados. */
$tabelas = [
    'funcionario'   => ['chama_funcionario_ords',   'id_funcionario',   'id_chama_funcionario_ords'],
    'administrador' => ['chama_administrador_ords', 'id_administrador', 'id_chama_administrador_ords'],
    'gerente'       => ['chama_gerente_ords',       'id_gerente',       'id_chama_gerente_ords'],
];

/* 1) Só aceita POST */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(false, 'Método não permitido.', [], 405);
}

/* 2) Mesmo token CSRF das outras ações */
$tokenSessao  = $_SESSION['csrf_token'] ?? '';
$tokenEnviado = $_POST['csrf_token'] ?? '';
if ($tokenSessao === '' || !hash_equals($tokenSessao, $tokenEnviado)) {
    responder(false, 'Sessão expirada. Recarregue a página e tente novamente.', [], 403);
}

/* 3) Quem é o usuário logado */
$tipo      = $_SESSION['usuario_tipo'] ?? '';
$idUsuario = (int) ($_SESSION['usuario_id'] ?? 0);

if (!is_string($tipo) || !isset($tabelas[$tipo]) || $idUsuario <= 0) {
    responder(false, 'Faça login novamente.', [], 401);
}

[$tabela, $colPessoa, $colId] = $tabelas[$tipo];

/* Quantas notificações ainda não foram vistas (ordens inativas não contam) */
function contarNaoVistas(PDO $pdo, string $tabela, string $colPessoa, int $idUsuario): int
{
    $q = $pdo->prepare(
        "SELECT COUNT(*)
           FROM $tabela c
     INNER JOIN `ordem_de_serviço` o ON o.id_ords = c.id_ords
          WHERE c.$colPessoa = :id
            AND c.visto_notificacao = 0
            AND o.ativo_ords = 1"
    );
    $q->execute([':id' => $idUsuario]);
    return (int) $q->fetchColumn();
}

$acao = $_POST['acao'] ?? '';

try {
    /* ---------- marcar como vista ---------- */
    if ($acao === 'visto') {
        $idNotificacao = filter_var($_POST['id_notificacao'] ?? '', FILTER_VALIDATE_INT);
        if (!$idNotificacao) {
            responder(false, 'Notificação inválida.', [], 422);
        }

        // o "AND coluna da pessoa = usuário" impede marcar a notificação de outra pessoa
        $up = $pdo->prepare(
            "UPDATE $tabela
                SET visto_notificacao = 1,
                    data_visto_notificacao = NOW()
              WHERE $colId = :n
                AND $colPessoa = :id
                AND visto_notificacao = 0"
        );
        $up->execute([':n' => $idNotificacao, ':id' => $idUsuario]);

        // já vista antes ou de outra pessoa: não é erro, só devolve a contagem atual
        responder(true, 'OK', ['nao_vistas' => contarNaoVistas($pdo, $tabela, $colPessoa, $idUsuario)]);
    }

    /* ---------- listar ---------- */
    if ($acao === 'listar') {
        $q = $pdo->prepare(
            "SELECT c.$colId             AS id_notificacao,
                    c.visto_notificacao  AS visto,
                    o.id_ords            AS id_ordem,
                    o.datetime_ords      AS data,
                    o.urgencia_ords      AS urgencia,
                    o.nomeresponsavel_ords AS responsavel,
                    mt.tipo_manutencao   AS manutencao,
                    mt.descricao_manutencao AS descricao,
                    (SELECT GROUP_CONCAT(mq.nome_maquina ORDER BY mq.nome_maquina SEPARATOR ', ')
                       FROM recebe_maquina_ords r
                 INNER JOIN maquina mq ON mq.id_maquina = r.id_maquina
                      WHERE r.id_ords = o.id_ords) AS maquinas
               FROM $tabela c
         INNER JOIN `ordem_de_serviço` o ON o.id_ords = c.id_ords
          LEFT JOIN manutencao mt ON mt.id_manutencao = o.`id_manutenção`
              WHERE c.$colPessoa = :id
                AND o.ativo_ords = 1
           ORDER BY o.datetime_ords DESC, o.id_ords DESC
              LIMIT 50"
        );
        $q->execute([':id' => $idUsuario]);

        $lista = [];
        foreach ($q->fetchAll() as $n) {
            /* O campo "Observações" do formulário de nova ordem é gravado junto do problema em
               manutencao.descricao_manutencao, no formato "Problema — Observações".
               Separa na primeira " — " para mostrar cada um no seu lugar. */
            $problema     = (string) ($n['descricao'] ?? '');
            $observacoes  = '';
            $separador    = mb_strpos($problema, ' — ');
            if ($separador !== false) {
                $observacoes = trim(mb_substr($problema, $separador + 3));
                $problema    = trim(mb_substr($problema, 0, $separador));
            }

            $lista[] = [
                'id_notificacao' => (int) $n['id_notificacao'],
                'visto'          => (int) $n['visto'] === 1,
                'id_ordem'       => (int) $n['id_ordem'],
                'data'           => $n['data'],
                'urgencia'       => $n['urgencia'],
                'responsavel'    => $n['responsavel'],
                'manutencao'     => $n['manutencao'],
                'problema'       => $problema,
                'observacoes'    => $observacoes,
                'maquinas'       => $n['maquinas'] ?? '',
            ];
        }

        responder(true, 'OK', [
            'notificacoes' => $lista,
            'nao_vistas'   => contarNaoVistas($pdo, $tabela, $colPessoa, $idUsuario),
        ]);
    }

    responder(false, 'Ação inválida.', [], 422);

} catch (PDOException $e) {
    error_log('Erro nas notificações: ' . $e->getMessage());
    responder(false, 'Erro ao consultar o banco de dados.', [], 500);
}
