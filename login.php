<?php
require_once __DIR__ . '/php/session.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error      = isset($_GET['error']);
$registered = isset($_GET['registered']);
$token      = csrf_token();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SCADA - Login</title>
    <link rel="icon" href="images/scada.png">
    <link rel="stylesheet" href="css/auth.css">
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-card">
            <div class="auth-header">
                <img src="images/scada.png" alt="SCADA" class="auth-logo">
                <h1 class="auth-title">SCADA</h1>
                <p class="auth-subtitle">Sistema de Controlo de Abastecimento de Água</p>
            </div>

            <?php if ($registered): ?>
                <div class="alert alert-success">Conta criada com sucesso! Pode fazer login.</div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error">Contacto ou palavra-passe incorretos.</div>
            <?php endif; ?>

            <form action="php/login.php" method="POST" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES) ?>">

                <div class="form-group">
                    <label for="contact">Contacto</label>
                    <input type="tel" id="contact" name="contact"
                           placeholder="8X XXX XXXX" autocomplete="username"
                           pattern="[0-9]+" required>
                </div>

                <div class="form-group">
                    <label for="password">Palavra-passe</label>
                    <input type="password" id="password" name="password"
                           placeholder="••••••••" autocomplete="current-password" required>
                </div>

                <button type="submit" class="btn-primary">Entrar</button>
            </form>

            <p class="auth-link">Não tem uma conta? <a href="signup.php">Registe-se aqui</a></p>
        </div>

        <footer class="auth-footer">
            <span>Av. Scada, nº 1111 R/C, Maputo</span>
            <span>Tel: (+258) 21 111 222</span>
            <span>info@scada.co.mz</span>
            <span>08h00 – 17h00</span>
        </footer>
    </div>
</body>
</html>
