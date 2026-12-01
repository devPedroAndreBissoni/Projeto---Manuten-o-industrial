/*
 * script.js (tela inicial)
 *  - botão "Contato": abre o modal e busca os dados em contato.php
 *  - botão "login": vai para a tela de login
 */
(function () {
    const modal    = document.getElementById('modal-contato');
    const btnAbrir = document.querySelector('[data-action="contact"]');
    const btnLogin = document.querySelector('[data-action="login"]');

    if (btnLogin) {
        btnLogin.addEventListener('click', () => {
            window.location.href = '../tela_login/index.php';
        });
    }
    if (!modal || !btnAbrir) return;

    const carregando = document.getElementById('contato-carregando');
    const erro       = document.getElementById('contato-erro');
    const conteudo   = document.getElementById('contato-conteudo');
    const nomeEl     = document.getElementById('contato-nome');
    const cargoEl    = document.getElementById('contato-cargo');
    const emailEl    = document.getElementById('contato-email');
    const telEl      = document.getElementById('contato-telefone');

    function mascaraTelefone(valor) {
        const v = String(valor).replace(/\D/g, '').slice(0, 11);
        if (v.length > 10) return v.replace(/(\d{2})(\d{5})(\d{0,4})/, '($1) $2-$3');
        if (v.length > 6)  return v.replace(/(\d{2})(\d{4})(\d{0,4})/, '($1) $2-$3');
        return v;
    }

    /* Texto sempre entra com textContent (nada de innerHTML com dado do banco) */
    function preencher(d) {
        nomeEl.textContent  = d.nome;
        cargoEl.textContent = d.cargo;
        emailEl.textContent = d.email;
        emailEl.href = 'mailto:' + d.email;
        telEl.textContent = mascaraTelefone(d.telefone);
        telEl.href = 'tel:+55' + String(d.telefone).replace(/\D/g, '');
    }

    async function abrir() {
        erro.hidden = true;
        conteudo.hidden = true;
        carregando.hidden = false;
        modal.hidden = false;
        document.body.classList.add('modal-aberto');

        try {
            const r = await fetch('contato.php', { headers: { 'Accept': 'application/json' } });
            const dados = await r.json();
            carregando.hidden = true;
            if (!dados.ok) {
                erro.textContent = dados.mensagem;
                erro.hidden = false;
                return;
            }
            preencher(dados.dados);
            conteudo.hidden = false;
        } catch (e) {
            carregando.hidden = true;
            erro.textContent = 'Não foi possível carregar o contato. Tente novamente.';
            erro.hidden = false;
        }
    }

    function fechar() {
        modal.hidden = true;
        document.body.classList.remove('modal-aberto');
        btnAbrir.focus();
    }

    btnAbrir.addEventListener('click', abrir);
    modal.addEventListener('click', (e) => { if (e.target.closest('[data-fechar]')) fechar(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !modal.hidden) fechar(); });
})();