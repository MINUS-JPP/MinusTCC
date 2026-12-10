document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-abrir-modal]').forEach(function (botao) {
        botao.addEventListener('click', function () {
            const id = botao.getAttribute('data-abrir-modal');
            const modal = document.getElementById(id);
            if (modal) {
                modal.classList.add('ativo');
                modal.setAttribute('aria-hidden', 'false');
                const primeiroCampo = modal.querySelector('input:not([type="hidden"]), select, textarea');
                if (primeiroCampo) primeiroCampo.focus();
            }
        });
    });

    document.querySelectorAll('[data-fechar-modal]').forEach(function (botao) {
        botao.addEventListener('click', function () {
            const modal = botao.closest('.vac-modal-overlay');
            if (modal) {
                modal.classList.remove('ativo');
                modal.setAttribute('aria-hidden', 'true');
            }
        });
    });

    document.querySelectorAll('.vac-modal-overlay').forEach(function (modal) {
        modal.addEventListener('click', function (evento) {
            if (evento.target === modal) {
                modal.classList.remove('ativo');
                modal.setAttribute('aria-hidden', 'true');
            }
        });
    });

    document.addEventListener('keydown', function (evento) {
        if (evento.key === 'Escape') {
            document.querySelectorAll('.vac-modal-overlay.ativo').forEach(function (modal) {
                modal.classList.remove('ativo');
                modal.setAttribute('aria-hidden', 'true');
            });
        }
    });

    const pesquisaVacinas = document.getElementById('pesquisaVacinas');
    if (pesquisaVacinas) {
        pesquisaVacinas.addEventListener('input', function () {
            const termo = pesquisaVacinas.value.trim().toLocaleLowerCase('pt-BR');
            const linhas = document.querySelectorAll('#tabelaVacinas .vac-linha-vacina');
            let visiveis = 0;
            linhas.forEach(function (linha) {
                const corresponde = linha.textContent.toLocaleLowerCase('pt-BR').includes(termo);
                linha.hidden = !corresponde;
                if (corresponde) visiveis++;
            });
            const semResultado = document.getElementById('semVacinaPesquisa');
            if (semResultado) semResultado.hidden = visiveis !== 0 || linhas.length === 0;
        });
    }

    const pesquisaAgendamentos = document.getElementById('pesquisaAgendamentos');
    if (pesquisaAgendamentos) {
        pesquisaAgendamentos.addEventListener('input', function () {
            const termo = pesquisaAgendamentos.value.trim().toLocaleLowerCase('pt-BR');
            const linhas = document.querySelectorAll('#tabelaAgendamentos .vac-linha-agendamento');
            let visiveis = 0;
            linhas.forEach(function (linha) {
                const corresponde = linha.textContent.toLocaleLowerCase('pt-BR').includes(termo);
                linha.hidden = !corresponde;
                if (corresponde) visiveis++;
            });
            const semResultado = document.getElementById('semAgendamentoPesquisa');
            if (semResultado) semResultado.hidden = visiveis !== 0 || linhas.length === 0;
        });
    }
});
