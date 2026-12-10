/* Troca entre login/cadastro sem recarregar a página.
   Os envios POST continuam seguindo para os controllers PHP originais. */
(function () {
    'use strict';

    const container = document.getElementById('authContainer');
    if (!container) return;

    const painelLogin = document.getElementById('painelLogin');
    const painelCadastro = document.getElementById('painelCadastro');

    function ativar(modo, atualizarHistorico, url) {
        const cadastro = modo === 'cadastro';
        const novoModo = cadastro ? 'cadastro' : 'login';

        container.dataset.mode = novoModo;
        painelCadastro.classList.toggle('is-active', cadastro);
        painelLogin.classList.toggle('is-active', !cadastro);
        painelCadastro.toggleAttribute('inert', !cadastro);
        painelLogin.toggleAttribute('inert', cadastro);
        painelCadastro.setAttribute('aria-hidden', String(!cadastro));
        painelLogin.setAttribute('aria-hidden', String(cadastro));
        document.title = 'Minus - ' + (cadastro ? 'Cadastro' : 'Login');

        if (atualizarHistorico && url) {
            window.history.pushState({ modo: novoModo }, '', url);
        }
    }

    document.querySelectorAll('.auth-switch').forEach(function (link) {
        link.addEventListener('click', function (event) {
            if (event.defaultPrevented || event.button !== 0 ||
                event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

            event.preventDefault();
            ativar(link.dataset.authTarget, true, link.href);
        });
    });

    window.addEventListener('popstate', function () {
        const cadastro = /\/cadastro\.php\/?$/i.test(window.location.pathname);
        ativar(cadastro ? 'cadastro' : 'login', false);
    });

    // Máscaras já existentes na sua página de cadastro.
    const cpf = document.getElementById('cadastro-cpf');
    const telefone = document.getElementById('cadastro-telefone');

    if (cpf) {
        cpf.addEventListener('input', function () {
            let valor = cpf.value.replace(/\D/g, '').slice(0, 11);
            if (valor.length > 9) {
                valor = valor.replace(/^(\d{3})(\d{3})(\d{3})(\d{0,2}).*/, '$1.$2.$3-$4');
            } else if (valor.length > 6) {
                valor = valor.replace(/^(\d{3})(\d{3})(\d{0,3}).*/, '$1.$2.$3');
            } else if (valor.length > 3) {
                valor = valor.replace(/^(\d{3})(\d{0,3}).*/, '$1.$2');
            }
            cpf.value = valor;
        });
    }

    if (telefone) {
        telefone.addEventListener('input', function () {
            let valor = telefone.value.replace(/\D/g, '').slice(0, 11);
            if (valor.length > 10) {
                valor = valor.replace(/^(\d{2})(\d{5})(\d{4}).*/, '($1) $2-$3');
            } else if (valor.length > 6) {
                valor = valor.replace(/^(\d{2})(\d{4})(\d{0,4}).*/, '($1) $2-$3');
            } else if (valor.length > 2) {
                valor = valor.replace(/^(\d{2})(\d{0,5}).*/, '($1) $2');
            } else if (valor.length > 0) {
                valor = '(' + valor;
            }
            telefone.value = valor;
        });
    }
})();
