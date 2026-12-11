# Minus | Sistema de Gestão Agropecuária

<div align="center">

![PHP](https://img.shields.io/badge/PHP-8.2-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MariaDB](https://img.shields.io/badge/MariaDB-10.4-003545?style=for-the-badge&logo=mariadb&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)
![HTML5](https://img.shields.io/badge/HTML5-E34F26?style=for-the-badge&logo=html5&logoColor=white)
![CSS3](https://img.shields.io/badge/CSS3-1572B6?style=for-the-badge&logo=css3&logoColor=white)

**Tecnologia aplicada à gestão e produtividade no campo.**

[Sobre](#sobre-o-projeto) •
[Funcionalidades](#funcionalidades) •
[Tecnologias](#tecnologias-utilizadas) •
[Arquitetura](#arquitetura) •
[Instalação](#instalação) •
[Documentação](#documentação)

</div>

---

## Sobre o projeto

O Minus é um sistema web de gestão agropecuária
desenvolvido como Trabalho de Conclusão de Curso
do Ensino Médio Técnico.

O projeto surgiu da necessidade de facilitar o
gerenciamento de propriedades rurais, substituindo
registros manuais por uma plataforma centralizada,
organizada e de fácil utilização.

O sistema permite acompanhar informações relacionadas
ao rebanho, à produção leiteira, à reprodução, ao
estoque e às movimentações financeiras da propriedade.

## Objetivos

- Digitalizar os processos de gestão agropecuária;
- Reduzir o tempo necessário para registrar informações;
- Centralizar os dados da propriedade;
- Facilitar o acompanhamento da produtividade;
- Auxiliar o produtor na tomada de decisões;
- Automatizar processos administrativos.

## Funcionalidades

| Módulo | Descrição |
|---|---|
| Dashboard | Indicadores, tarefas e previsão do tempo |
| Rebanho | Cadastro e gerenciamento de bovinos |
| Ordenha | Registro individual e coletivo da produção leiteira |
| Reprodução | Acompanhamento dos processos reprodutivos |
| Agenda | Organização de atividades e vacinação |
| Estoque | Controle de produtos e movimentações |
| Financeiro | Controle de despesas, compras e vendas |
| Comercialização | Venda individual e coletiva de bovinos e leite |
| Relatórios | Visualização de informações, gráficos e impressão |
| Segurança | Autenticação e gerenciamento de acesso |

## Tecnologias utilizadas

### Front-end

- HTML5
- CSS3
- JavaScript
- Chart.js

### Back-end

- PHP 8.2
- PDO
- Composer

### Banco de dados

- MariaDB 10.4
- SQL

### Ambiente de desenvolvimento

- Visual Studio Code
- XAMPP
- Apache
- phpMyAdmin
- Git e GitHub

### Integrações

- Open-Meteo API

## Arquitetura

O sistema utiliza o padrão arquitetural MVC
(Model-View-Controller), que promove a separação
de responsabilidades e facilita a manutenção
e organização do código.

- Model: gerenciamento e acesso aos dados;
- View: apresentação das interfaces;
- Controller: processamento das solicitações
  e aplicação das regras de negócio.

## Segurança

O sistema utiliza recursos de segurança, como:

- Autenticação de usuários;
- Controle de sessões;
- Consultas parametrizadas com PDO;
- Validação de informações;
- Armazenamento de senhas por hash;
- Controle de tentativas de login;
- Recuperação de senha.

## Instalação

### Pré-requisitos

- PHP 8.2;
- MariaDB;
- Apache;
- XAMPP;
- Composer, quando necessário.

### Configuração

1. Clone ou baixe este repositório.
2. Coloque o projeto no diretório htdocs do XAMPP.
3. Inicie o Apache e o MySQL.
4. Acesse o phpMyAdmin.
5. Crie um banco de dados chamado minus.
6. Importe database/minus_estrutura.sql.
7. Configure as credenciais do banco de dados.
8. Instale as dependências, caso necessário.

### Acesso ao sistema

http://localhost/MinusTCC/

## Documentação

A documentação do projeto contempla:

- Documentação técnica;
- Requisitos funcionais e não funcionais;
- Diagramas de casos de uso;
- Diagramas de classes;
- Modelagem do banco de dados;
- Manual do usuário;
- Manual da API.

Consulte o diretório [docs](./docs).

## Desenvolvedores

Projeto desenvolvido como Trabalho de Conclusão
de Curso do Ensino Médio Técnico.

## Status do projeto

Versão acadêmica do sistema Minus.

---

<div align="center">

**MINUS — Tecnologia e gestão no agronegócio.**

</div>
