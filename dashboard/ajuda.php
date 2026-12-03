<?php
require_once 'validador.php';
require_once 'conexao.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Token de segurança (CSRF) usado pelo modal "Minha conta" e pelas notificações
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

require_once __DIR__ . '/resolver_usuario.php';
resolverUsuarioSessao($pdo); // garante usuario_id/usuario_tipo na sessão

/* Nome de quem está logado (mostrado no topo) - mesma lógica do index.php */
$tabelasUsuario = [
    'funcionario'   => ['funcionario',   'nome_funcionario',   'id_funcionario'],
    'administrador' => ['administrador', 'nome_administrador', 'id_administrador'],
    'gerente'       => ['gerente',       'nome_gerente',       'id_gerente'],
];
$nomeUsuario = $_SESSION['nome'] ?? 'Usuário';
$tipoUsuario = $_SESSION['usuario_tipo'] ?? '';
if (isset($tabelasUsuario[$tipoUsuario])) {
    [$tabU, $colNome, $colId] = $tabelasUsuario[$tipoUsuario];
    $stU = $pdo->prepare("SELECT $colNome FROM $tabU WHERE $colId = :id AND ativo_$tabU = 1");
    $stU->execute([':id' => (int) ($_SESSION['usuario_id'] ?? 0)]);
    $nomeUsuario = $stU->fetchColumn() ?: $nomeUsuario;
}

/* Perfil usado para escolher o conteúdo da ajuda.
   Se o tipo vier vazio ou desconhecido, cai no perfil com MENOS permissões (funcionário). */
$perfil = isset($tabelasUsuario[$tipoUsuario]) ? $tipoUsuario : 'funcionario';
$nomesPerfil = [
    'administrador' => 'Administrador',
    'gerente'       => 'Gerente',
    'funcionario'   => 'Funcionário',
];

$paginaAtual = basename($_SERVER['SCRIPT_NAME']);

/* Mesmo menu do index.php + o item Ajuda, que fica no fim da sidebar ("rodape" => true) */
$menu = [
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
        "icone" => "img/ajuda.svg", "rodape" => true
    ],
];

/* ------------------------------------------------------------------
   CONTEÚDO DA AJUDA
   Para mudar um texto, edite aqui. Cada perfil tem: resumo, abas e faq.
   ------------------------------------------------------------------ */

/* Recursos que valem para os 3 perfis */
$recursosGerais = [
    ['Botão de Notificações', 'O sino no topo da tela dá acesso rápido às Ordens de Serviço. Ao clicar nele, as ordens aparecem em uma lista; clique em “Detalhes” para ver todas as informações da manutenção sem sair da tela atual.'],
    ['Minha conta (engrenagem)', 'A engrenagem no topo abre a área da sua conta. Nela você atualiza seu e-mail, seu telefone e sua senha de acesso, e também pode sair do sistema.'],
    ['Ícones de ação', 'Nas listas, o lápis edita o registro, a folha mostra os detalhes completos e a lixeira inativa o item. Dependendo do seu perfil, alguns desses ícones não aparecem.'],
    ['Inativar não apaga', 'Inativar um registro (funcionário, produto, máquina ou ordem de serviço) não apaga os dados. O item só deixa de aparecer na lista principal e continua salvo, disponível na aba Histórico.'],
    ['Esqueceu a senha?', 'Na tela de login existe o botão “Esqueceu a senha”. Clique nele e siga as instruções na tela para recuperar o acesso.'],
];

/* Matriz de permissões: [recurso, administrador, gerente, funcionario] */
$matriz = [
    ['Notificações',           'Ver lista de OS e clicar em Detalhes', 'Ver lista de OS e clicar em Detalhes', 'Ver lista de OS e clicar em Detalhes'],
    ['Funcionários',           'Registrar, editar, visualizar detalhes e inativar', 'Visualizar detalhes e inativar', null],
    ['Produtos',               'Registrar, editar, visualizar, histórico (gráficos) e inativar', null, 'Editar, visualizar detalhes e ver histórico'],
    ['Máquinas e Equipamentos','Registrar, editar, criar OS, visualizar, histórico e inativar', 'Criar OS, visualizar, histórico e inativar', 'Criar OS, visualizar detalhes e ver histórico'],
    ['Ordens de Serviço',      'Adicionar nova OS, visualizar detalhes e inativar', 'Adicionar nova OS, visualizar detalhes e inativar', 'Adicionar nova OS, visualizar detalhes e inativar'],
    ['Histórico',              'Visualizar, editar, ativar inativos e inativar', 'Visualizar, editar, ativar inativos e inativar', 'Apenas visualizar detalhes'],
];
$colunaMatriz = ['administrador' => 1, 'gerente' => 2, 'funcionario' => 3];

/* Conteúdo por perfil */
$ajudaPerfil = [

    'administrador' => [
        'resumo' => 'Controle total sobre funcionários, produtos, máquinas, ordens de serviço, notificações, histórico e configurações.',
        'abas' => [
            ['Funcionários',
                'Nome, Cargo, Setor e Ações.',
                'Filtre os colaboradores pelo nome, pelo setor ou pelo cargo.',
                'Registrar novos funcionários, editar cadastros existentes, visualizar os detalhes completos de cada registro e inativar um funcionário (a pessoa deixa de aparecer na lista principal, mas todos os dados continuam guardados no banco).',
                null],
            ['Produtos',
                'Nome, Data de Produção, Estoque e Ações.',
                'Filtre os produtos pelo nome ou pela categoria.',
                'Registrar novos produtos, editar registros existentes, visualizar os detalhes do produto, consultar o histórico completo com gráficos e inativar produtos.',
                null],
            ['Máquinas e Equipamentos',
                'Código, Equipamento/Modelo, Status e Ações.',
                'Filtre as máquinas pelo nome, pelo modelo ou pelo status.',
                'Registrar novas máquinas, editar registros, adicionar uma Ordem de Serviço diretamente para o equipamento, visualizar detalhes, acompanhar o histórico da máquina com gráficos e inativar registros.',
                null],
            ['Ordens de Serviço (OS)',
                'Máquina, Tipo de Manutenção (Preditiva, Corretiva e Preventiva), Urgência (Baixa, Média e Alta), Data de Abertura e Ações.',
                'Filtre as ordens pelo nome, pelo tipo de manutenção ou pelo nível de urgência.',
                'Adicionar uma nova Ordem de Serviço, visualizar os detalhes da ordem e inativar ordens encerradas ou canceladas.',
                null],
            ['Histórico',
                'Nome, Cargo/Modelo/Tipo, Status (Ativo e Inativo) e Ações.',
                'Filtre os registros pelo nome, pelo tipo de registro ou pelo status.',
                'Visualizar detalhes do registro, editar informações, inativar itens ativos e ativar novamente registros que estejam inativos.',
                null],
        ],
        'faq' => [
            ['Esqueci minha senha ou algum usuário esqueceu a senha. Como recuperar?',
                'Na própria tela de login existe o botão “Esqueceu a senha” para iniciar a recuperação de acesso. Se o usuário ainda tiver dificuldades, você também pode auxiliá-lo pela aba Funcionários.'],
            ['Para que serve o botão de Notificação no painel?',
                'Ele oferece acesso rápido às Ordens de Serviço. Ao clicar no botão de notificação, as OS aparecem listadas e basta clicar em “Detalhes” para visualizar as informações completas sem precisar sair da tela atual.'],
            ['Se eu inativar um funcionário, máquina ou produto, perco as informações cadastradas?',
                'Não. O sistema realiza inativação lógica: o item sai da listagem principal, mas todos os dados continuam armazenados no banco de dados e podem ser consultados ou reativados na aba Histórico.'],
            ['Como faço para reativar um registro que foi inativado por engano?',
                'Acesse a aba Histórico, filtre pelo status Inativo para localizar o item rapidamente e clique na ação de Ativar.'],
            ['Como atualizo meu e-mail, telefone ou senha de acesso?',
                'Clique na engrenagem no topo da tela (Minha conta) e salve as alterações desejadas diretamente no seu perfil.'],
        ],
    ],

    'gerente' => [
        'resumo' => 'O painel do Gerente concentra-se na equipe, nas máquinas, nas ordens de serviço e no histórico geral. Este perfil não possui acesso à aba Produtos, e o cadastro de novos funcionários ou novas máquinas é exclusivo do Administrador.',
        'abas' => [
            ['Funcionários',
                'Nome, Cargo, Setor e Ações.',
                'Filtre os colaboradores pelo nome, pelo setor ou pelo cargo.',
                'Visualizar os detalhes completos de cada registro e inativar funcionários.',
                'Não é possível adicionar novos funcionários nem editar cadastros existentes.'],
            ['Máquinas e Equipamentos',
                'Código, Equipamento/Modelo, Status e Ações.',
                'Filtre as máquinas pelo nome, pelo modelo ou pelo status.',
                'Adicionar uma Ordem de Serviço diretamente para o equipamento, visualizar detalhes, consultar o histórico da máquina com gráficos e inativar registros.',
                'Não é possível adicionar novas máquinas nem editar os dados cadastrais dos equipamentos.'],
            ['Ordens de Serviço (OS)',
                'Máquina, Tipo de Manutenção (Preditiva, Corretiva e Preventiva), Urgência (Baixa, Média e Alta), Data de Abertura e Ações.',
                'Filtre as ordens pelo nome, pelo tipo de manutenção ou pelo nível de urgência.',
                'Adicionar uma nova Ordem de Serviço, visualizar detalhes e inativar ordens.',
                null],
            ['Histórico',
                'Nome, Cargo/Modelo/Tipo, Status (Ativo e Inativo) e Ações.',
                'Filtre os registros pelo nome, pelo tipo de registro ou pelo status.',
                'Visualizar detalhes, editar registros, inativar itens ativos e ativar novamente registros que estejam inativos.',
                null],
        ],
        'faq' => [
            ['Esqueci minha senha de login. Como recupero o acesso?',
                'Na tela de login, clique no botão “Esqueceu a senha” e siga os passos indicados para recuperar seu acesso. Caso encontre algum problema, procure um Administrador.'],
            ['Como funciona o botão de Notificação?',
                'Ao clicar no botão de notificação, o sistema mostra as Ordens de Serviço registradas. Você pode clicar em “Detalhes” em qualquer OS listada para visualizar melhor as informações da manutenção.'],
            ['Por que a aba Produtos não aparece no meu menu?',
                'A gestão de produtos é direcionada aos perfis de Administrador e Funcionário. O painel do Gerente é focado no acompanhamento da equipe, máquinas, ordens de serviço e histórico.'],
            ['Preciso cadastrar um novo funcionário ou uma nova máquina. Como proceder?',
                'As ações de inclusão e edição de funcionários e máquinas são exclusivas do Administrador. Solicite o novo cadastro diretamente a um Administrador do sistema.'],
            ['Inativei uma máquina ou um funcionário sem querer. Consigo reverter?',
                'Sim. Acesse a aba Histórico, filtre pelos registros com status Inativo, localize o item e clique na opção para Ativar.'],
        ],
    ],

    'funcionario' => [
        'resumo' => 'O painel do Funcionário atende operadores de chão de fábrica e técnicos de manutenção no dia a dia operacional. Este perfil não possui acesso à aba Funcionários, e não permite cadastrar novos itens ou inativar máquinas e produtos.',
        'abas' => [
            ['Produtos',
                'Nome, Data de Produção, Estoque e Ações.',
                'Filtre os produtos pelo nome ou pela categoria.',
                'Editar registros existentes, visualizar os detalhes do produto e consultar o histórico do registro com gráficos.',
                'Não é possível cadastrar novos produtos nem inativar produtos existentes.'],
            ['Máquinas e Equipamentos',
                'Código, Equipamento/Modelo, Status e Ações.',
                'Filtre as máquinas pelo nome, pelo modelo ou pelo status.',
                'Criar uma Ordem de Serviço diretamente para o equipamento, visualizar os detalhes do registro e consultar o histórico da máquina com gráficos.',
                'Não é possível adicionar novas máquinas, editar registros nem inativar equipamentos.'],
            ['Ordens de Serviço (OS)',
                'Máquina, Tipo de Manutenção (Preditiva, Corretiva e Preventiva), Urgência (Baixa, Média e Alta), Data de Abertura e Ações.',
                'Filtre as ordens pelo nome, pelo tipo de manutenção ou pelo nível de urgência.',
                'Adicionar uma nova Ordem de Serviço, visualizar os detalhes da ordem e inativar ordens.',
                null],
            ['Histórico',
                'Nome, Cargo/Modelo/Tipo, Status (Ativo e Inativo) e Ações.',
                'Filtre os registros pelo nome, pelo tipo de registro ou pelo status.',
                'Apenas visualizar os detalhes dos registros para consulta.',
                'Não é possível editar, ativar ou inativar itens pelo histórico.'],
        ],
        'faq' => [
            ['Esqueci minha senha de acesso. O que devo fazer?',
                'Na tela de login, clique no botão “Esqueceu a senha” e siga as orientações para recuperar sua senha. Se ainda não conseguir entrar, peça ajuda a um Administrador.'],
            ['O que aparece quando eu clico no botão de Notificação?',
                'Ao clicar no botão de notificação, o sistema exibe as Ordens de Serviço. Você pode clicar em “Detalhes” em qualquer uma delas para ver melhor todas as informações da manutenção.'],
            ['Qual tipo de manutenção devo selecionar ao abrir uma Ordem de Serviço?',
                'Selecione Preventiva para manutenções agendadas antes da falha, Corretiva quando a máquina já quebrou ou apresentou defeito, e Preditiva quando houver sinais de desgaste monitorados que indiquem necessidade de intervenção.'],
            ['Como definir o nível de urgência da Ordem de Serviço?',
                'Escolha Baixa quando não afeta a produção, Média quando reduz o desempenho da máquina e exige atenção em breve, e Alta quando o equipamento está parado ou há risco imediato de parada crítica.'],
            ['Por que não consigo cadastrar um produto novo ou inativar uma máquina?',
                'Essas operações são restritas a níveis superiores de permissão para manter o controle dos cadastros da fábrica. Caso precise adicionar ou inativar algum item, solicite a um Gerente ou Administrador.'],
        ],
    ],
];

$ajuda = $ajudaPerfil[$perfil];
$colVoce = $colunaMatriz[$perfil];

function h($t) { return htmlspecialchars((string) $t, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajuda - Dashboard</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/png" sizes="32x32" href="img/favicon-32x32.png">
    <link rel="manifest" href="/site.webmanifest">
</head>
<body>
<div class="page">
    <!--Topo (igual ao das outras telas)-->
    <header class="topbar">
        <div class="brand">
            <img src="img/kidzy-logo.svg" alt="Kidzy Brinquedos" title="Logomarca" class="logo">
            <h1>KIDZY Brinquedos</h1>
        </div>

        <div class="topbar-right">
            <div class="user" title="usuario">
                <span class="avatar"></span>
                <span><strong><?= h($nomeUsuario) ?></strong></span>
            </div>

            <button class="btn-login" type="button" data-action="login" title="Login">
                <span class="icon-circle" aria-hidden="true">
                    <span class="icon-user"></span>
                </span>
            </button>

            <!--Sino de notificações (js/notificacoes.js)-->
            <div class="notif" id="notif" data-url="notificacoes.php">
                <input type="hidden" id="notif-csrf" value="<?= h($csrf) ?>">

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

            <button type="button" class="icon-btn" id="btn-conta" aria-label="Configurações da conta" title="configurações">
                <img src="img/engrenagem.svg" alt="Config">
            </button>
        </div>
    </header>

    <!--Corpo-->
    <div class="body">
        <nav class="sidebar">
        <?php foreach ($menu as $item): ?>
            <?php $ativo = ($item['arquivo'] === $paginaAtual) ? 'active' : ''; ?>
            <a href="<?= h($item['arquivo']) ?>"
               class="side-item <?= $ativo ?> <?= !empty($item['rodape']) ? 'side-rodape' : '' ?>"
               <?= $ativo ? 'aria-current="page"' : '' ?>>
                <img src="<?= h($item['icone']) ?>" alt="">
                <span><?= h($item['nome']) ?></span>
            </a>
        <?php endforeach; ?>
        </nav>

        <main class="content">
            <div class="content-head">
                <h1>Ajuda</h1>
                <span class="badge badge-ativo ajuda-perfil" title="Conteúdo exibido de acordo com o seu perfil">
                    Perfil: <?= h($nomesPerfil[$perfil]) ?>
                </span>
            </div>

            <!--Busca na ajuda (js/ajuda.js)-->
            <div class="filters ajuda-busca">
                <label class="search">
                    <img src="img/lupa.svg" alt="lupa" class="lupa">
                    <input type="text" id="ajuda-busca" placeholder="Buscar na ajuda... (ex.: inativar, senha, OS)"
                           autocomplete="off" aria-label="Buscar na ajuda">
                </label>
            </div>

            <p class="ajuda-resumo"><?= h($ajuda['resumo']) ?></p>

            <p class="ajuda-vazio" id="ajuda-vazio" role="status" hidden>
                Nada encontrado. Tente outra palavra, por exemplo “senha”, “OS” ou “inativar”.
            </p>

            <!--Recursos gerais-->
            <section class="ajuda-secao">
                <h2>Recursos gerais</h2>
                <div class="ajuda-grid">
                    <?php foreach ($recursosGerais as [$titulo, $texto]): ?>
                    <article class="ajuda-card ajuda-item">
                        <h3><?= h($titulo) ?></h3>
                        <p><?= h($texto) ?></p>
                    </article>
                    <?php endforeach; ?>
                </div>
            </section>

            <!--Permissões: só a coluna do perfil logado vai para o HTML-->
            <section class="ajuda-secao">
                <h2>Suas permissões</h2>
                <div class="table-card ajuda-matriz ajuda-item">
                    <table class="tabela-permissoes">
                        <thead>
                            <tr>
                                <th>Aba / Recurso</th>
                                <th>O que você pode fazer</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($matriz as $linha): ?>
                            <?php if ($linha[$colVoce] === null) continue; /*sem acesso: a linha nem aparece*/ ?>
                            <tr>
                                <td><strong><?= h($linha[0]) ?></strong></td>
                                <td><?= h($linha[$colVoce]) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!--Funcionalidades por aba (só as do perfil logado)-->
            <section class="ajuda-secao">
                <h2>Funcionalidades por aba</h2>
                <div class="ajuda-grid">
                    <?php foreach ($ajuda['abas'] as [$nome, $aparece, $pesquisar, $pode, $restricoes]): ?>
                    <article class="ajuda-card ajuda-item">
                        <h3><?= h($nome) ?></h3>
                        <dl>
                            <dt>O que aparece na tela</dt>
                            <dd><?= h($aparece) ?></dd>
                            <dt>Como pesquisar</dt>
                            <dd><?= h($pesquisar) ?></dd>
                            <dt>O que você pode fazer</dt>
                            <dd><?= h($pode) ?></dd>
                            <?php if ($restricoes): ?>
                            <dt>Restrições deste perfil</dt>
                            <dd><?= h($restricoes) ?></dd>
                            <?php endif; ?>
                        </dl>
                    </article>
                    <?php endforeach; ?>
                </div>
            </section>

            <!--Perguntas frequentes-->
            <section class="ajuda-secao">
                <h2>Perguntas frequentes</h2>
                <div class="ajuda-faq">
                    <?php foreach ($ajuda['faq'] as [$pergunta, $resposta]): ?>
                    <details class="ajuda-item">
                        <summary><?= h($pergunta) ?></summary>
                        <p class="ajuda-resp"><?= h($resposta) ?></p>
                    </details>
                    <?php endforeach; ?>
                </div>
            </section>
        </main>
    </div>
</div>

<!--Modal "Minha conta" (engrenagem) - igual ao do index.php, usado por js/conta.js-->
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

                <section class="detalhes-secao">
                    <h3>Alterar contato</h3>
                    <form id="form-conta-dados" class="conta-form" autocomplete="off">
                        <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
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

                <section class="detalhes-secao">
                    <h3>Alterar senha</h3>
                    <form id="form-conta-senha" class="conta-form" autocomplete="off">
                        <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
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
            <form class="form-sair" method="post" action="sair.php">
                <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                <button type="submit" class="btn-primary" id="conta-sair">Sair</button>
            </form>
            <button type="button" class="btn-secondary" data-fechar>Fechar</button>
        </div>
    </div>
</div>

<script src="js/menu.js"></script>
<script src="js/notificacoes.js"></script>
<script src="js/conta.js"></script>
<script src="js/ajuda.js"></script>
</body>
</html>
