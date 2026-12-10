
function alternarSenha(idCampo, botao) {
    const campo = document.getElementById(idCampo);

    if (!campo) return;

    if (campo.type === "password") {
        campo.type = "text";
        botao.setAttribute("aria-label", "Ocultar senha");

        botao.innerHTML = `
            <svg xmlns="http://www.w3.org/2000/svg"
                 width="20" height="20"
                 viewBox="0 0 24 24"
                 fill="none" stroke="currentColor"
                 stroke-width="2"
                 stroke-linecap="round"
                 stroke-linejoin="round">
                <path d="M3 3l18 18"/>
                <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
                <path d="M9.9 5.2A11 11 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-4 4.7"/>
                <path d="M6.6 6.6C3.7 8.5 2 12 2 12s3.6 7 10 7c1 0 2-.2 2.9-.5"/>
            </svg>
        `;
    } else {
        campo.type = "password";
        botao.setAttribute("aria-label", "Mostrar senha");

        botao.innerHTML = `
            <svg xmlns="http://www.w3.org/2000/svg"
                 width="20" height="20"
                 viewBox="0 0 24 24"
                 fill="none" stroke="currentColor"
                 stroke-width="2"
                 stroke-linecap="round"
                 stroke-linejoin="round">
                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/>
                <circle cx="12" cy="12" r="3"/>
            </svg>
        `;
    }
}


// Modal do perfil
function abrirModalPerfil() {
    const modal = document.getElementById('modalPerfil');

    if (modal) {
        modal.classList.add('active');
    }
}

function fecharModalPerfil() {
    const modal = document.getElementById('modalPerfil');

    if (modal) {
        modal.classList.remove('active');
    }
}


// Pré-visualização da imagem enviada
function previewFoto(event) {
    const arquivo = event.target.files[0];

    if (!arquivo) return;

    const reader = new FileReader();

    reader.onload = function () {
        const preview = document.getElementById('previewAvatar');
        const icon = document.getElementById('avatarIcon');

        if (preview) {
            preview.src = reader.result;
            preview.style.display = 'block';
        }

        if (icon) {
            icon.style.display = 'none';
        }
    };

    reader.readAsDataURL(arquivo);
}


// Libera o campo de senha para digitação
function habilitarTrocaSenha() {
    const campoSenha = document.getElementById('senha');

    if (!campoSenha) return;

    campoSenha.removeAttribute('readonly');
    campoSenha.value = '';
    campoSenha.focus();
    campoSenha.placeholder = 'Digite a nova senha';
}


// Variáveis da agenda
// "tarefas" é fornecida pelo PHP antes de carregar este arquivo.
let tarefaAtual = null;
let editandoTarefa = false;


// Abre o modal de uma tarefa
function abrirModalTarefa(id) {
    console.log("Clicou na tarefa:", id);

    const tarefa = tarefas.find(
        tarefa => Number(tarefa.id) === Number(id)
    );

    console.log("Tarefa encontrada:", tarefa);

    if (!tarefa) {
        console.log("Tarefa não encontrada");
        return;
    }

    tarefaAtual = tarefa;

    document.getElementById('idTarefa').value = tarefa.id;

    document.getElementById('modalTarefaTitulo').textContent =
        tarefa.titulo;

    document.getElementById('detalheTitulo').value =
        tarefa.titulo;

    document.getElementById('detalheTipo').value =
        tarefa.tipo_agenda;

    document.getElementById('detalheData').value =
        tarefa.data_agenda;

    document.getElementById('detalheHorario').value =
        tarefa.horario || '';

    document.getElementById('detalheLocal').value =
        tarefa.local || '';

    document.getElementById('detalheDescricao').value =
        tarefa.descricao || '';

    const modal = document.getElementById('modalTarefa');
    if (modal) modal.classList.add('active');
}


// Editar ou salvar uma tarefa
function editarTarefa() {
    if (!editandoTarefa) {
        document.getElementById('detalheTitulo').disabled = false;
        document.getElementById('detalheTipo').disabled = false;
        document.getElementById('detalheData').disabled = false;
        document.getElementById('detalheHorario').disabled = false;
        document.getElementById('detalheLocal').disabled = false;
        document.getElementById('detalheDescricao').disabled = false;

        document.getElementById('btnEditarTarefa').textContent =
            'Salvar alterações';

        editandoTarefa = true;
    } else {
        document.getElementById('formEditarTarefa').submit();
    }
}


// Fecha o modal de detalhes da tarefa
function fecharModalTarefa() {
    const modal = document.getElementById('modalTarefa');

    if (modal) {
        modal.classList.remove('active');
    }

    const campos = [
        'detalheTitulo',
        'detalheTipo',
        'detalheData',
        'detalheHorario',
        'detalheLocal',
        'detalheDescricao'
    ];

    campos.forEach(function (id) {
        const campo = document.getElementById(id);

        if (campo) {
            campo.disabled = true;
        }
    });

    const botao = document.getElementById('btnEditarTarefa');

    if (botao) {
        botao.textContent = 'Editar';
    }

    editandoTarefa = false;
    tarefaAtual = null;
}


// Concluir uma tarefa
function concluirTarefa() {
    const confirmar = confirm(
        'Tem certeza que deseja concluir esta tarefa?'
    );

    if (!confirmar) return;

    const formulario = document.getElementById('formEditarTarefa');

    if (!formulario) return;

    const acao = formulario.querySelector('input[name="acao"]');

    if (acao) {
        acao.value = 'concluir';
    }

    formulario.submit();
}


// Abre e fecha o modal de nova tarefa
function abrirModal() {
    const modal = document.getElementById('modalNovaTarefa');

    // Já sugere o dia que está sendo visto no card de tarefas
    const campoData = document.getElementById('data_horario');

    if (campoData && typeof diaSelecionado !== 'undefined' && diaSelecionado) {
        campoData.value = diaSelecionado + 'T08:00';
    }

    const acao = document.querySelector('#modalNovaTarefa input[name="acao"]');
    if (acao) acao.value = 'criar';

    if (modal) {
        modal.classList.add('active');
    }
}

function fecharModal() {
    const modal = document.getElementById('modalNovaTarefa');

    if (modal) {
        modal.classList.remove('active');
    }
}


// Previsão do tempo
let dadosClima = null;
const climaUsuarioId = String(window.dadosPagina?.usuarioId || 'visitante');
const climaStorageKey = 'minus_cidade_clima_' + climaUsuarioId;
let cidadeClimaSelecionada = 'Criciúma';
try {
    const salva = localStorage.getItem(climaStorageKey);
    if (salva && salva.trim().length <= 100) cidadeClimaSelecionada = salva.trim();
} catch (erro) { /* O clima também funciona sem armazenamento local. */ }

function carregarClima() {
    const url = (window.dadosPagina?.climaUrl || BASE_URL + '/controller/clima.php')
        + '?cidade=' + encodeURIComponent(cidadeClimaSelecionada);
    fetch(url)
        .then(function (resposta) {
            if (!resposta.ok) {
                throw new Error('Erro HTTP: ' + resposta.status);
            }

            return resposta.json();
        })
        .then(function (dados) {
            console.log('Clima recebido:', dados);

            dadosClima = dados;

            mostrarClimaAtual();
            mostrarDias();
        })
        .catch(function (erro) {
            console.error('Erro ao carregar clima:', erro);

            const localizacao =
                document.getElementById('tempoLocalizacao');

            const descricao =
                document.getElementById('tempoDescricao');

            if (localizacao) {
                localizacao.textContent = 'Erro ao carregar previsão';
            }

            if (descricao) {
                descricao.textContent =
                    'Não foi possível consultar o clima.';
            }
        });
}


function mostrarClimaAtual() {
    if (!dadosClima || !dadosClima.previsao || !dadosClima.localizacao) {
        return;
    }

    const clima = dadosClima.previsao.current;
    const local = dadosClima.localizacao;

    if (!clima) return;

    const temperatura = Math.round(clima.temperature_2m);
    const sensacao = Math.round(clima.apparent_temperature);

    document.getElementById('tempoLocalizacao').textContent =
        local.cidade + ' • Hoje';

    document.getElementById('tempoTemperatura').textContent =
        temperatura + '°C';

    document.getElementById('tempoDescricao').textContent =
        obterDescricaoClima(clima.weather_code) +
        ' • Sensação ' + sensacao + '°C';

    document.getElementById('tempoIcone').textContent =
        obterIconeClima(clima.weather_code);
}



function mostrarDias() {
    const container = document.getElementById('weekDays');

    if (!container || !dadosClima || !dadosClima.previsao.daily) {
        return;
    }

    container.innerHTML = '';

    const dias = dadosClima.previsao.daily;

    for (let i = 0; i < dias.time.length; i++) {
        const data = new Date(dias.time[i] + 'T12:00:00');

        const nomeDia = obterNomeDia(data);
        const max = Math.round(dias.temperature_2m_max[i]);
        const min = Math.round(dias.temperature_2m_min[i]);
        const icone = obterIconeClima(dias.weather_code[i]);

        const div = document.createElement('div');
        div.className = 'day-box' + (i === 0 ? ' active' : '');

        div.innerHTML = `
            <strong>${nomeDia}</strong>
            <span class="clima-icone">${icone}</span>
            <span>${max}°</span>
            <small>${min}°</small>
        `;

        div.addEventListener('click', function () {
            document.querySelectorAll('#weekDays .day-box')
                .forEach(box => box.classList.remove('active'));

            div.classList.add('active');
            mostrarPrevisaoDia(i);
        });

        container.appendChild(div);
    }

    mostrarPrevisaoDia(0);
}



function obterNomeDia(data) {
    const hoje = new Date();

    if (data.toDateString() === hoje.toDateString()) {
        return 'HOJE';
    }

    const dias = [
        'DOM', 'SEG', 'TER', 'QUA', 'QUI', 'SEX', 'SÁB'
    ];

    return dias[data.getDay()];
}


function obterDescricaoClima(codigo) {
    if (codigo === 0) return 'Céu limpo';
    if (codigo === 1) return 'Principalmente limpo';
    if (codigo === 2) return 'Parcialmente nublado';
    if (codigo === 3) return 'Nublado';

    if (codigo === 45 || codigo === 48) return 'Neblina';

    if (codigo >= 51 && codigo <= 55) return 'Chuvisco';
    if (codigo >= 56 && codigo <= 57) return 'Chuvisco congelante';
    if (codigo >= 61 && codigo <= 65) return 'Chuva';
    if (codigo >= 66 && codigo <= 67) return 'Chuva congelante';
    if (codigo >= 71 && codigo <= 77) return 'Neve';
    if (codigo >= 80 && codigo <= 82) return 'Pancadas de chuva';
    if (codigo >= 85 && codigo <= 86) return 'Pancadas de neve';
    if (codigo >= 95) return 'Tempestade';

    return 'Condição desconhecida';
}


function obterIconeClima(codigo) {
    if (codigo === 0) return '☀️';
    if (codigo === 1) return '🌤️';
    if (codigo === 2) return '⛅';
    if (codigo === 3) return '☁️';

    if (codigo >= 45 && codigo <= 48) return '🌫️';
    if (codigo >= 51 && codigo <= 67) return '🌧️';
    if (codigo >= 71 && codigo <= 77) return '❄️';
    if (codigo >= 80 && codigo <= 82) return '🌦️';
    if (codigo >= 85 && codigo <= 86) return '🌨️';
    if (codigo >= 95) return '⛈️';

    return '🌤️';
}


function mostrarPrevisaoDia(indiceDia) {
    if (!dadosClima || !dadosClima.previsao) return;

    const previsao = dadosClima.previsao;
    const dias = previsao.daily;
    const horas = previsao.hourly;

    const container = document.getElementById('horasClima');
    const resumo = document.getElementById('tempoResumo');

    if (!container || !horas || !horas.time) return;

    const dataSelecionada = dias.time[indiceDia];
    let resultado = '';

    for (let i = 0; i < horas.time.length; i++) {
        if (!horas.time[i].startsWith(dataSelecionada)) continue;

        const hora = horas.time[i].substring(11, 16);
        const temperatura = Math.round(horas.temperature_2m[i]);
        const icone = obterIconeClima(horas.weather_code[i]);
        const chuva = horas.precipitation_probability?.[i];

        resultado += `
            <div class="hora-item">
                <span>${hora}</span>
                <strong>${temperatura}°</strong>
                <span class="hora-icone">${icone}</span>
                <span class="hora-chuva">
                    ${chuva != null ? chuva + '%' : ''}
                </span>
            </div>
        `;
    }

    container.innerHTML = resultado ||
        '<p>Não há horários disponíveis para este dia.</p>';

    if (resumo) {
        const probabilidade =
            dias.precipitation_probability_max?.[indiceDia];

        const chuva = dias.precipitation_sum?.[indiceDia];

        if (probabilidade != null && probabilidade >= 50) {
            resumo.textContent =
                `Há possibilidade de chuva neste dia, com probabilidade máxima de ${probabilidade}%.`;
        } else if (chuva != null && chuva > 0) {
            resumo.textContent =
                `A previsão indica ${chuva} mm de precipitação neste dia.`;
        } else {
            resumo.textContent =
                'A previsão indica baixa probabilidade de chuva neste dia.';
        }
    }
}



function abrirModalClima(data, conteudo) {
    let modal = document.getElementById('modalClima');

    if (!modal) {
        modal = document.createElement('div');
        modal.id = 'modalClima';
        modal.className = 'modal-overlay';

        modal.innerHTML = `
            <div class="modal-container">
                <div class="modal-header">
                    <div>
                        <h3 id="tituloModalClima">Previsão</h3>
                        <p class="modal-subtitle">Previsão por hora</p>
                    </div>

                    <button
                        type="button"
                        class="modal-close"
                        onclick="fecharModalClima()"
                        aria-label="Fechar previsão">
                        &times;
                    </button>
                </div>

                <div class="modal-body" id="horariosClima"></div>
            </div>
        `;

        document.body.appendChild(modal);
    }

    const dataFormatada = new Date(data + 'T12:00:00')
        .toLocaleDateString('pt-BR', {
            weekday: 'long',
            day: '2-digit',
            month: 'long'
        });

    document.getElementById('tituloModalClima').textContent =
        dataFormatada;

    document.getElementById('horariosClima').innerHTML = conteudo;

    modal.classList.add('active');
}


function fecharModalClima() {
    const modal = document.getElementById('modalClima');

    if (modal) {
        modal.classList.remove('active');
    }
}


// Um único evento para fechar os modais clicando na área escura
window.addEventListener('click', function (event) {
    const modalTarefa = document.getElementById('modalNovaTarefa');
    const modalPerfil = document.getElementById('modalPerfil');
    const modalClima = document.getElementById('modalClima');

    if (modalTarefa && event.target === modalTarefa) {
        fecharModal();
    }

    if (modalPerfil && event.target === modalPerfil) {
        fecharModalPerfil();
    }

    if (modalClima && event.target === modalClima) {
        fecharModalClima();
    }
});


// Carrega a previsão somente se a página tiver elementos do clima
if (document.getElementById('weekDays')) {
    const cidadeInput = document.getElementById('cidadeClima');
    const formCidade = document.getElementById('formCidadeClima');
    if (cidadeInput) cidadeInput.value = cidadeClimaSelecionada;
    if (formCidade) {
        formCidade.addEventListener('submit', function (evento) {
            evento.preventDefault();
            const novaCidade = cidadeInput?.value.trim() || '';
            if (novaCidade.length < 2 || novaCidade.length > 100) return;
            cidadeClimaSelecionada = novaCidade;
            try { localStorage.setItem(climaStorageKey, novaCidade); } catch (erro) {}
            carregarClima();
        });
    }
    carregarClima();
}





// ===== Tarefas por dia =====
// Usa o array global "tarefas" (vindo do PHP) como fonte para o modal de edição.

const AGENDA_STORAGE_KEY = 'agendaDiaSelecionado';
let diaSelecionado = null;
let pedidoTarefasAtual = 0;

function dataParaISO(data) {
    const ano = data.getFullYear();
    const mes = String(data.getMonth() + 1).padStart(2, '0');
    const dia = String(data.getDate()).padStart(2, '0');

    return ano + '-' + mes + '-' + dia;
}

function hojeISO() {
    return dataParaISO(new Date());
}

function somarDias(iso, quantidade) {
    const data = new Date(iso + 'T12:00:00');
    data.setDate(data.getDate() + quantidade);

    return dataParaISO(data);
}

function escaparHtml(texto) {
    const div = document.createElement('div');
    div.textContent = texto == null ? '' : String(texto);

    return div.innerHTML;
}

function atualizarCabecalhoTarefas() {
    const extenso = document.getElementById('tarefasDataExtenso');
    const campo = document.getElementById('tarefasData');

    if (campo) campo.value = diaSelecionado;

    if (extenso) {
        const texto = new Date(diaSelecionado + 'T12:00:00')
            .toLocaleDateString('pt-BR', {
                weekday: 'long',
                day: '2-digit',
                month: 'long'
            });

        extenso.textContent =
            diaSelecionado === hojeISO() ? 'Hoje • ' + texto : texto;
    }
}

function renderizarTarefas() {
    const lista = document.getElementById('listaTarefas');

    if (!lista) return;

    if (!tarefas.length) {
        const eHoje = diaSelecionado === hojeISO();

        lista.innerHTML = `
            <div class="tasks-vazio">
                <div class="tasks-vazio-icone">📋</div>
                <p>${eHoje
                    ? 'Nenhuma tarefa pendente para hoje.'
                    : 'Nenhuma tarefa pendente para este dia.'}</p>
                <button type="button" class="btn-nova-tarefa" onclick="abrirModal()">
                    + Adicionar tarefa
                </button>
            </div>
        `;

        return;
    }

    lista.innerHTML = tarefas.map(function (t) {
        const horario = t.horario ? String(t.horario).substring(0, 5) : '';

        return `
            <div class="task-item" onclick="abrirModalTarefa(${Number(t.id)})">
                <div class="task-info">
                    <div class="task-dot"></div>
                    <span class="task-title">${escaparHtml(t.titulo)}</span>
                </div>
                <span class="task-time">${escaparHtml(horario)}</span>
            </div>
        `;
    }).join('');
}

function carregarTarefasDoDia(iso) {
    diaSelecionado = iso;

    try {
        sessionStorage.setItem(AGENDA_STORAGE_KEY, iso);
    } catch (e) {}

    atualizarCabecalhoTarefas();

    const lista = document.getElementById('listaTarefas');
    const pedido = ++pedidoTarefasAtual;

    if (lista) {
        lista.classList.add('carregando');
    }

    fetch(BASE_URL + '/controller/agenda_dia.php?data=' + encodeURIComponent(iso), {
        credentials: 'same-origin'
    })
        .then(function (resposta) {
            if (!resposta.ok) {
                throw new Error('Erro HTTP: ' + resposta.status);
            }

            return resposta.json();
        })
        .then(function (dados) {
            // Ignora respostas antigas se o usuário trocou de dia rápido
            if (pedido !== pedidoTarefasAtual) return;

            const novas = Array.isArray(dados) ? dados : (dados.tarefas || []);

            tarefas.length = 0;
            novas.forEach(function (t) { tarefas.push(t); });

            renderizarTarefas();
        })
        .catch(function (erro) {
            if (pedido !== pedidoTarefasAtual) return;

            console.error('Erro ao carregar tarefas:', erro);

            if (lista) {
                lista.innerHTML =
                    '<div class="tasks-vazio"><p>Não foi possível carregar as tarefas deste dia.</p></div>';
            }
        })
        .finally(function () {
            if (lista && pedido === pedidoTarefasAtual) {
                lista.classList.remove('carregando');
            }
        });
}

function iniciarNavegacaoTarefas() {
    const campo = document.getElementById('tarefasData');

    if (!campo || !document.getElementById('listaTarefas')) return;

    document.getElementById('btnDiaAnterior').addEventListener('click', function () {
        carregarTarefasDoDia(somarDias(diaSelecionado, -1));
    });

    document.getElementById('btnDiaProximo').addEventListener('click', function () {
        carregarTarefasDoDia(somarDias(diaSelecionado, 1));
    });

    document.getElementById('btnDiaHoje').addEventListener('click', function () {
        carregarTarefasDoDia(hojeISO());
    });

    campo.addEventListener('change', function () {
        if (campo.value) carregarTarefasDoDia(campo.value);
    });

    // Restaura o dia visto antes de editar/concluir (a página recarrega após salvar)
    let salvo = null;

    try {
        salvo = sessionStorage.getItem(AGENDA_STORAGE_KEY);
    } catch (e) {}

    if (salvo && /^\d{4}-\d{2}-\d{2}$/.test(salvo) && salvo !== hojeISO()) {
        carregarTarefasDoDia(salvo);
    } else {
        // As tarefas de hoje já vieram do PHP, não precisa buscar de novo
        diaSelecionado = hojeISO();
        atualizarCabecalhoTarefas();
        renderizarTarefas();
    }
}

iniciarNavegacaoTarefas();


//SCRIPT PRODUCAO

/* =========================================
   FECHAR MODAIS AO CLICAR FORA
========================================= */

document.addEventListener('click', function(event) {

    const overlay = event.target;

    // Verifica se clicou diretamente no fundo escuro
    if (
        overlay.classList.contains('modal-overlay') ||
        overlay.classList.contains('vac-modal-overlay')
    ) {

        // Fecha somente se o clique foi fora do conteúdo
        overlay.classList.remove('active');

        // Compatibilidade com modais da vacinação
        if (overlay.classList.contains('vac-modal-overlay')) {
            overlay.setAttribute('aria-hidden', 'true');
        }
    }

});

function alternarSenhaPerfil(idCampo, botao) {
    const campo = document.getElementById(idCampo);

    if (!campo) return;

    const mostrar = campo.type === "password";

    campo.type = mostrar ? "text" : "password";

    botao.setAttribute(
        "aria-label",
        mostrar ? "Ocultar senha" : "Mostrar senha"
    );

    botao.setAttribute("aria-pressed", String(mostrar));

    botao.innerHTML = mostrar
        ? `<svg xmlns="http://www.w3.org/2000/svg"
             width="20" height="20" viewBox="0 0 24 24"
             fill="none" stroke="currentColor"
             stroke-width="2" stroke-linecap="round"
             stroke-linejoin="round">
             <path d="M3 3l18 18"/>
             <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
             <path d="M9.9 5.2A11 11 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-4 4.7"/>
             <path d="M6.6 6.6C3.7 8.5 2 12 2 12s3.6 7 10 7c1 0 2-.2 2.9-.5"/>
           </svg>`
        : `<svg xmlns="http://www.w3.org/2000/svg"
             width="20" height="20" viewBox="0 0 24 24"
             fill="none" stroke="currentColor"
             stroke-width="2" stroke-linecap="round"
             stroke-linejoin="round">
             <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/>
             <circle cx="12" cy="12" r="3"/>
           </svg>`;
}

function previewFoto(event) {
    const arquivo = event.target.files[0];
    const imagem = document.getElementById("previewAvatar");
    const icone = document.getElementById("avatarIcon");

    if (!arquivo || !imagem) return;

    if (!["image/jpeg", "image/png", "image/webp"].includes(arquivo.type)) {
        alert("Selecione uma imagem JPG, PNG ou WEBP.");
        event.target.value = "";
        return;
    }

    if (arquivo.size > 3 * 1024 * 1024) {
        alert("A imagem deve ter no máximo 3 MB.");
        event.target.value = "";
        return;
    }

    const url = URL.createObjectURL(arquivo);

    imagem.onload = function() {
        URL.revokeObjectURL(url);
    };

    imagem.src = url;
    imagem.style.display = "block";

    if (icone) {
        icone.style.display = "none";
    }
}
