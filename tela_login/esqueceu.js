/*
 * esqueceu.js
 * Modal "Esqueceu a senha?" do login.
 *  - passo 1: valida o e-mail no banco (esqueceu_senha.php, acao=verificar)
 *  - passo 2: define a nova senha (acao=redefinir)
 */
(function () {
    const btnAbrir = document.getElementById('btn-esqueceu');
    const modal    = document.getElementById('modal-esqueceu');
    if (!btnAbrir || !modal) return;

    const formEmail = document.getElementById('form-esq-email');
    const formSenha = document.getElementById('form-esq-senha');
    const sucesso   = document.getElementById('esq-sucesso');
    const sucessoMsg = document.getElementById('esq-sucesso-msg');
    const erroEmail = document.getElementById('esq-email-erro');
    const erroSenha = document.getElementById('esq-senha-erro');
    const btnEmail  = document.getElementById('esq-email-btn');
    const btnSenha  = document.getElementById('esq-senha-btn');
    const chkMostrar = document.getElementById('esq-mostrar');

    let ocupado = false;

    function mostrarErro(form, el, mensagem, campo) {
        limparErro(form, el);
        el.textContent = mensagem;
        el.hidden = false;
        if (campo && form.elements[campo]) {
            form.elements[campo].classList.add('invalido');
            form.elements[campo].focus();
        }
    }

    function limparErro(form, el) {
        el.hidden = true;
        el.textContent = '';
        form.querySelectorAll('.invalido').forEach(i => i.classList.remove('invalido'));
    }

    function trocarTipoSenha(mostrar) {
        chkMostrar.checked = mostrar;
        const tipo = mostrar ? 'text' : 'password';
        ['nova_senha', 'confirmar_senha'].forEach(n => { formSenha.elements[n].type = tipo; });
    }

    function passo(n) {
        formEmail.hidden = n !== 1;
        formSenha.hidden = n !== 2;
        sucesso.hidden   = n !== 3;
    }

    function abrir(e) {
        e.preventDefault();
        formEmail.reset();
        formSenha.reset();
        limparErro(formEmail, erroEmail);
        limparErro(formSenha, erroSenha);
        trocarTipoSenha(false);
        passo(1);
        modal.hidden = false;
        document.body.classList.add('modal-aberto');
        // se digitou o e-mail no login, já aproveita
        const jaDigitado = document.getElementById('email').value;
        if (jaDigitado) formEmail.elements.email.value = jaDigitado;
        formEmail.elements.email.focus();
    }

    function fechar() {
        if (ocupado) return;
        formSenha.reset(); // não deixa senha digitada na página
        modal.hidden = true;
        document.body.classList.remove('modal-aberto');
        btnAbrir.focus();
    }

    btnAbrir.addEventListener('click', abrir);
    modal.addEventListener('click', (e) => { if (e.target.closest('[data-fechar]')) fechar(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !modal.hidden) fechar(); });
    chkMostrar.addEventListener('change', () => trocarTipoSenha(chkMostrar.checked));

    async function enviar(form, botao, textoBotao, erroEl) {
        ocupado = true;
        botao.disabled = true;
        botao.textContent = 'Aguarde...';
        try {
            const r = await fetch('esqueceu_senha.php', {
                method: 'POST',
                body: new FormData(form),
                headers: { 'Accept': 'application/json' }
            });
            const dados = await r.json();
            if (!dados.ok) {
                if (dados.voltar) {           // liberação expirou: volta ao passo 1
                    passo(1);
                    mostrarErro(formEmail, erroEmail, dados.mensagem, 'email');
                } else {
                    mostrarErro(form, erroEl, dados.mensagem, dados.campo);
                }
                return null;
            }
            return dados;
        } catch (e) {
            mostrarErro(form, erroEl, 'Não foi possível se conectar ao servidor. Tente novamente.');
            return null;
        } finally {
            ocupado = false;
            botao.disabled = false;
            botao.textContent = textoBotao;
        }
    }

    formEmail.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (ocupado) return;
        limparErro(formEmail, erroEmail);

        const email = formEmail.elements.email.value.trim();
        if (!email || !formEmail.elements.email.checkValidity()) {
            mostrarErro(formEmail, erroEmail, 'E-mail inválido.', 'email');
            return;
        }

        const r = await enviar(formEmail, btnEmail, 'Continuar', erroEmail);
        if (!r) return;

        passo(2);
        formSenha.elements.nova_senha.focus();
    });

    formSenha.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (ocupado) return;
        limparErro(formSenha, erroSenha);

        const f = formSenha.elements;
        if (f.nova_senha.value.length < 8) {
            mostrarErro(formSenha, erroSenha, 'A senha deve ter pelo menos 8 caracteres.', 'nova_senha');
            return;
        }
        if (f.nova_senha.value !== f.confirmar_senha.value) {
            mostrarErro(formSenha, erroSenha, 'As senhas não conferem.', 'confirmar_senha');
            return;
        }

        const r = await enviar(formSenha, btnSenha, 'Salvar senha', erroSenha);
        if (!r) return;

        formSenha.reset();
        sucessoMsg.textContent = r.mensagem;
        passo(3);
    });
})();