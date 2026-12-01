/*
 * notificacoes.js
 * Sino de notificações do dashboard:
 *  - contador (bolinha) com quantas ordens marcadas para o usuário ainda não foram vistas
 *  - ao clicar no sino, abre a lista (mais nova em cima); só aparece o nome da máquina e a data
 *  - botão "Detalhes" abre as especificações da ordem e, na primeira vez, marca como vista
 *    (salvo no banco: não volta a aparecer como nova depois)
 *  - não vista = fundo destacado + selo "Nova" (não depende só de cor)
 *  - tudo montado com textContent (seguro contra HTML injetado)
 */
(function () {
    const raiz   = document.getElementById('notif');
    const botao  = document.getElementById('btn-notificacoes');
    const painel = document.getElementById('notif-painel');
    const lista  = document.getElementById('notif-lista');
    const badge  = document.getElementById('notif-badge');
    const csrfEl = document.getElementById('notif-csrf');
    if (!raiz || !botao || !painel || !lista || !badge || !csrfEl) return;

    const URL_API = raiz.dataset.url || 'notificacoes.php';
    const csrf = csrfEl.value;
    const INTERVALO_MS = 60000; // atualiza sozinho a cada 1 minuto

    let carregando = false;

    /* ---------- utilidades ---------- */

    function formatarData(v) {
        if (!v) return '-';
        const d = new Date(String(v).replace(' ', 'T'));
        return isNaN(d) ? v : d.toLocaleString('pt-BR', { dateStyle: 'short', timeStyle: 'short' });
    }

    async function chamar(dados) {
        const fd = new FormData();
        fd.append('csrf_token', csrf);
        Object.keys(dados).forEach(k => fd.append(k, dados[k]));
        const resp = await fetch(URL_API, {
            method: 'POST',
            body: fd,
            headers: { 'Accept': 'application/json' }
        });
        return resp.json();
    }

    function atualizarBadge(qtd) {
        qtd = Number(qtd) || 0;
        badge.hidden = qtd <= 0;
        badge.textContent = qtd > 99 ? '99+' : String(qtd);
        botao.setAttribute('aria-label', qtd > 0
            ? 'Notificações (' + qtd + (qtd === 1 ? ' nova)' : ' novas)')
            : 'Notificações');
    }

    /* ---------- montagem da lista ---------- */

    function linhaDetalhe(dl, rotulo, valor) {
        if (valor === null || valor === undefined || valor === '') return;
        const dt = document.createElement('dt');
        dt.textContent = rotulo;
        const dd = document.createElement('dd');
        dd.textContent = valor;
        dl.append(dt, dd);
    }

    function montarItem(n) {
        const li = document.createElement('li');
        li.className = 'notif-item' + (n.visto ? '' : ' nao-vista');

        const topo = document.createElement('div');
        topo.className = 'notif-item-topo';

        const textos = document.createElement('div');
        textos.className = 'notif-item-textos';

        const titulo = document.createElement('strong');
        titulo.className = 'notif-item-titulo';
        titulo.textContent = n.maquinas || 'Ordem de serviço #' + n.id_ordem;

        const data = document.createElement('span');
        data.className = 'notif-item-data';
        data.textContent = formatarData(n.data);

        textos.append(titulo, data);

        const novo = document.createElement('span');
        novo.className = 'notif-selo-nova';
        novo.textContent = 'Nova';
        novo.hidden = n.visto;

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'notif-detalhes-btn';
        btn.textContent = 'Detalhes';
        btn.setAttribute('aria-expanded', 'false');

        topo.append(textos, novo, btn);

        const det = document.createElement('dl');
        det.className = 'notif-detalhes';
        det.hidden = true;
        linhaDetalhe(det, 'Ordem', '#' + n.id_ordem);
        linhaDetalhe(det, 'Urgência', n.urgencia);
        linhaDetalhe(det, 'Tipo de manutenção', n.manutencao);
        linhaDetalhe(det, 'Problema', n.problema);
        linhaDetalhe(det, 'Observações', n.observacoes);
        linhaDetalhe(det, 'Responsável', n.responsavel);

        btn.addEventListener('click', async () => {
            const abrir = det.hidden;
            det.hidden = !abrir;
            btn.setAttribute('aria-expanded', String(abrir));
            btn.textContent = abrir ? 'Ocultar' : 'Detalhes';

            // primeira vez que abre os detalhes: marca como vista (e salva no banco)
            if (abrir && li.classList.contains('nao-vista')) {
                li.classList.remove('nao-vista');
                novo.hidden = true;
                try {
                    const res = await chamar({ acao: 'visto', id_notificacao: n.id_notificacao });
                    if (res.ok) {
                        atualizarBadge(res.nao_vistas);
                    } else {
                        // não salvou: volta ao estado de "nova" para não enganar o usuário
                        li.classList.add('nao-vista');
                        novo.hidden = false;
                    }
                } catch (e) {
                    li.classList.add('nao-vista');
                    novo.hidden = false;
                }
            }
        });

        li.append(topo, det);
        return li;
    }

    function mostrarVazio(texto) {
        lista.replaceChildren();
        const li = document.createElement('li');
        li.className = 'notif-vazio';
        li.textContent = texto;
        lista.appendChild(li);
    }

    /* ---------- carregar ---------- */

    async function carregar() {
        if (carregando) return;
        carregando = true;
        try {
            const res = await chamar({ acao: 'listar' });
            if (!res.ok) {
                if (!painel.hidden) mostrarVazio(res.mensagem || 'Não foi possível carregar as notificações.');
                return;
            }
            atualizarBadge(res.nao_vistas);

            // não redesenha enquanto a pessoa lê os detalhes de alguma (não perder o que ela abriu)
            const algumAberto = lista.querySelector('.notif-detalhes:not([hidden])');
            if (algumAberto && !painel.hidden) return;

            lista.replaceChildren();
            if (!res.notificacoes.length) {
                mostrarVazio('Nenhuma ordem de serviço marcada para você.');
            } else {
                res.notificacoes.forEach(n => lista.appendChild(montarItem(n)));
            }
        } catch (e) {
            if (!painel.hidden) mostrarVazio('Não foi possível se conectar ao servidor.');
        } finally {
            carregando = false;
        }
    }

    /* ---------- abrir / fechar o painel ---------- */

    function abrirPainel() {
        painel.hidden = false;
        botao.setAttribute('aria-expanded', 'true');
        carregar();
    }

    function fecharPainel() {
        painel.hidden = true;
        botao.setAttribute('aria-expanded', 'false');
    }

    botao.addEventListener('click', () => {
        if (painel.hidden) abrirPainel(); else fecharPainel();
    });

    // clicar fora do sino fecha
    document.addEventListener('click', (e) => {
        if (!painel.hidden && !raiz.contains(e.target)) fecharPainel();
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !painel.hidden) {
            fecharPainel();
            botao.focus();
        }
    });

    /* ---------- início e atualização automática ---------- */

    carregar();
    setInterval(() => {
        if (document.visibilityState === 'visible') carregar();
    }, INTERVALO_MS);
})();
