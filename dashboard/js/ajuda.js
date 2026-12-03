/* Busca da página de ajuda: esconde os blocos (.ajuda-item) que não têm as palavras digitadas.
   Ignora acentos e maiúsculas. Perguntas (<details>) que combinam abrem sozinhas. */
(function () {
    var campo = document.getElementById('ajuda-busca');
    var vazio = document.getElementById('ajuda-vazio');
    if (!campo) return;

    var itens = Array.prototype.slice.call(document.querySelectorAll('.ajuda-item'));
    var secoes = Array.prototype.slice.call(document.querySelectorAll('.ajuda-secao'));

    function normalizar(texto) {
        return (texto || '').toString().toLowerCase()
            .normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    }

    // guarda o texto já normalizado de cada bloco (evita refazer a cada tecla)
    itens.forEach(function (item) {
        item._texto = normalizar(item.textContent);
    });

    function filtrar() {
        var consulta = normalizar(campo.value).trim();
        var termos = consulta.split(/\s+/).filter(Boolean);
        var achados = 0;

        itens.forEach(function (item) {
            var combina = termos.every(function (t) { return item._texto.indexOf(t) !== -1; });
            item.hidden = !combina;
            if (combina) achados++;

            if (item.tagName === 'DETAILS') {
                if (consulta && combina) {
                    item.open = true;
                    item._abertoPelaBusca = true;
                } else if (!consulta && item._abertoPelaBusca) {
                    item.open = false; // só fecha o que a busca abriu
                    item._abertoPelaBusca = false;
                }
            }
        });

        // some com o título da seção quando nenhum bloco dela combina
        secoes.forEach(function (secao) {
            secao.hidden = !secao.querySelector('.ajuda-item:not([hidden])');
        });

        if (vazio) vazio.hidden = achados > 0;
    }

    campo.addEventListener('input', filtrar);
    campo.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { campo.value = ''; filtrar(); }
    });
})();
