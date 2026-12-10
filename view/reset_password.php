<?php
require_once __DIR__ . '/../controller/reset_password.php';
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redefinir Senha</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/public/css/cssRecuperacao.css">
</head>

<body class="pagina-redefinir-senha">
    <div class="container">
        <h2>Redefinir Senha</h2>
        <?php if ($message): ?>
            <div class="alert alert-info"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <?php if ($reset_token): ?>
            <form action="reset_password.php?token=<?php echo htmlspecialchars($token); ?>" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                <div class="form-group">
                    <label for="new_password">Nova Senha:</label>
                    <input type="password" id="new_password" name="new_password" required>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirmar Nova Senha:</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
                <button type="submit">Redefinir Senha</button>
            </form>
        <?php endif; ?>
        <p><a href="<?php echo BASE_URL; ?>/./view/login.php">Voltar para o Login</a></p>
    </div>
</body>

</html>