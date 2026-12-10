<?php
require_once __DIR__ . '/../controller/relatorios.php';
?>
<?php
require_once __DIR__ . '/../controller/includes/perfil_foto.php';
$fotoPerfilUrl = minusFotoPerfilUrl($user['foto'] ?? null);
?>

<!doctype html>
<html lang="pt-BR">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Minus | Relatórios</title>
  <link rel="stylesheet" href="<?php echo BASE_URL; ?>/public/css/cssPadrao.css">
  <link rel="stylesheet" href="<?php echo BASE_URL; ?>/public/css/cssRelatorios.css">
  <script src="<?php echo BASE_URL; ?>/public/js/scripts.js" defer></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js" defer></script>
  <script src="<?php echo BASE_URL; ?>/public/js/relatorios.js" defer></script>

</head>

<body>
  <aside class="NavBarLateral">
    <div>
      <div class="logo"><img src="<?php echo BASE_URL; ?>/public/img/MinusHorizontal.png" alt="Minus"></div>

        <ul class="NavBarLateral-menu">
                <li><a href="<?php echo BASE_URL; ?>/index.php">Início</a></li>
                <li><a href="<?php echo BASE_URL; ?>/view/bovinos.php"> Rebanho</a></li>
                <li><a href="<?php echo BASE_URL; ?>/view/ordenha.php">Ordenha</a></li>
                <li><a href="<?php echo BASE_URL; ?>/view/estoque.php">Estoque</a></li>
                <li><a href="<?php echo BASE_URL; ?>/view/reproducao.php">Reprodução</a></li>
                <li><a href="<?php echo BASE_URL; ?>/view/financeiro.php">Financeiro</a></li>
                <li class="active"><a href="<?php echo BASE_URL; ?>/view/relatorios.php">Relatórios</a></li>
                <li><a href="<?php echo BASE_URL; ?>/view/vacinacao.php">Vacinação</a></li>
                <li><a href="<?php echo BASE_URL; ?>/./controller/logout.php" style="color: #ffcccc;">Sair</a></li>
            </ul>
    </div>
  </aside>

  <div class="main-content">
        <header class="header">
            <div class="user-profile" onclick="abrirModalPerfil()" style="cursor: pointer;">
                <div class="user-avatar">
    <?php if ($fotoPerfilUrl !== ''): ?>
        <img class="foto-perfil-navbar"
             src="<?php echo htmlspecialchars($fotoPerfilUrl, ENT_QUOTES, 'UTF-8'); ?>"
             alt="Foto de perfil">
    <?php else: ?>
        <span class="avatar-sem-foto"><?php echo htmlspecialchars(mb_strtoupper(mb_substr($user['nome'] ?? 'U', 0, 1)), ENT_QUOTES, 'UTF-8'); ?></span>
    <?php endif; ?>
</div>
<div class="user-info">
                    <div class="user-name">
                        <?php echo htmlspecialchars($user['nome']); ?>
                    </div>
                </div>
            </div>
        </header>

    <main class="reports-layout">
      <section class="report-list panel">
        <div class="section-heading">
          <h2>Relatórios disponíveis</h2>
          <p>Selecione um relatório para consultar os dados.</p>
        </div>
        <?php foreach ($titleMap as $key => $label): ?>
          <a class="report-choice <?php echo $report === $key ? 'selected' : ''; ?>"
            href="?<?php echo $esc(http_build_query(['relatorio' => $key, 'inicio' => $start, 'fim' => $end, 'animal' => $animal])); ?>">
            <strong><?php echo $esc($label); ?></strong>
            <span>Consultar informações registradas no sistema.</span>
          </a>
        <?php endforeach; ?>
      </section>

      <section class="report-content">
        <div class="panel chart-panel">
          <div class="panel-top report-intro">
            <div>
              <h2><?php echo $esc($title); ?></h2>
              <p>Informações registradas na propriedade.</p>
              <div class="report-period">Período: <?php echo date('d/m/Y', strtotime($start)); ?> até <?php echo date('d/m/Y', strtotime($end)); ?></div>
            </div>
          </div>

          <form class="filters" method="get">
            <input type="hidden" name="relatorio" value="<?php echo $esc($report); ?>">
            <label>De <input type="date" name="inicio" value="<?php echo $esc($start); ?>"></label>
            <label>Até <input type="date" name="fim" value="<?php echo $esc($end); ?>"></label>
            <?php if ($showAnimalFilter): ?>
              <label>Animal
                <select name="animal">
                  <option value="0">Todos</option>
                  <?php foreach ($animals as $item): ?>
                    <option value="<?php echo (int) $item['id']; ?>" <?php echo $animal === (int) $item['id'] ? 'selected' : ''; ?>>
                      <?php echo $esc($item['brinco'] . ' — ' . ($item['nome'] ?: 'Sem nome')); ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </label>
            <?php endif; ?>
            <button class="action-btn primary" type="submit">Aplicar filtros</button>
          </form>

          <?php if ($error !== ''): ?>
            <p class="error"><?php echo $esc($error); ?></p>
          <?php endif; ?>

          <?php if ($summary): ?>
            <div class="metrics">
              <?php foreach ($summary as $label => $value): ?>
                <div><span><?php echo $esc($label); ?></span><strong><?php echo $esc($value); ?></strong></div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <?php foreach ($notes as $note): ?>
            <div class="report-note"><?php echo $esc($note); ?></div>
          <?php endforeach; ?>

          <?php
            $chartValues = $chart['datasets'][0]['data'] ?? [];
            $hasChartValues = is_array($chartValues) && count(array_filter(
                $chartValues,
                static fn($value) => is_numeric($value) && (float) $value != 0.0
            )) > 0;
          ?>
          <?php if ($chart && !empty($chart['labels']) && $hasChartValues): ?>
            <div class="chart-wrap"><canvas id="reportChart" aria-label="Gráfico do relatório" role="img"></canvas></div>
            <p id="chartMessage" class="chart-message" role="status" hidden></p>
            <script type="application/json" id="reportChartData"><?php
              echo json_encode(
                  $chart,
                  JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS |
                  JSON_HEX_AMP | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE
              );
            ?></script>
          <?php else: ?>
            <p class="chart-empty">Sem dados suficientes para exibir o gráfico com os filtros selecionados.</p>
          <?php endif; ?>
        </div>

        <?php foreach ($sections as $section): ?>
          <div class="panel table-panel">
            <div class="table-heading">
              <h2><?php echo $esc($section['heading']); ?></h2>
              <span><?php echo (int) $section['total_rows']; ?> registros (até 20 por página)</span>
            </div>
            <div class="table-scroll" tabindex="0" role="region" aria-label="Tabela do relatório: <?php echo $esc($section['heading']); ?>">
              <table>
                <thead>
                  <tr>
                    <?php foreach ($section['columns'] as $label => $field): ?>
                      <th><?php echo $esc($label); ?></th>
                    <?php endforeach; ?>
                  </tr>
                </thead>
                <tbody>
                  <?php if (!$section['rows']): ?>
                    <tr>
                      <td class="empty" colspan="<?php echo max(1, count($section['columns'])); ?>">Nenhum registro encontrado para os filtros selecionados.</td>
                    </tr>
                  <?php else: ?>
                    <?php foreach ($section['rows'] as $row): ?>
                      <tr>
                        <?php foreach ($section['columns'] as $field): ?>
                          <td><?php echo $esc($displayCell($field, $row[$field] ?? null)); ?></td>
                        <?php endforeach; ?>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
            <?php if ($section['total_pages'] > 1 && !$reportPrintAll): ?>
              <nav class="report-pagination" aria-label="Paginação: <?php echo $esc($section['heading']); ?>">
                <?php
                  $pageQuery = ['relatorio' => $report, 'inicio' => $start, 'fim' => $end, 'animal' => $animal];
                  $currentPage = (int) $section['page'];
                  $maxPage = (int) $section['total_pages'];
                ?>
                <?php if ($currentPage > 1): ?>
                  <a href="?<?php echo $esc(http_build_query($pageQuery + ['pagina' => $currentPage - 1])); ?>">Anterior</a>
                <?php endif; ?>
                <span>Página <?php echo $currentPage; ?> de <?php echo $maxPage; ?></span>
                <?php if ($currentPage < $maxPage): ?>
                  <a href="?<?php echo $esc(http_build_query($pageQuery + ['pagina' => $currentPage + 1])); ?>">Próxima</a>
                <?php endif; ?>
              </nav>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>

        <div class="report-actions">
          <span>Exportar relatório</span>
          <div class="action-buttons">
            <a class="action-btn" href="?<?php echo $esc($printQuery . '&export=csv'); ?>">CSV</a>
            <a class="action-btn" href="?<?php echo $esc($printQuery . '&export=excel'); ?>">Excel (CSV)</a>
            <a class="action-btn primary" href="?<?php echo $esc($printQuery . '&imprimir=todos'); ?>">Imprimir / Salvar PDF</a>
          </div>
        </div>
      </section>
    </main>
  </div>
  


 <!-- Modal Perfil -->
        <div id="modalPerfil" class="modal-overlay">

            <div class="modal-container modal-perfil">
                <div class="modal-header">
                    <div>
                        <h3>Informações pessoais</h3>
                        <p class="modal-subtitle">Atualize seus dados cadastrados no sistema.</p>
                    </div>
                    <button type="button" class="modal-close" onclick="fecharModalPerfil()">&times;</button>
                </div>

                <form action="<?php echo BASE_URL; ?>/controller/atualizar_perfil.php" method="POST" enctype="multipart/form-data">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo htmlspecialchars(generateCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="modal-body modal-perfil-body">

                        <!-- Coluna Esquerda: Foto de Perfil -->
                        <div class="profile-avatar-section">
                            <div class="profile-avatar-wrapper">
    <span id="avatarIcon" class="avatar-sem-foto" <?php echo $fotoPerfilUrl !== '' ? 'style="display:none"' : ''; ?>>
        <?php echo htmlspecialchars(mb_strtoupper(mb_substr($user['nome'] ?? 'U', 0, 1)), ENT_QUOTES, 'UTF-8'); ?>
    </span>
    <img id="previewAvatar" class="foto-perfil-modal"
         src="<?php echo htmlspecialchars($fotoPerfilUrl, ENT_QUOTES, 'UTF-8'); ?>"
         alt="Foto de perfil"
         style="display:<?php echo $fotoPerfilUrl !== '' ? 'block' : 'none'; ?>;">
</div>
                            <label for="fotoInput" class="btn-mudar-foto">Mudar foto</label>
                            <input type="file" id="fotoInput" name="foto" accept="image/*" style="display: none;" onchange="previewFoto(event)">
                        </div>

                        <!-- Linha Divisória -->
                        <div class="divisoria"></div>

                        <!-- Coluna Direita: Formulário de Dados -->
                        <div class="profile-form-grid">
                            <div class="form-group">
                                <label for="nome">Nome completo</label>
                                <input type="text" id="nome" name="nome" value="<?php echo htmlspecialchars($user['nome']); ?>" required>
                            </div>

                            <div class="form-group">
                                <label for="email">E-mail</label>
                                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            </div>

                            <div class="form-group">
                                <label for="cpf">CPF</label>
                                <input type="text" id="cpf" name="cpf" placeholder="000.000.000-00" value="<?php echo htmlspecialchars($user['cpf'] ?? ''); ?>">
                            </div>

                            <div class="form-group">
                                <label for="telefone">Telefone</label>
                                <input type="text" id="telefone" name="telefone" placeholder="(00) 00000-0000" value="<?php echo htmlspecialchars($user['telefone'] ?? ''); ?>">
                            </div>

                            <!-- SENHA ATUAL -->
                            <div class="form-group">
                                <label for="senha_atual">Senha atual</label>

                                <div class="input-with-button campo-senha-perfil">
                                    <input
                                        type="password"
                                        id="senha_atual"
                                        name="senha_atual"
                                        placeholder="Digite sua senha atual"
                                        autocomplete="current-password">

                                    <button
                                        type="button"
                                        class="btn-mostrar-senha"
                                        onclick="alternarSenhaPerfil('senha_atual', this)"
                                        aria-label="Mostrar senha"
                                        aria-pressed="false">

                                        <svg xmlns="http://www.w3.org/2000/svg"
                                            width="20" height="20"
                                            viewBox="0 0 24 24"
                                            fill="none" stroke="currentColor"
                                            stroke-width="2"
                                            stroke-linecap="round"
                                            stroke-linejoin="round">
                                            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg>
                                    </button>
                                </div>
                            </div>


                            <div class="form-group">
                                <label for="senha">Nova senha</label>

                                <div class="input-with-button campo-senha-perfil">
                                    <input
                                        type="password"
                                        id="senha"
                                        name="senha"
                                        value=""
                                        placeholder="Senha não alterada"
                                        autocomplete="new-password"
                                        readonly>

                                    <button
                                        type="button"
                                        class="btn-mostrar-senha"
                                        onclick="alternarSenhaPerfil('senha', this)"
                                        aria-label="Mostrar senha"
                                        aria-pressed="false">

                                        <svg xmlns="http://www.w3.org/2000/svg"
                                            width="20" height="20"
                                            viewBox="0 0 24 24"
                                            fill="none" stroke="currentColor"
                                            stroke-width="2"
                                            stroke-linecap="round"
                                            stroke-linejoin="round">
                                            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg>
                                    </button>

                                    <button
                                        type="button"
                                        class="btn-inline-alterar"
                                        onclick="habilitarTrocaSenha()">
                                        Alterar
                                    </button>
                                </div>
                            </div>


                        </div>

                    </div>

                    <div class="modal-footer">
                        <button type="submit" class="btn-salvar">Salvar alterações</button>
                        <button type="button" class="btn-finaliza-session" onclick="location.href='/MinusTCC/controller/logout.php'">Finalizar Sessão</button>

                        <button type="button" class="btn-cancelar" onclick="fecharModalPerfil()">Voltar</button>

                    </div>
                </form>




            </div>
        </div>
  
<?php if ($reportPrintAll): ?>
  <script>window.addEventListener('load', function () { window.print(); });</script>
<?php endif; ?>
</body>

</html>