<?php
require_once __DIR__ . '/php/session.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error     = $_GET['error'] ?? null;
$token     = csrf_token();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SCADA - Registo</title>
    <link rel="icon" href="images/scada.png">
    <link rel="stylesheet" href="css/auth.css">
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-card auth-card--wide">
            <div class="auth-header">
                <img src="images/scada.png" alt="SCADA" class="auth-logo">
                <h1 class="auth-title">SCADA</h1>
                <p class="auth-subtitle">Criar conta</p>
            </div>

            <?php if ($error === '1'): ?>
                <div class="alert alert-error">Dados inválidos. Verifique os campos e tente novamente.</div>
            <?php elseif ($error === 'duplicate'): ?>
                <div class="alert alert-error">Este número de contacto já está registado.</div>
            <?php endif; ?>

            <form action="php/signup.php" method="POST" id="signup-form" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES) ?>">

                <div class="form-section-title">Dados Pessoais</div>

                <div class="form-group">
                    <label for="username">Nome completo</label>
                    <input type="text" id="username" name="username"
                           placeholder="Primeiro nome e apelido" required>
                </div>

                <div class="form-group">
                    <label for="address">Morada</label>
                    <input type="text" id="address" name="address"
                           placeholder="Bairro, Quarteirão, nº casa" required>
                </div>

                <div class="form-group">
                    <label for="contact">Contacto</label>
                    <input type="tel" id="contact" name="contact"
                           placeholder="8X XXX XXXX" pattern="[0-9]+" required>
                </div>

                <div class="form-separator"></div>
                <div class="form-section-title">Dados do Contador</div>

                <div class="form-group">
                    <label for="contador">Número do contador</label>
                    <input type="text" id="contador" name="contador"
                           placeholder="1234567890123" required>
                </div>

                <div class="form-group">
                    <label for="tipoContador">Tipo de contador</label>
                    <select id="tipoContador" name="tipoContador" required>
                        <option value="">Selecionar tipo</option>
                        <option value="Domestico">Doméstico</option>
                        <option value="Industrial">Industrial</option>
                    </select>
                </div>

                <div class="form-separator"></div>
                <div class="form-section-title">Segurança</div>

                <div class="form-group">
                    <label for="password">Palavra-passe</label>
                    <input type="password" id="password" name="password"
                           placeholder="Mínimo 8 caracteres" required autocomplete="new-password">
                    <div class="password-hints" id="pw-hints">
                        <span id="hint-lower">a Minúscula</span>
                        <span id="hint-upper">A Maiúscula</span>
                        <span id="hint-number">0 Número</span>
                        <span id="hint-length">8+ Chars</span>
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirmar palavra-passe</label>
                    <input type="password" id="confirm_password" name="confirm_password"
                           placeholder="Repetir palavra-passe" required autocomplete="new-password">
                    <span class="field-error" id="match-error">As palavras-passe não coincidem.</span>
                </div>

                <button type="submit" class="btn-primary">Criar conta</button>
            </form>

            <p class="auth-link">Já tem uma conta? <a href="login.php">Entre aqui</a></p>
        </div>

        <footer class="auth-footer">
            <span>Av. Scada, nº 1111 R/C, Maputo</span>
            <span>Tel: (+258) 21 111 222</span>
            <span>info@scada.co.mz</span>
            <span>08h00 – 17h00</span>
        </footer>
    </div>

    <script>
    const pwd     = document.getElementById('password');
    const confirm = document.getElementById('confirm_password');
    const hints   = {
        lower:  document.getElementById('hint-lower'),
        upper:  document.getElementById('hint-upper'),
        number: document.getElementById('hint-number'),
        length: document.getElementById('hint-length'),
    };
    const matchErr = document.getElementById('match-error');

    function check(el, ok) {
        el.classList.toggle('valid', ok);
        el.classList.toggle('invalid', !ok);
    }

    pwd.addEventListener('input', () => {
        const v = pwd.value;
        check(hints.lower,  /[a-z]/.test(v));
        check(hints.upper,  /[A-Z]/.test(v));
        check(hints.number, /[0-9]/.test(v));
        check(hints.length, v.length >= 8);
        if (confirm.value) matchErr.hidden = pwd.value === confirm.value;
    });

    confirm.addEventListener('input', () => {
        matchErr.hidden = pwd.value === confirm.value;
    });

    document.getElementById('signup-form').addEventListener('submit', e => {
        if (pwd.value !== confirm.value) {
            e.preventDefault();
            matchErr.hidden = false;
        }
    });
    </script>
</body>
</html>
