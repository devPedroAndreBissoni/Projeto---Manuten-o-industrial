<?php
require_once 'validador.php';
require_once 'conexao.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Token de segurança (CSRF) usado pelos formulários (ex.: "Minha conta")
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

/* Nome de quem está logado (mostrado no topo). Mesma lógica do index.php.
   A sessão (usuario_id / usuario_tipo) é gravada pelo login; o bloco temporário que
   simula o login continua só no index.php e deve ser apagado de lá quando o login existir.
   Os nomes de tabela/coluna vêm desta lista fixa, nunca de dados digitados. */
require_once __DIR__ . '/resolver_usuario.php';
resolverUsuarioSessao($pdo); // garante usuario_id/usuario_tipo na sessão

$tabelasUsuario = [
    'funcionario'   => ['funcionario',   'nome_funcionario',   'id_funcionario'],
    'administrador' => ['administrador', 'nome_administrador', 'id_administrador'],
    'gerente'       => ['gerente',       'nome_gerente',       'id_gerente'],
];
$nomeUsuario = $_SESSION['nome'] ?? 'Usuário'; // reserva: nome gravado pelo login
$tipoUsuario = $_SESSION['usuario_tipo'] ?? '';
if (isset($tabelasUsuario[$tipoUsuario])) {
    [$tabU, $colNome, $colId] = $tabelasUsuario[$tipoUsuario];
    $stU = $pdo->prepare("SELECT $colNome FROM $tabU WHERE $colId = :id AND ativo_$tabU = 1");
    $stU->execute([':id' => (int) ($_SESSION['usuario_id'] ?? 0)]);
    $nomeUsuario = $stU->fetchColumn() ?: $nomeUsuario;
}

/* Também traz o id e a categoria (usados pelos botões de ação e pelo filtro) e só lista
   os produtos ativos. Inativos continuam no banco, só não aparecem aqui.
   Os apelidos (producao, estoque) são os nomes usados na tabela lá embaixo. */
$sql = "SELECT p.id_produto       AS id,
               p.nome_produto     AS nome,
               p.data_producao    AS producao,
               p.estoque_produto  AS estoque,
               p.id_categoria     AS id_categoria,
               c.tipo_categoria   AS categoria
        FROM produto p
        INNER JOIN categoria c ON c.id_categoria = p.id_categoria
        WHERE p.ativo_produto = 1
        ORDER BY p.nome_produto";

$produtos = $pdo->query($sql)->fetchAll();

/* Opções do filtro de categoria vêm do banco */
$categorias = $pdo->query("SELECT id_categoria, tipo_categoria FROM categoria WHERE ativo_categoria = 1 ORDER BY tipo_categoria")->fetchAll();

$paginaAtual = basename($_SERVER['SCRIPT_NAME']); // para marcar o item ativo do menu

$menu = [ //array do menu (igual ao do index.php)
    [
        "nome" => 'Funcionários',
        "arquivo" => 'index.php',
        "icone" => "img/pessoas.svg"
    ],
    [
        "nome" => 'Produtos',
        "arquivo" => 'produtos.php',
        "icone" => "img/caixa.svg"
    ],
    [
        "nome" => 'Máq. e Equip.',
        "arquivo" => '../dashboard/maquinas.php',
        "icone" => "img/maquinas.svg"
    ],
    [
        "nome" => 'Ordens de Serviço',
        "arquivo" => 'ordens.php',
        "icone" => "img/maleta.svg"
    ],
    [
        "nome" => "Histórico",
        "arquivo" => 'historico.php',
        "icone" => "img/historico.svg"
    ],
    [
        "nome" => "Ajuda",
        "arquivo" => 'ajuda.php',
        "icone" => "img/ajuda.svg",
        "rodape" => true 
    ], 
];

?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produtos</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/png" sizes="32x32" href="img/favicon-32x32.png">
    <link rel="manifest" href="/site.webmanifest">
</head>
<body>
<div class="page">
            <!--Topo-->
        <header class="topbar">
            <div class = "brand"> <!--classe da logo-->
                <img src="img/kidzy-logo.svg" alt="Kidzy Brinquedos" title="Logomarca" class="logo">
                <h1>KIDZY Brinquedos</h1>
            </div>

            <div class="topbar-right">
                <div class="user">
                    <span class="avatar"></span>
                    <span><strong><?= htmlspecialchars($nomeUsuario) ?></strong></span>
                </div>

                <button class="btn-login" type="button" data-action="login" title="Login"> <!--Ícone do login/Usuário-->
                    <span class="icon-circle" aria-hidden="true">
                        <span class="icon-user"></span>
                    </span>
                </button>

                <!--Sino de notificações (js/notificacoes.js)-->
                <div class="notif" id="notif" data-url="notificacoes.php">
                    <input type="hidden" id="notif-csrf" value="<?= htmlspecialchars($csrf) ?>">

                    <button type="button" class="icon-btn" id="btn-notificacoes" aria-label="Notificações" title="Notificações"
                            aria-haspopup="true" aria-expanded="false" aria-controls="notif-painel">
                        <img src="img/sino.svg" alt="">
                        <span class="notif-badge" id="notif-badge" hidden>0</span>
                    </button>

                    <div class="notif-painel" id="notif-painel" hidden>
                        <div class="notif-topo">Notificações</div>
                        <ul class="notif-lista" id="notif-lista"></ul>
                    </div>
                </div>

                <button type="button" class="icon-btn" id="btn-conta" aria-label="Configurações da conta" title="Configurações">
                    <img src="img/engrenagem.svg" alt="Config">
                </button>
            </div>
        </header>

    <!--Corpo-->
    <div class="body">
    <nav class="sidebar">
    <?php foreach ($menu as $item): ?> <!--Parte que faz o menu ser verificado como ativo-->
        <?php $ativo = (basename($item['arquivo']) === $paginaAtual) ? 'active' : ''; ?>
        <a href="<?= htmlspecialchars($item['arquivo']) ?>"
           class="side-item <?= $ativo ?> <?= !empty($item['rodape']) ? 'side-rodape' : '' ?>"
           <?= $ativo ? 'aria-current="page"' : '' ?>>
            <img src="<?= htmlspecialchars($item['icone']) ?>" alt="">
            <span><?= htmlspecialchars($item['nome']) ?></span>
        </a>
    <?php endforeach; ?>
    </nav>
        <main class ="content">
            <div class="content-head">
                <h1>Produtos</h1>
                <button type="button" class="btn-primary" id="btn-novo" title="Novo produto">
                    <span class = "icon-plus">
                        <img src="img/plus.svg" alt="+" class="plus">
                    </span>
                    <span>Novo Registro</span>
                </button>
            </div>

        <!--Filtros (js/filtros-lista.js)-->
            <form class="filters" method="get">
                <label class="search">
                    <img src="img/lupa.svg" alt="lupa" class="lupa">
                    <input type="text" id="filtro-nome" placeholder="Buscar por Nome..." autocomplete="off" aria-label="Buscar por nome">
                </label>

                <label class="field"> Categoria:
                    <select name="categoria" id="filtro-categoria" data-filtro="categoria">
                        <option value="">Todas</option>
                        <?php foreach ($categorias as $c): ?>
                        <option value="<?= (int) $c['id_categoria'] ?>"><?= htmlspecialchars($c['tipo_categoria']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </form>

        <!--Tabela-->
            <div class="table-card">
                <table>
                    <thead>
                        <tr><th>Nome</th><th>Data de produção</th><th>Estoque</th><th class="center">Ações</th></tr>
                    </thead>
                    <tbody>
                        <tr id="sem-resultados" hidden>
                            <td colspan="4" class="center">Nenhum registro encontrado.</td>
                        </tr>
                        <?php foreach ($produtos as $p): ?>
                        <tr data-filtravel
                            data-categoria="<?= (int) $p['id_categoria'] ?>">
                            <td class="col-nome"><?= htmlspecialchars($p['nome']) ?></td>
                            <td class="col-producao"><?= $p['producao'] ? htmlspecialchars(date('d/m/Y', strtotime($p['producao']))) : '-' ?></td>
                            <td class="col-estoque"><?= htmlspecialchars((string) ($p['estoque'] ?? '-')) ?></td>
                            <td class="actions">
                                <button type="button" class="btn-editar" aria-label="Editar" title="Editar"
                                    data-id="<?= (int) $p['id'] ?>"
                                    data-nome="<?= htmlspecialchars($p['nome']) ?>"
                                    data-categoria="<?= (int) $p['id_categoria'] ?>"
                                    data-estoque="<?= htmlspecialchars((string) $p['estoque']) ?>"
                                    data-producao="<?= htmlspecialchars((string) $p['producao']) ?>">
                                    <img src="img/editar.svg" alt="editar" class="edit">
                                </button>

                                <button type="button" class="btn-detalhes-produto" 
                                    data-id="<?= (int) $p['id'] ?>" aria-label="Detalhes" title="Detalhes">
                                        <img src="img/listar.svg" alt="detalhes" class="listar">
                                </button>

                                <button type="button" class="btn-historico" aria-label="Histórico" title="Histórico"
                                    data-id="<?= (int) $p['id'] ?>">
                                    <img src="img/relogio.svg" alt="relogio" class="relogio">
                                </button>

                                <!--Inativar = exclusão lógica (ativo = 0). Os dados continuam no banco-->
                                <button type="button" class="btn-inativar" aria-label="Inativar" title="Inativar"
                                    data-id="<?= (int) $p['id'] ?>"
                                    data-tipo="produto"
                                    data-nome="<?= htmlspecialchars($p['nome']) ?>">
                                    <img src="img/lixo.svg" alt="desativar" class="inativar">
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</div>

<!--Modal de confirmação para inativar (js/inativar.js)-->
<div class="modal" id="modal-inativar" role="dialog" aria-modal="true" aria-labelledby="inativar-titulo" hidden>
    <div class="modal-card pequeno">
        <div class="modal-head">
            <h2 id="inativar-titulo">Inativar Registro</h2>
            <button type="button" class="modal-close" data-fechar aria-label="Fechar">&times;</button>
        </div>

        <div class="modal-body">
            <input type="hidden" id="inativar-csrf" value="<?= htmlspecialchars($csrf) ?>">

            <p class="modal-erro" id="inativar-erro" role="alert" hidden></p>

            <p class="confirmar-texto">
                Deseja inativar <strong id="inativar-nome"></strong>?
            </p>
            <p class="confirmar-aviso">
                O registro deixará de aparecer na lista, mas todos os dados dele continuam guardados no banco.
            </p>
        </div>

        <div class="modal-foot">
            <button type="button" class="btn-secondary" data-fechar>Cancelar</button>
            <button type="button" class="btn-primary" id="inativar-confirmar">Inativar</button>
        </div>
    </div>
</div>

<!--Modal "Minha conta" (engrenagem) - igual ao do index.php, usado pelo js/conta.js-->
<div class="modal" id="modal-conta" role="dialog" aria-modal="true" aria-labelledby="conta-titulo" hidden>
    <div class="modal-card largo">
        <div class="modal-head">
            <h2 id="conta-titulo">Minha conta</h2>
            <button type="button" class="modal-close" data-fechar aria-label="Fechar">&times;</button>
        </div>

        <div class="modal-body">
            <p class="detalhes-carregando" id="conta-carregando">Carregando...</p>
            <p class="modal-erro" id="conta-erro" role="alert" hidden></p>

            <div id="conta-conteudo" class="detalhes-conteudo" hidden>
                <div class="detalhes-topo">
                    <h3 class="detalhes-nome" id="conta-nome"></h3>
                    <span id="conta-status" class="badge"></span>
                </div>

                <dl class="detalhes-grid" id="conta-grid"></dl>

                <!--Alterar e-mail e telefone-->
                <section class="detalhes-secao">
                    <h3>Alterar contato</h3>
                    <form id="form-conta-dados" class="conta-form" autocomplete="off">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                        <input type="hidden" name="acao" value="salvar">

                        <p class="modal-erro" id="conta-dados-erro" role="alert" hidden></p>

                        <div class="linha-2">
                            <label class="field"> E-mail:
                                <input type="email" name="email" required maxlength="100">
                            </label>
                            <label class="field"> Telefone:
                                <input type="text" name="telefone" required inputmode="tel" maxlength="15" placeholder="(41) 99999-0000">
                            </label>
                        </div>

                        <div class="conta-acoes">
                            <button type="submit" class="btn-primary" id="conta-dados-salvar">Salvar dados</button>
                        </div>
                    </form>
                </section>

                <!--Alterar senha-->
                <section class="detalhes-secao">
                    <h3>Alterar senha</h3>
                    <form id="form-conta-senha" class="conta-form" autocomplete="off">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                        <input type="hidden" name="acao" value="senha">

                        <p class="modal-erro" id="conta-senha-erro" role="alert" hidden></p>

                        <label class="field"> Senha atual:
                            <input type="password" name="senha_atual" required maxlength="72" autocomplete="current-password">
                        </label>

                        <div class="linha-2">
                            <label class="field"> Nova senha:
                                <input type="password" name="nova_senha" required minlength="8" maxlength="72" autocomplete="new-password">
                            </label>
                            <label class="field"> Confirmar nova senha:
                                <input type="password" name="confirmar_senha" required minlength="8" maxlength="72" autocomplete="new-password">
                            </label>
                        </div>

                        <label class="check">
                            <input type="checkbox" id="conta-mostrar-senha"> Mostrar senha
                        </label>
                        <p class="campo-dica">A senha deve ter de 8 a 72 caracteres.</p>

                        <div class="conta-acoes">
                            <button type="submit" class="btn-primary" id="conta-senha-salvar">Alterar senha</button>
                        </div>
                    </form>
                </section>
            </div>
        </div>

        <div class="modal-foot">
            <!--Sair: encerra a sessão em sair.php e volta para tela_login/index.php-->
            <form class="form-sair" method="post" action="sair.php">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                <button type="submit" class="btn-primary" id="conta-sair">Sair</button>
            </form>
            <button type="button" class="btn-secondary" data-fechar>Fechar</button>
        </div>
    </div>
</div>

<!--Modal de edição (js/editar_produto.js)-->
<div class="modal" id="modal-editar" role="dialog" aria-modal="true" aria-labelledby="editar-titulo" hidden>
    <div class="modal-card">
        <div class="modal-head">
            <h2 id="editar-titulo">Editar Produto</h2>
            <button type="button" class="modal-close" data-fechar aria-label="Fechar">&times;</button>
        </div>

        <form id="form-editar" autocomplete="off">
            <div class="modal-body">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                <input type="hidden" name="id">

                <p class="modal-erro" id="editar-erro" role="alert" hidden></p>

                <label class="field"> Nome:
                    <input type="text" name="nome" required minlength="3" maxlength="100">
                </label>

                <label class="field"> Categoria:
                    <select name="id_categoria" required>
                        <?php foreach ($categorias as $c): ?>
                        <option value="<?= (int) $c['id_categoria'] ?>"><?= htmlspecialchars($c['tipo_categoria']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <div class="linha-2">
                    <label class="field"> Estoque:
                        <input type="text" name="estoque" required inputmode="numeric" maxlength="12">
                    </label>

                    <label class="field"> Data de produção:
                        <input type="date" name="data_producao" required min="2000-01-01">
                    </label>
                </div>
            </div>

            <div class="modal-foot">
                <button type="button" class="btn-secondary" data-fechar>Cancelar</button>
                <button type="submit" class="btn-primary" id="editar-salvar">Salvar</button>
            </div>
        </form>
    </div>
</div>

<!--Modal de histórico do produto (js/historico_produto.js)-->
    <div class="modal" id="modal-historico" role="dialog" aria-modal="true" aria-labelledby="historico-titulo" hidden>
    <div class="modal-card largo">
        <div class="modal-head">
            <h2 id="historico-titulo">Histórico do Produto</h2>
            <button type="button" class="modal-close" data-fechar aria-label="Fechar">&times;</button>
        </div>

        <div class="modal-body">
            <input type="hidden" id="historico-csrf" value="<?= htmlspecialchars($csrf) ?>">

            <p class="detalhes-carregando" id="historico-carregando">Carregando...</p>
            <p class="modal-erro" id="historico-erro" role="alert" hidden></p>

            <div id="historico-conteudo" class="detalhes-conteudo" hidden>
                <h3 class="detalhes-nome" id="historico-nome"></h3>

                <section class="detalhes-secao">
                    <h3>Estoque por mês</h3>
                    <div class="historico-grafico" id="historico-grafico"></div>
                </section>
            </div>
        </div>

        <div class="modal-foot">
            <button type="button" class="btn-secondary" data-fechar>Fechar</button>
        </div>
    </div>
</div>

<!--Modal de detalhes do produto (detalhes_produto.js / detalhes_produto.php)-->
<div class="modal" id="modal-detalhes-produto" role="dialog" aria-modal="true" aria-labelledby="prod-detalhes-titulo" hidden>
    <div class="modal-card largo">
        <div class="modal-head">
            <h2 id="prod-detalhes-titulo">Detalhes do Produto</h2>
            <button type="button" class="modal-close" data-fechar aria-label="Fechar">&times;</button>
        </div>

        <div class="modal-body">
            <input type="hidden" id="prod-detalhes-csrf" value="<?= htmlspecialchars($csrf) ?>">

            <p class="detalhes-carregando" id="prod-detalhes-carregando" hidden>Carregando...</p>
            <p class="modal-erro" id="prod-detalhes-erro" role="alert" hidden></p>

            <div id="prod-detalhes-conteudo" class="detalhes-conteudo" hidden>
                <div class="detalhes-topo">
                    <h3 class="detalhes-nome" id="prod-detalhes-nome"></h3>
                    <span id="prod-detalhes-status" class="badge"></span>
                </div>

                <dl class="detalhes-grid" id="prod-detalhes-grid"></dl>

                <section class="detalhes-secao">
                    <h3>Responsáveis</h3>
                    <ul class="detalhes-lista" id="prod-detalhes-resp"></ul>
                </section>
            </div>
        </div>

        <div class="modal-foot">
            <button type="button" class="btn-secondary" data-fechar>Fechar</button>
        </div>
    </div>
</div>

<!--Modal de novo registro (cadastro de produto) - js/novo_produto.js-->
<div class="modal" id="modal-novo" role="dialog" aria-modal="true" aria-labelledby="novo-titulo" hidden>
    <div class="modal-card medio">
        <div class="modal-head">
            <h2 id="novo-titulo">Novo Produto</h2>
            <button type="button" class="modal-close" data-fechar aria-label="Fechar">&times;</button>
        </div>

        <form id="form-novo" autocomplete="off">
            <div class="modal-body">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">

                <p class="modal-erro" id="novo-erro" role="alert" hidden></p>

                <label class="field"> Nome:
                    <input type="text" name="nome" required minlength="3" maxlength="100" placeholder="Ex.: Caixa Plástica 20L">
                </label>

                <label class="field"> Categoria:
                    <select name="id_categoria" required>
                        <option value="" selected disabled>Selecione...</option>
                        <?php foreach ($categorias as $c): ?>
                        <option value="<?= (int) $c['id_categoria'] ?>"><?= htmlspecialchars($c['tipo_categoria']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <div class="linha-2">
                    <label class="field"> Estoque:
                        <input type="text" name="estoque" required inputmode="numeric" maxlength="12" placeholder="0">
                    </label>

                    <label class="field"> Data de produção:
                        <input type="date" name="data_producao" required min="2000-01-01">
                    </label>
                </div>
            </div>

            <div class="modal-foot">
                <button type="button" class="btn-secondary" data-fechar>Cancelar</button>
                <button type="submit" class="btn-primary" id="novo-salvar">Cadastrar</button>
            </div>
        </form>
    </div>
</div>

<script src="https://www.gstatic.com/charts/loader.js"></script>
<script src="js/notificacoes.js"></script>
<script src="js/menu.js"></script>
<script src="js/inativar.js"></script>
<script src="js/conta.js"></script>
<script src="js/filtros-lista.js"></script>
<script src="js/novo_produto.js"></script>
<script src="js/editar_produto.js"></script>
<script src="js/historico_produto.js"></script>
<script src="js/detalhes_produto.js"></script>

</body>
</html>