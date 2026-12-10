CREATE DATABASE IF NOT EXISTS `minus` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `minus`;

-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 16/11/2026 às 13:50
-- Versão do servidor: 10.4.32-MariaDB
-- Versão do PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;


--
-- Estrutura para tabela `agenda`
--
CREATE TABLE `agenda` (
  `id` int(11) NOT NULL,
  `id_bovino` int(11) DEFAULT NULL,
  `id_usuario` int(11) DEFAULT NULL,
  `id_produto_vacina` int(11) DEFAULT NULL,
  `titulo` text DEFAULT NULL,
  `tipo_agenda` enum('vacinacao','parto','pesagem','doenca','venda','morte','outro') NOT NULL,
  `data_agenda` date NOT NULL,
  `descricao` text DEFAULT NULL,
  `horario` time DEFAULT NULL,
  `local` text DEFAULT NULL,
  `via_aplicacao` enum('IM','SC','IV','ID') DEFAULT NULL,
  `local_aplicacao` enum('pescoco','garupa','axilar','outro') DEFAULT NULL,
  `lote_vacina` varchar(100) DEFAULT NULL,
  `quantidade_estoque` decimal(8,2) DEFAULT NULL,
  `quant_aplicada_prevista` decimal(8,2) DEFAULT NULL,
  `unidade_medida_prevista` enum('ml','dose') NOT NULL DEFAULT 'dose',
  `proxima_dose` date DEFAULT NULL,
  `status_vacinacao` enum('pendente','aplicada','cancelada') NOT NULL DEFAULT 'pendente',
  `concluido` tinyint(1) DEFAULT 0,
  `data_conclusao` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--

-- --------------------------------------------------------

--
-- Estrutura para tabela `alimentacao`
--

CREATE TABLE `alimentacao` (
  `id` int(11) NOT NULL,
  `id_bovino` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `tipo_alimento` varchar(100) NOT NULL,
  `quantidade` decimal(8,2) NOT NULL,
  `unidade_medida` enum('kg','gramas','litros') NOT NULL,
  `data_trato` date NOT NULL,
  `turno` enum('manha','tarde','noite') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--

-- --------------------------------------------------------

--
-- Estrutura para tabela `bovinos`
--

CREATE TABLE `bovinos` (
  `id` int(11) NOT NULL,
  `brinco` varchar(100) NOT NULL,
  `nome` varchar(100) DEFAULT NULL,
  `raca` varchar(100) NOT NULL,
  `sexo` enum('masculino','feminino') NOT NULL,
  `fase` enum('recem-nascido','desmame','recria','terminacao','adulto') NOT NULL,
  `data_nasc` date NOT NULL,
  `local_nascimento` varchar(100) DEFAULT NULL,
  `id_pai` int(11) DEFAULT NULL,
  `id_mae` int(11) DEFAULT NULL,
  `estado` enum('vivo','falecido','vendido') DEFAULT 'vivo',
  `funcao` enum('corte','reprodutor','leiteira') DEFAULT NULL,
  `status_reprodutivo` enum('vazia','prenha','lactacao','seca') DEFAULT 'vazia',
  `status_lactacao` enum('nao_lactante','lactando','seca') NOT NULL DEFAULT 'nao_lactante',
  `fertilidade` decimal(5,2) DEFAULT 0.00,
  `metodo_nascimento` enum('inseminacao','monta_natural') DEFAULT NULL,
  `origem` enum('nascido_na_propriedade','comprado','transferido') NOT NULL DEFAULT 'nascido_na_propriedade',
  `ativo` tinyint(1) DEFAULT 1,
  `id_usuario` int(11) NOT NULL,
  `id_lote` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--

-- --------------------------------------------------------

--
-- Estrutura para tabela `categorias_estoque`
--

CREATE TABLE `categorias_estoque` (
  `id` int(11) NOT NULL,
  `nome` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--

-- --------------------------------------------------------

--
-- Estrutura para tabela `custos`
--

CREATE TABLE `custos` (
  `id` int(11) NOT NULL,
  `id_bovino` int(11) DEFAULT NULL,
  `id_usuario` int(11) DEFAULT NULL,
  `data_custo` date NOT NULL,
  `tipo_custo` enum('veterinario','alimentacao','medicamento','vacina','mao_obra','outro') NOT NULL,
  `descricao` varchar(200) NOT NULL,
  `valor` decimal(10,2) NOT NULL,
  `nota_fiscal` varchar(50) DEFAULT NULL,
  `tipo_registro` enum('despesa','compra_produto','compra_bovino') NOT NULL DEFAULT 'despesa',
  `codigo_compra` char(32) DEFAULT NULL,
  `id_produto` int(11) DEFAULT NULL,
  `quantidade` decimal(10,2) DEFAULT NULL,
  `valor_unitario` decimal(10,2) DEFAULT NULL,
  `fornecedor_nome` varchar(100) DEFAULT NULL,
  `fornecedor_cpf_cnpj` varchar(18) DEFAULT NULL,
  `forma_pagamento` enum('dinheiro','pix','boleto','cheque','transferencia') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--

-- --------------------------------------------------------

--
-- Estrutura para tabela `historico_peso`
--

CREATE TABLE `historico_peso` (
  `id` int(11) NOT NULL,
  `id_bovino` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `peso_registrado` decimal(8,2) NOT NULL,
  `data_pesagem` date NOT NULL,
  `unidade_medida` enum('kg','tonelada') NOT NULL,
  `fase` enum('nascimento','desmame','recria','terminacao','adulto') NOT NULL,
  `observacoes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--

-- --------------------------------------------------------

--
-- Estrutura para tabela `logs_acesso`
--

CREATE TABLE `logs_acesso` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `ip` varchar(45) NOT NULL,
  `data_hora` datetime NOT NULL DEFAULT current_timestamp(),
  `acao` varchar(255) NOT NULL,
  `sucesso` tinyint(1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--

-- --------------------------------------------------------

--
-- Estrutura para tabela `lote`
--

CREATE TABLE `lote` (
  `id` int(11) NOT NULL,
  `nome` varchar(100) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `sistema` tinyint(1) DEFAULT 0,
  `data_criacao` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--

-- --------------------------------------------------------

--
-- Estrutura para tabela `movimentacao_estoque`
--

CREATE TABLE `movimentacao_estoque` (
  `id` int(11) NOT NULL,
  `id_produto` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `tipo_movimentacao` enum('entrada','saida','descarte') NOT NULL,
  `quantidade` decimal(10,2) NOT NULL,
  `valor_unitario` decimal(10,2) DEFAULT NULL,
  `data_movimentacao` timestamp NOT NULL DEFAULT current_timestamp(),
  `observacoes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--

-- --------------------------------------------------------

--
-- Estrutura para tabela `producao_leite`
--

CREATE TABLE `producao_leite` (
  `id` int(11) NOT NULL,
  `id_bovino` int(11) NOT NULL,
  `id_usuario` int(11) DEFAULT NULL,
  `data_coleta` date NOT NULL,
  `litros` decimal(8,2) NOT NULL,
  `periodo` enum('manha','tarde','noite') NOT NULL,
  `qualidade` enum('normal','mastite','sangue','aguado') DEFAULT 'normal',
  `observacoes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--

-- --------------------------------------------------------

--
-- Estrutura para tabela `produtos`
--

CREATE TABLE `produtos` (
  `id` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `id_categoria` int(11) NOT NULL,
  `nome` varchar(100) NOT NULL,
  `quantidade` int(11) NOT NULL,
  `unidade_medida` enum('kg','litros','doses','unidades','frascos','fardo') NOT NULL,
  `estoque_minimo` decimal(10,2) DEFAULT 0.00,
  `estoque_atual` decimal(10,2) DEFAULT 0.00,
  `ativo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--

-- --------------------------------------------------------

--
-- Estrutura para tabela `reproducao`
--

CREATE TABLE `reproducao` (
  `id` int(11) NOT NULL,
  `id_vaca` int(11) NOT NULL,
  `id_touro` int(11) DEFAULT NULL,
  `id_usuario` int(11) NOT NULL,
  `tipo_procedimento` enum('inseminacao','monta_natural') DEFAULT NULL,
  `data_procedimento` date NOT NULL,
  `data_prevista_parto` date GENERATED ALWAYS AS (`data_procedimento` + interval 282 day) STORED,
  `data_confirmacao` date DEFAULT NULL,
  `metodo_confirmacao` enum('ultrassom','palpacao','teste_quimico') DEFAULT NULL,
  `status_resultado` enum('sucesso','falha','natimorto','aborto','aguardando') DEFAULT 'aguardando',
  `data_parto` date DEFAULT NULL,
  `numero_crias` int(11) DEFAULT 1,
  `observacoes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--

-- --------------------------------------------------------

--
-- Estrutura para tabela `tentativas_login`
--

CREATE TABLE `tentativas_login` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `ip` varchar(45) NOT NULL,
  `data_hora` datetime NOT NULL DEFAULT current_timestamp(),
  `usuario_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `tokens_recuperacao`
--

CREATE TABLE `tokens_recuperacao` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `token` varchar(255) NOT NULL,
  `data_expiracao` datetime NOT NULL,
  `usado` tinyint(1) NOT NULL DEFAULT 0,
  `data_criacao` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `tratamentos`
--

CREATE TABLE `tratamentos` (
  `id` int(11) NOT NULL,
  `id_bovino` int(11) NOT NULL,
  `id_usuario` int(11) DEFAULT NULL,
  `doenca_diagnosticada` varchar(100) NOT NULL,
  `medicamento` varchar(100) NOT NULL,
  `data_inicio` date NOT NULL,
  `data_fim` date DEFAULT NULL,
  `dosagem` varchar(50) DEFAULT NULL,
  `via_aplicacao` enum('oral','injetavel','topico','outro') DEFAULT NULL,
  `custo` decimal(8,2) DEFAULT NULL,
  `observacoes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--

-- --------------------------------------------------------

--
-- Estrutura para tabela `usuario`
--

CREATE TABLE `usuario` (
  `id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `cpf` char(11) NOT NULL,
  `nome` varchar(100) NOT NULL,
  `senha` varchar(255) NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `telefone` varchar(15) DEFAULT NULL,
  `ativo` tinyint(1) DEFAULT 1,
  `data_cadastro` timestamp NOT NULL DEFAULT current_timestamp(),
  `ultimo_login` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--

--
-- Acionadores `usuario`
--


-- --------------------------------------------------------

--
-- Estrutura para tabela `vacinacao`
--

CREATE TABLE `vacinacao` (
  `id` int(11) NOT NULL,
  `id_bovino` int(11) NOT NULL,
  `id_usuario` int(11) DEFAULT NULL,
  `nome_vacina` varchar(100) NOT NULL,
  `data_aplicacao` date NOT NULL,
  `proxima_dose` date DEFAULT NULL,
  `lote` varchar(100) DEFAULT NULL,
  `local_aplicacao` enum('pescoco','garupa','axilar','outro') DEFAULT NULL,
  `via_aplicacao` enum('IM','SC','IV','ID') NOT NULL,
  `quant_aplicada` decimal(8,2) DEFAULT NULL,
  `unidade_medida` enum('ml','dose') DEFAULT 'ml',
  `observacoes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--

-- --------------------------------------------------------

--
-- Estrutura para tabela `vendas`
--

CREATE TABLE `vendas` (
  `id` int(11) NOT NULL,
  `tipo_venda` enum('bovino','leite') DEFAULT NULL,
  `quant_leite` int(11) DEFAULT NULL,
  `quant_boi` int(11) DEFAULT NULL,
  `id_bovino` int(11) DEFAULT NULL,
  `id_produto` int(11) DEFAULT NULL,
  `quantidade_produto` decimal(10,2) DEFAULT NULL,
  `id_usuario` int(11) NOT NULL,
  `data_venda` date NOT NULL,
  `valor_venda` decimal(10,2) NOT NULL,
  `valor_unitario` decimal(10,2) DEFAULT NULL,
  `peso_final` decimal(8,2) DEFAULT NULL,
  `destino` varchar(100) DEFAULT NULL,
  `comprador_nome` varchar(100) DEFAULT NULL,
  `comprador_cpf_cnpj` varchar(18) DEFAULT NULL,
  `nota_fiscal` varchar(50) DEFAULT NULL,
  `codigo_venda` char(32) DEFAULT NULL,
  `descricao_item` varchar(150) DEFAULT NULL,
  `forma_pagamento` enum('dinheiro','pix','boleto','cheque','transferencia') DEFAULT NULL,
  `observacoes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--

--
-- Índices para tabelas despejadas
--

--
-- Índices de tabela `agenda`
--
ALTER TABLE `agenda`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_agenda_id_bovino` (`id_bovino`),
  ADD KEY `fk_agenda_id_usuario` (`id_usuario`),
  ADD KEY `fk_agenda_id_produto_vacina` (`id_produto_vacina`);

--
-- Índices de tabela `alimentacao`
--
ALTER TABLE `alimentacao`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_alimentacao_id_bovino` (`id_bovino`),
  ADD KEY `fk_alimentacao_id_usuario` (`id_usuario`);

--
-- Índices de tabela `bovinos`
--
ALTER TABLE `bovinos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_bovinos_usuario_brinco` (`id_usuario`,`brinco`),
  ADD KEY `fk_bovinos_id_lote` (`id_lote`),
  ADD KEY `fk_bovinos_id_pai` (`id_pai`),
  ADD KEY `fk_bovinos_id_mae` (`id_mae`);

--
-- Índices de tabela `categorias_estoque`
--
ALTER TABLE `categorias_estoque`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `custos`
--
ALTER TABLE `custos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_custos_id_bovino` (`id_bovino`),
  ADD KEY `fk_custos_id_usuario` (`id_usuario`),
  ADD KEY `fk_custos_id_produto` (`id_produto`);

--
-- Índices de tabela `historico_peso`
--
ALTER TABLE `historico_peso`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_historico_peso_id_bovino` (`id_bovino`),
  ADD KEY `fk_historico_peso_id_usuario` (`id_usuario`);

--
-- Índices de tabela `logs_acesso`
--
ALTER TABLE `logs_acesso`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_logs_acesso_usuario_id` (`usuario_id`);

--
-- Índices de tabela `lote`
--
ALTER TABLE `lote`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_lote_usuario_id` (`usuario_id`);

--
-- Índices de tabela `movimentacao_estoque`
--
ALTER TABLE `movimentacao_estoque`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_movimentacao_estoque_id_produto` (`id_produto`),
  ADD KEY `fk_movimentacao_estoque_id_usuario` (`id_usuario`);

--
-- Índices de tabela `producao_leite`
--
ALTER TABLE `producao_leite`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_ordenha_bovino_data_periodo` (`id_bovino`,`data_coleta`,`periodo`),
  ADD KEY `fk_producao_leite_id_usuario` (`id_usuario`);

--
-- Índices de tabela `produtos`
--
ALTER TABLE `produtos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_produtos_id_usuario` (`id_usuario`),
  ADD KEY `fk_produtos_id_categoria` (`id_categoria`);

--
-- Índices de tabela `reproducao`
--
ALTER TABLE `reproducao`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_reproducao_id_vaca` (`id_vaca`),
  ADD KEY `fk_reproducao_id_touro` (`id_touro`),
  ADD KEY `fk_reproducao_id_usuario` (`id_usuario`);

--
-- Índices de tabela `tentativas_login`
--
ALTER TABLE `tentativas_login`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_tentativas_login_usuario_id` (`usuario_id`);

--
-- Índices de tabela `tokens_recuperacao`
--
ALTER TABLE `tokens_recuperacao`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_tokens_recuperacao_usuario_id` (`usuario_id`);

--
-- Índices de tabela `tratamentos`
--
ALTER TABLE `tratamentos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_tratamentos_id_bovino` (`id_bovino`),
  ADD KEY `fk_tratamentos_id_usuario` (`id_usuario`);

--
-- Índices de tabela `usuario`
--
ALTER TABLE `usuario`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_usuario_email` (`email`),
  ADD UNIQUE KEY `uq_usuario_cpf` (`cpf`);

--
-- Índices de tabela `vacinacao`
--
ALTER TABLE `vacinacao`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_vacinacao_id_bovino` (`id_bovino`),
  ADD KEY `fk_vacinacao_id_usuario` (`id_usuario`);

--
-- Índices de tabela `vendas`
--
ALTER TABLE `vendas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_vendas_id_bovino` (`id_bovino`),
  ADD KEY `fk_vendas_id_produto` (`id_produto`),
  ADD KEY `fk_vendas_id_usuario` (`id_usuario`);

--
-- AUTO_INCREMENT para tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `agenda`
--
ALTER TABLE `agenda`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=258;

--
-- AUTO_INCREMENT de tabela `alimentacao`
--
ALTER TABLE `alimentacao`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2048;

--
-- AUTO_INCREMENT de tabela `bovinos`
--
ALTER TABLE `bovinos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=129;

--
-- AUTO_INCREMENT de tabela `categorias_estoque`
--
ALTER TABLE `categorias_estoque`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de tabela `custos`
--
ALTER TABLE `custos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=271;

--
-- AUTO_INCREMENT de tabela `historico_peso`
--
ALTER TABLE `historico_peso`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=513;

--
-- AUTO_INCREMENT de tabela `logs_acesso`
--
ALTER TABLE `logs_acesso`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT de tabela `lote`
--
ALTER TABLE `lote`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT de tabela `movimentacao_estoque`
--
ALTER TABLE `movimentacao_estoque`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=255;

--
-- AUTO_INCREMENT de tabela `producao_leite`
--
ALTER TABLE `producao_leite`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4096;

--
-- AUTO_INCREMENT de tabela `produtos`
--
ALTER TABLE `produtos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=63;

--
-- AUTO_INCREMENT de tabela `reproducao`
--
ALTER TABLE `reproducao`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=71;

--
-- AUTO_INCREMENT de tabela `tentativas_login`
--
ALTER TABLE `tentativas_login`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `tokens_recuperacao`
--
ALTER TABLE `tokens_recuperacao`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `tratamentos`
--
ALTER TABLE `tratamentos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=64;

--
-- AUTO_INCREMENT de tabela `usuario`
--
ALTER TABLE `usuario`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de tabela `vacinacao`
--
ALTER TABLE `vacinacao`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=128;

--
-- AUTO_INCREMENT de tabela `vendas`
--
ALTER TABLE `vendas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=131;

--
-- Restrições para tabelas despejadas
--

--
-- Restrições para tabelas `agenda`
--
ALTER TABLE `agenda`
  ADD CONSTRAINT `fk_agenda_id_bovino` FOREIGN KEY (`id_bovino`) REFERENCES `bovinos` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_agenda_id_produto_vacina` FOREIGN KEY (`id_produto_vacina`) REFERENCES `produtos` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_agenda_id_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Restrições para tabelas `alimentacao`
--
ALTER TABLE `alimentacao`
  ADD CONSTRAINT `fk_alimentacao_id_bovino` FOREIGN KEY (`id_bovino`) REFERENCES `bovinos` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_alimentacao_id_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id`) ON UPDATE CASCADE;

--
-- Restrições para tabelas `bovinos`
--
ALTER TABLE `bovinos`
  ADD CONSTRAINT `fk_bovinos_id_lote` FOREIGN KEY (`id_lote`) REFERENCES `lote` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_bovinos_id_mae` FOREIGN KEY (`id_mae`) REFERENCES `bovinos` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_bovinos_id_pai` FOREIGN KEY (`id_pai`) REFERENCES `bovinos` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_bovinos_id_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id`) ON UPDATE CASCADE;

--
-- Restrições para tabelas `custos`
--
ALTER TABLE `custos`
  ADD CONSTRAINT `fk_custos_id_bovino` FOREIGN KEY (`id_bovino`) REFERENCES `bovinos` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_custos_id_produto` FOREIGN KEY (`id_produto`) REFERENCES `produtos` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_custos_id_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Restrições para tabelas `historico_peso`
--
ALTER TABLE `historico_peso`
  ADD CONSTRAINT `fk_historico_peso_id_bovino` FOREIGN KEY (`id_bovino`) REFERENCES `bovinos` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_historico_peso_id_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id`) ON UPDATE CASCADE;

--
-- Restrições para tabelas `logs_acesso`
--
ALTER TABLE `logs_acesso`
  ADD CONSTRAINT `fk_logs_acesso_usuario_id` FOREIGN KEY (`usuario_id`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Restrições para tabelas `lote`
--
ALTER TABLE `lote`
  ADD CONSTRAINT `fk_lote_usuario_id` FOREIGN KEY (`usuario_id`) REFERENCES `usuario` (`id`) ON UPDATE CASCADE;

--
-- Restrições para tabelas `movimentacao_estoque`
--
ALTER TABLE `movimentacao_estoque`
  ADD CONSTRAINT `fk_movimentacao_estoque_id_produto` FOREIGN KEY (`id_produto`) REFERENCES `produtos` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_movimentacao_estoque_id_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id`) ON UPDATE CASCADE;

--
-- Restrições para tabelas `producao_leite`
--
ALTER TABLE `producao_leite`
  ADD CONSTRAINT `fk_producao_leite_id_bovino` FOREIGN KEY (`id_bovino`) REFERENCES `bovinos` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_producao_leite_id_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Restrições para tabelas `produtos`
--
ALTER TABLE `produtos`
  ADD CONSTRAINT `fk_produtos_id_categoria` FOREIGN KEY (`id_categoria`) REFERENCES `categorias_estoque` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_produtos_id_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id`) ON UPDATE CASCADE;

--
-- Restrições para tabelas `reproducao`
--
ALTER TABLE `reproducao`
  ADD CONSTRAINT `fk_reproducao_id_touro` FOREIGN KEY (`id_touro`) REFERENCES `bovinos` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reproducao_id_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reproducao_id_vaca` FOREIGN KEY (`id_vaca`) REFERENCES `bovinos` (`id`) ON UPDATE CASCADE;

--
-- Restrições para tabelas `tentativas_login`
--
ALTER TABLE `tentativas_login`
  ADD CONSTRAINT `fk_tentativas_login_usuario_id` FOREIGN KEY (`usuario_id`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Restrições para tabelas `tokens_recuperacao`
--
ALTER TABLE `tokens_recuperacao`
  ADD CONSTRAINT `fk_tokens_recuperacao_usuario_id` FOREIGN KEY (`usuario_id`) REFERENCES `usuario` (`id`) ON UPDATE CASCADE;

--
-- Restrições para tabelas `tratamentos`
--
ALTER TABLE `tratamentos`
  ADD CONSTRAINT `fk_tratamentos_id_bovino` FOREIGN KEY (`id_bovino`) REFERENCES `bovinos` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tratamentos_id_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Restrições para tabelas `vacinacao`
--
ALTER TABLE `vacinacao`
  ADD CONSTRAINT `fk_vacinacao_id_bovino` FOREIGN KEY (`id_bovino`) REFERENCES `bovinos` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_vacinacao_id_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Restrições para tabelas `vendas`
--
ALTER TABLE `vendas`
  ADD CONSTRAINT `fk_vendas_id_bovino` FOREIGN KEY (`id_bovino`) REFERENCES `bovinos` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_vendas_id_produto` FOREIGN KEY (`id_produto`) REFERENCES `produtos` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_vendas_id_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id`) ON UPDATE CASCADE;

-- Dados iniciais do sistema
INSERT INTO `categorias_estoque` (`id`, `nome`) VALUES
(1, 'Rações e Alimentos'),
(2, 'Medicamentos e Vacinas'),
(3, 'Sementes e Fertilizantes'),
(4, 'Utensílios e Ferramentas'),
(5, 'Leite');

INSERT INTO `usuario` (`id`, `email`, `cpf`, `nome`, `senha`, `foto`, `telefone`, `ativo`, `data_cadastro`, `ultimo_login`) VALUES
(1, 'jotaepaulo@gmail.com', '11711186945', 'MinusAdm', '$2y$10$6VeRGpmKUIve3NmNV/HNke6aAHeHVhU7OexgqYyjP8gqVcDZY4dSG', NULL, '(33) 43434-3434', 1, '2026-11-16 12:32:54', NULL),
(2, '4540655883@estudante.sed.sc.gov.br', '12320433970', 'PAULO OTAVIO BIZ MANOEL', '$2y$10$ed7qHYrhMg2Rg6qSRsEvOODANQPk5jAoT/6wl6Ibb3ZaW2KXSmafO', 'public/uploads/perfil/dd3160964950a2349894335157f92fc9.jpg', '48984240177', 1, '2026-10-18 18:35:24', '2026-11-03 13:15:43');

INSERT INTO `lote` (`id`, `nome`, `usuario_id`, `sistema`, `data_criacao`) VALUES
(1, 'Lote Lactação Principal', 1, 1, '2026-11-16 12:32:54'),
(2, 'Lote Vacas Secas', 1, 1, '2026-11-16 12:32:54'),
(3, 'Lote Machos', 1, 1, '2026-11-16 12:32:54'),
(4, 'Lote Novinhas / Recria', 1, 1, '2026-11-16 12:32:54'),
(5, 'Bezerreiro / Maternidade', 1, 1, '2026-11-16 12:32:54'),
(6, 'Lote Descarte / Tratamento', 1, 1, '2026-11-16 12:32:54'),
(7, 'Lote Lactação Principal', 2, 1, '2026-11-16 12:32:54'),
(8, 'Lote Vacas Secas', 2, 1, '2026-11-16 12:32:54'),
(9, 'Lote Machos', 2, 1, '2026-11-16 12:32:54'),
(10, 'Lote Novinhas / Recria', 2, 1, '2026-11-16 12:32:54'),
(11, 'Bezerreiro / Maternidade', 2, 1, '2026-11-16 12:32:54'),
(12, 'Lote Descarte / Tratamento', 2, 1, '2026-11-16 12:32:54');

DELIMITER $$
CREATE TRIGGER `apos_inserir_usuario` AFTER INSERT ON `usuario` FOR EACH ROW BEGIN
    INSERT INTO lote (nome, usuario_id, sistema)
    VALUES
        ('Lote Lactação Principal', NEW.id, TRUE),
        ('Lote Vacas Secas', NEW.id, TRUE),
        ('Lote Machos', NEW.id, TRUE),
        ('Lote Novinhas / Recria', NEW.id, TRUE),
        ('Bezerreiro / Maternidade', NEW.id, TRUE),
        ('Lote Descarte / Tratamento', NEW.id, TRUE);
END
$$
DELIMITER ;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
