document.addEventListener("DOMContentLoaded", function () {
  // =====================================================
  // CONTROLE DOS MODAIS
  // =====================================================

  function abrirModal(id) {
    // Fecha o modal anterior antes de abrir o próximo.
    document
      .querySelectorAll(".modal-overlay.active")
      .forEach(function (modalAberto) {
        modalAberto.classList.remove("active");
      });

    const modal = document.getElementById(id);

    if (modal) {
      modal.classList.add("active");
    }
  }

  function fecharModal(modal) {
    if (modal) {
      modal.classList.remove("active");
    }
  }

  document.querySelectorAll("[data-abrir-modal]").forEach(function (botao) {
    botao.addEventListener("click", function () {
      abrirModal(botao.dataset.abrirModal);
    });
  });

  document.querySelectorAll("[data-fechar-modal]").forEach(function (botao) {
    botao.addEventListener("click", function () {
      fecharModal(botao.closest(".modal-overlay"));
    });
  });

  document.querySelectorAll(".modal-overlay").forEach(function (modal) {
    modal.addEventListener("click", function (event) {
      if (event.target === modal) {
        fecharModal(modal);
      }
    });
  });

  document.addEventListener("keydown", function (event) {
    if (event.key === "Escape") {
      document.querySelectorAll(".modal-overlay.active").forEach(fecharModal);
    }
  });

  // =====================================================
  // DETALHES DO LANÇAMENTO
  // =====================================================

  // VENDA COLETIVA DE BOVINOS

  // VENDA COLETIVA DE BOVINOS

  const formVendaBovinos = document.getElementById("formVendaBovinos");

  if (formVendaBovinos) {
    const listaVenda = document.getElementById("listaAnimaisVenda");
    const cards = [...listaVenda.querySelectorAll("[data-animal-venda]")];
    const pesquisa = document.getElementById("pesquisarBovinoVenda");
    const selecionarTodos = document.getElementById(
      "selecionarTodosVendaBovinos",
    );
    const contadorResultados = document.getElementById(
      "contadorResultadosVendaBovinos",
    );
    const etapaFormulario = document.getElementById(
      "etapaFormularioVendaBovinos",
    );
    const etapaConfirmacao = document.getElementById(
      "etapaConfirmacaoVendaBovinos",
    );
    const botaoConferir = document.getElementById("conferirVendaBovinos");
    const botaoVoltar = document.getElementById("voltarVendaBovinos");

    let conferenciaBovinosOk = false;

    const formatarMoeda = (centavos) =>
      new Intl.NumberFormat("pt-BR", {
        style: "currency",
        currency: "BRL",
      }).format(centavos / 100);

    const normalizar = (texto) =>
      String(texto)
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "")
        .toLocaleLowerCase("pt-BR");

    function atualizarSelecionarTodos() {
      const visiveis = cards.filter((card) => !card.hidden);
      const marcados = visiveis.filter(
        (card) => card.querySelector("[data-id-bovino-venda]").checked,
      ).length;

      selecionarTodos.disabled = visiveis.length === 0;
      selecionarTodos.checked =
        visiveis.length > 0 && marcados === visiveis.length;
      selecionarTodos.indeterminate =
        marcados > 0 && marcados < visiveis.length;
    }

    function filtrarAnimais() {
      const termo = normalizar(pesquisa.value.trim());
      let visiveis = 0;

      cards.forEach((card) => {
        const corresponde = normalizar(card.dataset.pesquisa).includes(termo);
        card.hidden = !corresponde;
        if (corresponde) visiveis++;
      });

      contadorResultados.textContent = `${visiveis} de ${cards.length} animais exibidos`;
      atualizarSelecionarTodos();
    }

    function atualizarResumoVenda() {
      let quantidade = 0;
      let totalCentavos = 0;

      cards.forEach((card) => {
        const checkbox = card.querySelector("[data-id-bovino-venda]");
        const preco = card.querySelector("[data-valor-bovino-venda]");

        preco.disabled = !checkbox.checked;
        preco.required = checkbox.checked;

        if (!checkbox.checked) return;

        quantidade++;

        const valor = Number(preco.value);

        if (preco.value !== "" && Number.isFinite(valor) && valor > 0) {
          totalCentavos += Math.round(valor * 100);
        }
      });

      document.getElementById("quantidadeAnimaisVenda").textContent =
        quantidade;
      document.getElementById("valorTotalVendaBovinos").textContent =
        formatarMoeda(totalCentavos);

      atualizarSelecionarTodos();
    }

    cards.forEach((card) => {
      card
        .querySelector("[data-id-bovino-venda]")
        .addEventListener("change", atualizarResumoVenda);

      card
        .querySelector("[data-valor-bovino-venda]")
        .addEventListener("input", atualizarResumoVenda);
    });

    pesquisa.addEventListener("input", filtrarAnimais);

    selecionarTodos.addEventListener("change", () => {
      cards
        .filter((card) => !card.hidden)
        .forEach((card) => {
          card.querySelector("[data-id-bovino-venda]").checked =
            selecionarTodos.checked;
        });

      atualizarResumoVenda();
    });

    // Exige uma nova conferência quando os dados são alterados.
    formVendaBovinos.addEventListener("input", () => {
      conferenciaBovinosOk = false;
    });

    formVendaBovinos.addEventListener("change", () => {
      conferenciaBovinosOk = false;
    });

    // Permite enviar somente depois da conferência.
    formVendaBovinos.addEventListener("submit", (evento) => {
      if (!conferenciaBovinosOk) {
        evento.preventDefault();
        alert("Confira os valores antes de confirmar a venda.");
      }
    });

    botaoConferir.addEventListener("click", () => {
      const selecionados = cards.filter(
        (card) => card.querySelector("[data-id-bovino-venda]").checked,
      );

      if (selecionados.length === 0) {
        alert("Selecione pelo menos um bovino.");
        return;
      }

      const itens = [];
      let totalCentavos = 0;

      for (const card of selecionados) {
        const preco = card.querySelector("[data-valor-bovino-venda]");
        const valor = Number(preco.value);
        const centavos = Math.round(valor * 100);

        if (
          preco.value === "" ||
          !Number.isFinite(valor) ||
          valor <= 0 ||
          centavos <= 0 ||
          valor > 99999999.99 ||
          Math.abs(valor * 100 - centavos) > 0.000001
        ) {
          pesquisa.value = "";
          filtrarAnimais();

          alert(
            "Informe um valor válido com até duas casas decimais para cada bovino selecionado.",
          );
          preco.focus();
          return;
        }

        itens.push({
          nome: card
            .querySelector("[data-nome-bovino-venda]")
            .textContent.trim()
            .replace(/\s+/g, " "),
          centavos,
        });

        totalCentavos += centavos;
      }

      if (!formVendaBovinos.reportValidity()) return;

      const data = document.getElementById("dataVendaBovinos").value;
      const comprador = document
        .getElementById("compradorVendaBovinos")
        .value.trim();
      const documento = document
        .getElementById("documentoVendaBovinos")
        .value.trim();
      const pagamento = document.getElementById("pagamentoVendaBovinos");

      document.getElementById("confirmacaoDataVendaBovinos").textContent = data
        .split("-")
        .reverse()
        .join("/");

      document.getElementById("confirmacaoCompradorBovinos").textContent =
        comprador;
      document.getElementById("confirmacaoDocumentoBovinos").textContent =
        documento || "Não informado";

      document.getElementById("confirmacaoPagamentoBovinos").textContent =
        pagamento.selectedOptions[0].textContent.trim();

      const resumo = document.getElementById("resumoAnimaisVendaBovinos");
      resumo.replaceChildren();

      itens.forEach((item) => {
        const card = document.createElement("div");
        card.className = "financeiro-animal-card";

        const texto = document.createElement("p");
        texto.textContent = `${item.nome} — ${formatarMoeda(item.centavos)}`;

        card.appendChild(texto);
        resumo.appendChild(card);
      });

      document.getElementById("confirmacaoQuantidadeBovinos").textContent =
        itens.length;

      document.getElementById("confirmacaoTotalBovinos").textContent =
        formatarMoeda(totalCentavos);

      etapaFormulario.hidden = true;
      etapaConfirmacao.hidden = false;
      conferenciaBovinosOk = true;
    });
    botaoVoltar.addEventListener("click", () => {
      conferenciaBovinosOk = false;
      etapaConfirmacao.hidden = true;
      etapaFormulario.hidden = false;
    });

    document
      .querySelectorAll('[data-abrir-modal="modalVendaBovinos"]')
      .forEach((botao) => {
        botao.addEventListener("click", () => {
          etapaConfirmacao.hidden = true;
          etapaFormulario.hidden = false;
          conferenciaBovinosOk = false;
        });
      });

    filtrarAnimais();
    atualizarResumoVenda();
  }

  // VENDA COLETIVA DE LEITE

  const formVendaLeite = document.getElementById("formVendaLeiteColetiva");

  if (formVendaLeite) {
    const lista = document.getElementById("listaOrigensVendaLeite");
    const modelo = document.getElementById("modeloOrigemVendaLeite");

    const telaFormulario = document.getElementById("etapaFormularioVendaLeite");
    const telaConfirmacao = document.getElementById(
      "etapaConfirmacaoVendaLeite",
    );

    const formatarMoeda = (valor) =>
      valor.toLocaleString("pt-BR", {
        style: "currency",
        currency: "BRL",
      });

    let proximoIndice = 0;

    function atualizarTotalLeite() {
      let litros = 0;
      let centavos = 0;

      lista
        .querySelectorAll("[data-origem-venda-leite]")
        .forEach((card, indice) => {
          card.querySelector("[data-numero-origem]").textContent = indice + 1;

          const select = card.querySelector("[data-produto-leite]");
          const saldo = Number(select.selectedOptions[0]?.dataset.saldo || 0);

          card.querySelector("[data-saldo-leite]").textContent =
            `Disponível: ${saldo.toLocaleString("pt-BR")} L`;

          const quantidade = Number(
            card.querySelector("[data-litros-leite]").value,
          );
          const preco = Number(card.querySelector("[data-preco-leite]").value);

          if (
            quantidade > 0 &&
            preco > 0 &&
            Number.isFinite(quantidade) &&
            Number.isFinite(preco)
          ) {
            litros += quantidade;
            centavos += quantidade * Math.round(preco * 100);
          }
        });

      document.getElementById("totalLitrosLeite").textContent =
        `${litros.toLocaleString("pt-BR")} L`;

      document.getElementById("totalValorLeite").textContent = formatarMoeda(
        centavos / 100,
      );
    }

    function adicionarOrigemLeite() {
      const fragmento = modelo.content.cloneNode(true);
      const card = fragmento.querySelector("[data-origem-venda-leite]");

      card.querySelector("[data-produto-leite]").name =
        `origens[${proximoIndice}][id_produto]`;

      card.querySelector("[data-litros-leite]").name =
        `origens[${proximoIndice}][litros]`;

      card.querySelector("[data-preco-leite]").name =
        `origens[${proximoIndice}][valor_unitario]`;

      proximoIndice++;

      card
        .querySelector("[data-remover-origem]")
        .addEventListener("click", () => {
          card.remove();
          atualizarTotalLeite();
        });

      card.querySelectorAll("select, input").forEach((campo) => {
        campo.addEventListener("input", atualizarTotalLeite);
        campo.addEventListener("change", atualizarTotalLeite);
      });

      lista.appendChild(card);
      atualizarTotalLeite();
    }

    document
      .getElementById("adicionarOrigemVendaLeite")
      .addEventListener("click", adicionarOrigemLeite);

    let conferenciaLeiteOk = false;

    formVendaLeite.addEventListener("input", () => {
      conferenciaLeiteOk = false;
    });

    formVendaLeite.addEventListener("change", () => {
      conferenciaLeiteOk = false;
    });

    formVendaLeite.addEventListener("submit", (evento) => {
      if (!conferenciaLeiteOk) {
        evento.preventDefault();
        alert("Confira os valores antes de confirmar a venda.");
      }
    });

    document
      .getElementById("conferirVendaLeite")
      .addEventListener("click", () => {
        const cards = [...lista.querySelectorAll("[data-origem-venda-leite]")];

        if (!cards.length) {
          alert("Adicione pelo menos um tonel.");
          return;
        }

        if (!formVendaLeite.reportValidity()) return;

        const idsUsados = new Set();
        const itens = [];

        let litrosTotal = 0;
        let centavosTotal = 0;

        for (const card of cards) {
          const select = card.querySelector("[data-produto-leite]");
          const id = select.value;
          const saldo = Number(select.selectedOptions[0]?.dataset.saldo || 0);

          const campoLitros = card.querySelector("[data-litros-leite]");
          const campoPreco = card.querySelector("[data-preco-leite]");

          const litros = Number(campoLitros.value);
          const preco = Number(campoPreco.value);
          const centavosPreco = Math.round(preco * 100);

          if (idsUsados.has(id)) {
            alert("O mesmo tonel foi selecionado mais de uma vez.");
            select.focus();
            return;
          }

          if (!Number.isInteger(litros) || litros <= 0 || litros > saldo) {
            alert(
              "A quantidade precisa ser inteira e não pode superar o saldo do tonel.",
            );
            campoLitros.focus();
            return;
          }

          if (
            !Number.isFinite(preco) ||
            preco <= 0 ||
            Math.abs(preco * 100 - centavosPreco) > 0.000001
          ) {
            alert("Informe um preço válido com até duas casas decimais.");
            campoPreco.focus();
            return;
          }

          idsUsados.add(id);

          const subtotal = litros * centavosPreco;

          litrosTotal += litros;
          centavosTotal += subtotal;

          itens.push({
            nome: select.selectedOptions[0].textContent.trim(),
            litros,
            centavosPreco,
            subtotal,
          });
        }

        if (centavosTotal > 9999999999) {
          alert("O valor total ultrapassa o limite permitido.");
          return;
        }

        const data = document.getElementById("dataVendaLeiteColetiva").value;

        document.getElementById("resumoDataLeite").textContent = data
          .split("-")
          .reverse()
          .join("/");

        document.getElementById("resumoCompradorLeite").textContent = document
          .getElementById("compradorVendaLeiteColetiva")
          .value.trim();

        document.getElementById("resumoDocumentoLeite").textContent =
          document.getElementById("documentoVendaLeiteColetiva").value.trim() ||
          "Não informado";

        const pagamento = document.getElementById(
          "pagamentoVendaLeiteColetiva",
        );

        document.getElementById("resumoPagamentoLeite").textContent =
          pagamento.selectedOptions[0].textContent.trim();

        const resumoItens = document.getElementById("resumoOrigensVendaLeite");
        resumoItens.replaceChildren();

        itens.forEach((item) => {
          const bloco = document.createElement("div");
          bloco.className = "financeiro-animal-card";

          bloco.textContent =
            `${item.nome} — ${item.litros} L × ` +
            `${formatarMoeda(item.centavosPreco / 100)}/L = ` +
            formatarMoeda(item.subtotal / 100);

          resumoItens.appendChild(bloco);
        });

        document.getElementById("resumoLitrosLeite").textContent =
          `${litrosTotal.toLocaleString("pt-BR")} L`;

        document.getElementById("resumoTotalVendaLeite").textContent =
          formatarMoeda(centavosTotal / 100);

        telaFormulario.hidden = true;
        telaConfirmacao.hidden = false;
        conferenciaLeiteOk = true;
      });

    document
      .getElementById("voltarVendaLeite")
      .addEventListener("click", () => {
        telaConfirmacao.hidden = true;
        telaFormulario.hidden = false;
        conferenciaLeiteOk = false;
      });

    document
      .querySelectorAll('[data-abrir-modal="modalVendaLeiteColetiva"]')
      .forEach((botao) => {
        botao.addEventListener("click", () => {
          telaConfirmacao.hidden = true;
          telaFormulario.hidden = false;
        });
      });

    adicionarOrigemLeite();
  }

  const modalDetalhes = document.getElementById("modalDetalhesFinanceiro");
  const conteudoDetalhes = document.getElementById(
    "conteudoDetalhesFinanceiro",
  );
  const tituloDetalhes = document.getElementById("tituloDetalhesFinanceiro");

  function escaparHTML(valor) {
    return String(valor ?? "—").replace(/[&<>"']/g, function (caractere) {
      return {
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#039;",
      }[caractere];
    });
  }

  function moeda(valor) {
    return Number(valor || 0).toLocaleString("pt-BR", {
      style: "currency",
      currency: "BRL",
    });
  }

  function formatarData(data) {
    if (!data) {
      return "—";
    }

    const partes = String(data).substring(0, 10).split("-");

    if (partes.length !== 3) {
      return data;
    }

    return `${partes[2]}/${partes[1]}/${partes[0]}`;
  }

  function campoDetalhe(rotulo, valor) {
    return `
            <div class="financeiro-detalhe-campo">
                <span>${escaparHTML(rotulo)}</span>
                <strong>${escaparHTML(valor)}</strong>
            </div>
        `;
  }

  function tabelaItens(itens, tipo) {
    if (!Array.isArray(itens) || itens.length === 0) {
      return "<p>Nenhum item encontrado.</p>";
    }

    let cabecalho = "";
    let linhas = "";

    if (tipo === "compra_bovino") {
      cabecalho = `
                <tr>
                    <th>Brinco</th>
                    <th>Nome</th>
                    <th>Raça</th>
                    <th>Sexo</th>
                    <th>Lote</th>
                    <th>Valor</th>
                </tr>
            `;

      linhas = itens
        .map(function (item) {
          return `
                    <tr>
                        <td>${escaparHTML(item.brinco)}</td>
                        <td>${escaparHTML(item.nome)}</td>
                        <td>${escaparHTML(item.raca)}</td>
                        <td>${escaparHTML(item.sexo)}</td>
                        <td>${escaparHTML(item.lote)}</td>
                        <td>${moeda(item.valor)}</td>
                    </tr>
                `;
        })
        .join("");
    } else {
      cabecalho = `
                <tr>
                    <th>Produto</th>
                    <th>Quantidade</th>
                    <th>Unidade</th>
                    <th>Valor unitário</th>
                    <th>Total</th>
                </tr>
            `;

      linhas = itens
        .map(function (item) {
          return `
                    <tr>
                        <td>${escaparHTML(item.nome)}</td>
                        <td>${escaparHTML(item.quantidade)}</td>
                        <td>${escaparHTML(item.unidade)}</td>
                        <td>${moeda(item.valor_unitario)}</td>
                        <td>${moeda(item.valor)}</td>
                    </tr>
                `;
        })
        .join("");
    }

    return `
            <div class="financeiro-detalhe-tabela-wrapper">
                <table class="financeiro-detalhe-tabela">
                    <thead>${cabecalho}</thead>
                    <tbody>${linhas}</tbody>
                </table>
            </div>
        `;
  }

  function montarDetalhes(lancamento) {
    const detalhes = lancamento.detalhes || {};

    const tipo = lancamento.tipo;

    let html = `
            <div class="financeiro-detalhe-grade">
                ${campoDetalhe("Data", formatarData(lancamento.data))}
                ${campoDetalhe("Valor total", moeda(lancamento.valor))}
        `;

    if (tipo === "compra_bovino" || tipo === "compra_produto") {
      const titulo =
        tipo === "compra_bovino" ? "Compra de bovinos" : "Compra de produtos";

      tituloDetalhes.textContent = titulo;

      html += `
                ${campoDetalhe("Fornecedor", detalhes.fornecedor_nome)}
                ${campoDetalhe("CPF/CNPJ", detalhes.fornecedor_cpf_cnpj)}
                ${campoDetalhe("Nota fiscal", detalhes.nota_fiscal)}
                ${campoDetalhe("Pagamento", detalhes.forma_pagamento)}
                ${campoDetalhe("Código da compra", detalhes.codigo_compra)}
                </div>
                <h4>Itens adquiridos</h4>
                ${tabelaItens(detalhes.itens, tipo)}
            `;
    } else if (tipo === "venda_bovino" || tipo === "venda_leite") {
      tituloDetalhes.textContent =
        tipo === "venda_bovino"
          ? "Detalhes da venda de bovino"
          : "Detalhes da venda de leite";

      html += `
                ${campoDetalhe("Comprador", detalhes.comprador_nome)}
                ${campoDetalhe("CPF/CNPJ", detalhes.comprador_cpf_cnpj)}
                ${campoDetalhe("Nota fiscal", detalhes.nota_fiscal)}
                ${campoDetalhe("Pagamento", detalhes.forma_pagamento)}
            `;

      if (tipo === "venda_bovino") {
        html += `
                    ${campoDetalhe("Brinco", detalhes.brinco)}
                    ${campoDetalhe("Animal", detalhes.nome_bovino)}
                    ${campoDetalhe("Raça", detalhes.raca)}
                    ${campoDetalhe("Sexo", detalhes.sexo)}
                    ${campoDetalhe("Lote", detalhes.lote)}
                    ${campoDetalhe("Peso final", detalhes.peso_final ? `${detalhes.peso_final} kg` : "—")}
                    ${campoDetalhe("Destino", detalhes.destino)}
                `;
      } else {
        html += `
                    ${campoDetalhe("Quantidade vendida", `${detalhes.quant_leite || 0} litros`)}
                    ${campoDetalhe("Destino", detalhes.destino)}
                `;
      }

      html += `
                </div>
                <h4>Observações</h4>
                <p>${escaparHTML(detalhes.observacoes)}</p>
            `;
    } else {
      tituloDetalhes.textContent = "Detalhes da despesa";

      html += `
                ${campoDetalhe("Categoria", detalhes.categoria)}
                ${campoDetalhe("Descrição", detalhes.descricao)}
                ${campoDetalhe("Animal relacionado", detalhes.brinco)}
                ${campoDetalhe("Nota fiscal", detalhes.nota_fiscal)}
                </div>
            `;
    }

    conteudoDetalhes.innerHTML = html;

    abrirModal("modalDetalhesFinanceiro");
  }

  document
    .querySelectorAll("[data-detalhes-financeiro]")
    .forEach(function (botao) {
      botao.addEventListener("click", function () {
        try {
          const lancamento = JSON.parse(botao.dataset.detalhesFinanceiro);

          montarDetalhes(lancamento);
        } catch (erro) {
          console.error("Erro ao abrir detalhes financeiros:", erro);
        }
      });
    });

  // =====================================================
  // ADICIONAR E REMOVER BOVINOS NA COMPRA
  // =====================================================

  const listaAnimais = document.getElementById("listaAnimaisCompra");
  const modeloAnimal = document.getElementById("modeloAnimalCompra");
  const botaoAdicionar = document.getElementById("adicionarAnimal");

  const quantidadeAnimais = document.getElementById("quantidadeAnimais");
  const valorTotalCompra = document.getElementById("valorTotalCompra");

  const formulario = document.getElementById("formCompraBovinos");

  if (
    !listaAnimais ||
    !modeloAnimal ||
    !botaoAdicionar ||
    !quantidadeAnimais ||
    !valorTotalCompra ||
    !formulario
  ) {
    return;
  }

  let proximoIndice = 0;

  function atualizarResumo() {
    const cards = listaAnimais.querySelectorAll(".financeiro-animal-card");

    let total = 0;

    cards.forEach(function (card, indice) {
      const numero = card.querySelector("[data-numero-animal]");

      if (numero) {
        numero.textContent = indice + 1;
      }

      const campoValor = card.querySelector('[name$="[valor_compra]"]');

      if (campoValor) {
        const valor = parseFloat(campoValor.value);

        if (Number.isFinite(valor)) {
          total += valor;
        }
      }
    });

    quantidadeAnimais.textContent = cards.length;

    valorTotalCompra.textContent = moeda(total);
  }

  function atualizarCamposFemininos(card) {
    const sexo = card.querySelector("[data-sexo-animal]");

    const camposFemininos = card.querySelectorAll("[data-campo-femea]");

    if (!sexo) {
      return;
    }

    const feminino = sexo.value === "feminino";

    camposFemininos.forEach(function (campo) {
      campo.hidden = !feminino;

      campo.querySelectorAll("select").forEach(function (controle) {
        controle.disabled = !feminino;
      });
    });
  }

  function adicionarAnimal() {
    const indice = proximoIndice++;

    const conteudo = modeloAnimal.innerHTML.replace(/__INDEX__/g, indice);

    const temporario = document.createElement("div");
    temporario.innerHTML = conteudo.trim();

    const card = temporario.firstElementChild;

    if (!card) {
      return;
    }

    listaAnimais.appendChild(card);

    card
      .querySelector("[data-remover-animal]")
      .addEventListener("click", function () {
        card.remove();
        atualizarResumo();
      });

    card
      .querySelector("[data-sexo-animal]")
      .addEventListener("change", function () {
        atualizarCamposFemininos(card);
      });

    card.addEventListener("input", atualizarResumo);

    atualizarCamposFemininos(card);
    atualizarResumo();
  }

  botaoAdicionar.addEventListener("click", adicionarAnimal);

  formulario.addEventListener("reset", function () {
    setTimeout(function () {
      listaAnimais.innerHTML = "";
      proximoIndice = 0;

      adicionarAnimal();

      const dataCompra = document.getElementById("dataCompra");

      if (dataCompra) {
        dataCompra.value = new Date().toISOString().slice(0, 10);
      }
    }, 0);
  });

  // =====================================================
  // ADICIONAR E REMOVER PRODUTOS NA COMPRA
  // =====================================================

  const listaProdutos = document.getElementById("listaProdutosCompra");

  const modeloProduto = document.getElementById("modeloProdutoCompra");

  const botaoAdicionarProduto = document.getElementById(
    "adicionarProdutoCompra",
  );

  const quantidadeProdutos = document.getElementById(
    "quantidadeProdutosCompra",
  );

  const valorTotalProdutos = document.getElementById(
    "valorTotalProdutosCompra",
  );

  const formularioProdutos = document.getElementById("formCompraProdutos");

  if (
    listaProdutos &&
    modeloProduto &&
    botaoAdicionarProduto &&
    quantidadeProdutos &&
    valorTotalProdutos &&
    formularioProdutos
  ) {
    let proximoIndiceProduto = 0;

    function atualizarResumoProdutos() {
      const cards = listaProdutos.querySelectorAll(".financeiro-produto-card");

      let total = 0;

      cards.forEach(function (card, indice) {
        const numero = card.querySelector("[data-numero-produto]");

        if (numero) {
          numero.textContent = indice + 1;
        }

        const quantidade =
          parseFloat(card.querySelector('[name$="[quantidade]"]').value) || 0;

        const valorUnitario =
          parseFloat(card.querySelector('[name$="[valor_unitario]"]').value) ||
          0;

        total += quantidade * valorUnitario;
      });

      quantidadeProdutos.textContent = cards.length;

      valorTotalProdutos.textContent = total.toLocaleString("pt-BR", {
        style: "currency",
        currency: "BRL",
      });
    }

    function atualizarInfoProduto(card) {
      const select = card.querySelector("[data-selecao-produto]");
      const info = card.querySelector("[data-info-produto]");
      const labelValor = card.querySelector("[data-label-valor-unitario]");

      if (!select || !info || !labelValor) {
        return;
      }

      const opcao = select.selectedOptions[0];

      if (!opcao || !opcao.value) {
        info.textContent = "Selecione um produto para consultar o saldo atual.";

        labelValor.textContent = "Valor unitário (R$) *";

        return;
      }

      const unidade = opcao.dataset.unidade || "";

      const saldo = parseFloat(opcao.dataset.saldo) || 0;

      const unidades = {
        kg: "kg",
        litros: "litro",
        doses: "dose",
        unidades: "unidade",
        frascos: "frasco",
        fardo: "fardo",
      };

      const unidadeExibicao = unidades[unidade] || unidade;

      const saldoFormatado = saldo.toLocaleString("pt-BR", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
      });

      info.textContent = "Saldo atual: " + saldoFormatado + " " + unidade;

      labelValor.textContent = "Valor unitário (R$/" + unidadeExibicao + ") *";
    }

    function adicionarProduto() {
      const indice = proximoIndiceProduto++;

      const conteudo = modeloProduto.innerHTML.replace(/__INDEX__/g, indice);

      const temporario = document.createElement("div");

      temporario.innerHTML = conteudo.trim();

      const card = temporario.firstElementChild;

      if (!card) {
        console.error("Não foi possível criar o cartão do produto.");
        return;
      }

      listaProdutos.appendChild(card);

      const botaoRemover = card.querySelector("[data-remover-produto]");

      botaoRemover.addEventListener("click", function () {
        card.remove();

        atualizarResumoProdutos();
      });

      const select = card.querySelector("[data-selecao-produto]");

      select.addEventListener("change", function () {
        atualizarInfoProduto(card);
      });

      card.addEventListener("input", atualizarResumoProdutos);

      atualizarInfoProduto(card);

      atualizarResumoProdutos();
    }

    botaoAdicionarProduto.addEventListener("click", adicionarProduto);

    formularioProdutos.addEventListener("submit", function (event) {
      const quantidade = listaProdutos.querySelectorAll(
        ".financeiro-produto-card",
      ).length;

      if (quantidade === 0) {
        alert("Adicione pelo menos um produto à compra.");
      }
    });

    formularioProdutos.addEventListener("reset", function () {
      setTimeout(function () {
        listaProdutos.innerHTML = "";

        proximoIndiceProduto = 0;

        adicionarProduto();

        const data = document.getElementById("dataCompraProdutos");

        if (data) {
          const agora = new Date();
          const ano = agora.getFullYear();
          const mes = String(agora.getMonth() + 1).padStart(2, "0");
          const dia = String(agora.getDate()).padStart(2, "0");

          data.value = `${ano}-${mes}-${dia}`;
        }
      }, 0);
    });

    // Cria o primeiro item automaticamente.
    adicionarProduto();
  }

  adicionarAnimal();
});
