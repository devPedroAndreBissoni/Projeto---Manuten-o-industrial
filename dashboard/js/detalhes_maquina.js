/*
 * detalhes_maquina.js
 * Modal de detalhes de máquina da tela de Histórico:
 *  - abre ao clicar no botão "Detalhes" (.btn-detalhes-maquina) da linha
 *  - busca os dados em detalhes_maquina.php (fetch)
 *  - monta o conteúdo com textContent (seguro contra HTML injetado)
 */
(function () {
    const modal = document.getElementById('modal-detalhes-maquina');
    const tbody = document.querySelector('.table-card tbody');
    if (!modal || !tbody) return;

    const csrfEl     = document.getElementById('maq-detalhes-csrf');
    const csrf       = csrfEl ? csrfEl.value : '';
    const carregando = document.getElementById('maq-detalhes-carregando');
    const erro       = document.getElementById('maq-detalhes-erro');
    const conteudo   = document.getElementById('maq-detalhes-conteudo');
    const nomeEl     = document.getElementById('maq-detalhes-nome');
    const statusEl   = document.getElementById('maq-detalhes-status');
    const grid       = document.getElementById('maq-detalhes-grid');
    const listaResp  = document.getElementById('maq-detalhes-resp');
    const listaOs    = document.getElementById('maq-detalhes-os');

    const obrigatorios = {
        'maq-detalhes-carregando': carregando, 'maq-detalhes-erro': erro,
        'maq-detalhes-conteudo': conteudo, 'maq-detalhes-nome': nomeEl,
        'maq-detalhes-status': statusEl, 'maq-detalhes-grid': grid,
        'maq-detalhes-resp': listaResp, 'maq-detalhes-os': listaOs
    };
    const faltando = Object.keys(obrigatorios).filter(id => !obrigatorios[id]);
    if (faltando.length) {
        console.error('detalhes_maquina.js: faltam estes ids no HTML do modal:', faltando.join(', '));
        return;
    }

    let gatilho = null;
    let pedido = 0; // evita que uma resposta antiga sobrescreva uma mais nova

    function formatarData(v) {
        if (!v) return '-';
        const d = new Date(String(v).replace(' ', 'T'));
        return isNaN(d) ? v : d.toLocaleString('pt-BR', { dateStyle: 'short', timeStyle: 'short' });
    }

    function campo(rotulo, valor) {
        const dt = document.createElement('dt');
        dt.textContent = rotulo;
        const dd = document.createElement('dd');
        dd.textContent = (valor === null || valor === undefined || valor === '') ? '-' : valor;
        grid.append(dt, dd);
    }

    function itemLista(lista, texto, detalhe) {
        const li = document.createElement('li');
        const a = document.createElement('span');
        a.textContent = texto;
        li.appendChild(a);
        if (detalhe) {
            const b = document.createElement('span');
            b.className = 'detalhes-item-sec';
            b.textContent = detalhe;
            li.appendChild(b);
        }
        lista.appendChild(li);
    }

    function listaVazia(lista, texto) {
        const li = document.createElement('li');
        li.className = 'detalhes-vazio';
        li.textContent = texto;
        lista.appendChild(li);
    }

    function montar(res) {
        const d = res.dados;

        nomeEl.textContent = d.nome;
        statusEl.textContent = d.ativo ? 'Ativo' : 'Inativo';
        statusEl.className = 'badge ' + (d.ativo ? 'badge-ativo' : 'badge-inativo');

        grid.replaceChildren();
        campo('Código', d.id);
        campo('Modelo', d.modelo);
        campo('Funcionamento', d.funcionamento);

        listaResp.replaceChildren();
        if (res.responsaveis.length) {
            res.responsaveis.forEach(r => itemLista(listaResp, r.nome, r.papel));
        } else {
            listaVazia(listaResp, 'Nenhum responsável vinculado.');
        }

        listaOs.replaceChildren();
        if (res.ordens.length) {
            res.ordens.forEach(o => {
                const partes = [formatarData(o.data), 'Urgência: ' + o.urgencia];
                if (o.manutencao) partes.push('Manutenção: ' + o.manutencao);
                itemLista(listaOs, (o.responsavel || '-') + ' · OS #' + o.id, partes.join(' · '));
            });
        } else {
            listaVazia(listaOs, 'Nenhuma ordem de serviço registrada.');
        }
    }

    function estado(modo, mensagem) {
        carregando.hidden = modo !== 'carregando';
        erro.hidden = modo !== 'erro';
        conteudo.hidden = modo !== 'ok';
        if (modo === 'erro') erro.textContent = mensagem;
    }

    async function abrir(botao) {
        gatilho = botao;
        const meuPedido = ++pedido;

        estado('carregando');
        modal.hidden = false;
        document.body.classList.add('modal-aberto');
        modal.querySelector('.modal-close').focus();

        const fd = new FormData();
        fd.append('csrf_token', csrf);
        fd.append('id', botao.dataset.id);

        try {
            const resp = await fetch('detalhes_maquina.php', {
                method: 'POST',
                body: fd,
                headers: { 'Accept': 'application/json' }
            });
            const res = await resp.json();
            if (meuPedido !== pedido) return;

            if (!res.ok) {
                estado('erro', res.mensagem);
                return;
            }
            montar(res);
            estado('ok');
        } catch (e) {
            if (meuPedido !== pedido) return;
            estado('erro', 'Não foi possível se conectar ao servidor. Tente novamente.');
        }
    }

    function fechar() {
        pedido++; // descarta qualquer resposta que ainda esteja a caminho
        modal.hidden = true;
        if (!document.querySelector('.modal:not([hidden])')) {
            document.body.classList.remove('modal-aberto');
        }
        if (gatilho) gatilho.focus();
    }

    tbody.addEventListener('click', (e) => {
        const botao = e.target.closest('.btn-detalhes-maquina');
        if (botao) abrir(botao);
    });

    modal.addEventListener('click', (e) => {
        if (e.target === modal || e.target.closest('[data-fechar]')) fechar();
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.hidden) fechar();
    });
})();