<?php
require_once __DIR__ . '/php/session.php';
require_once __DIR__ . '/php/session_timeout.php';

check_login();
$token = csrf_token();
$error = isset($_GET['error']);
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SCADA - Pagamento</title>
    <link rel="icon" href="images/scada.png">
    <link rel="stylesheet" href="css/payment.css">
</head>
<body>

<header class="topbar">
    <a class="topbar-brand" href="dashboard.php">
        <img src="images/scada.png" alt="SCADA" class="topbar-logo">
        SCADA
    </a>
    <a href="dashboard.php" class="topbar-back">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"/></svg>
        Voltar
    </a>
</header>

<div class="page-body">
    <div class="payment-card">
        <h1 class="payment-title">Pagamento de Água</h1>
        <p class="payment-subtitle">Preencha os dados abaixo para registar o seu consumo e efectuar o pagamento.</p>

        <?php if ($error): ?>
            <div class="alert alert-error">Dados inválidos. Verifique os campos e tente novamente.</div>
        <?php endif; ?>

        <form id="payment-form" action="php/insert.php" method="POST" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES) ?>">
            <input type="hidden" name="payment" id="payment-method-input" value="">

            <div class="form-group">
                <label for="provedor">Provedor</label>
                <select id="provedor" name="provedor" required>
                    <option value="">Selecionar provedor</option>
                    <option value="1">FIPAG</option>
                    <option value="3">Águas de Moçambique</option>
                    <option value="2">Condomínio Intaka</option>
                </select>
            </div>

            <div class="form-group">
                <label for="counter">Número do contador</label>
                <input type="text" id="counter" name="counter" placeholder="ex: 12489576345" required>
            </div>

            <div class="form-group">
                <label>Método de pagamento</label>
                <div class="payment-methods">
                    <button type="button" class="pay-method-btn" data-method="MPESA" data-color="#e00">
                        <span class="pay-icon">📱</span> MPESA
                    </button>
                    <button type="button" class="pay-method-btn" data-method="EMOLA" data-color="#f70">
                        <span class="pay-icon">📲</span> EMOLA
                    </button>
                    <button type="button" class="pay-method-btn" data-method="VISA CARD" data-color="#1672fc">
                        <span class="pay-icon">💳</span> VISA CARD
                    </button>
                </div>
                <p class="selected-method" id="selected-method-label"></p>
            </div>

            <div class="form-group">
                <label for="consumed_water">Consumo (m³)</label>
                <input type="number" id="consumed_water" name="consumed_water"
                       min="0.01" step="0.01" placeholder="0.00" required>
            </div>

            <div class="cost-display" id="cost-display">
                <span class="cost-label">Custo estimado</span>
                <span class="cost-value" id="cost-value">0,00 MZN</span>
                <span class="cost-note">12,40 MZN por m³</span>
            </div>

            <div class="form-group">
                <label for="cart_movel">Contacto para pagamento</label>
                <input type="tel" id="cart_movel" name="contacto"
                       placeholder="8X XXX XXXX" pattern="[0-9]+" required>
            </div>

            <button type="submit" class="btn-primary" id="submit-btn" disabled>
                Confirmar pagamento
            </button>
        </form>
    </div>
</div>

<!-- Modais de confirmação de método -->
<div class="modal-overlay" id="modal-overlay">
    <div class="modal-box" id="modal-box">
        <div class="modal-header" id="modal-header">
            <h3 id="modal-title">Detalhes de pagamento</h3>
            <button class="modal-close" id="modal-close">&times;</button>
        </div>
        <div class="modal-body">
            <p id="modal-desc"></p>
        </div>
        <div class="modal-footer">
            <button class="btn-primary btn-modal-confirm" id="modal-confirm">Confirmar</button>
            <button class="btn-outline modal-close-btn" id="modal-cancel">Cancelar</button>
        </div>
    </div>
</div>

<script>
(function () {
    const form          = document.getElementById('payment-form');
    const methodInput   = document.getElementById('payment-method-input');
    const selectedLabel = document.getElementById('selected-method-label');
    const consumoInput  = document.getElementById('consumed_water');
    const costValue     = document.getElementById('cost-value');
    const submitBtn     = document.getElementById('submit-btn');
    const overlay       = document.getElementById('modal-overlay');
    const modalTitle    = document.getElementById('modal-title');
    const modalDesc     = document.getElementById('modal-desc');
    const modalHeader   = document.getElementById('modal-header');

    const RATE = 12.4;

    // Selecção de método
    document.querySelectorAll('.pay-method-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.pay-method-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            btn.style.setProperty('--method-color', btn.dataset.color);
            methodInput.value = btn.dataset.method;
            selectedLabel.textContent = 'Método seleccionado: ' + btn.dataset.method;
            updateSubmit();
        });
    });

    // Cálculo de custo
    consumoInput.addEventListener('input', () => {
        const val = parseFloat(consumoInput.value) || 0;
        costValue.textContent = (val * RATE).toLocaleString('pt-MZ', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' MZN';
        updateSubmit();
    });

    function updateSubmit() {
        const hasMethod  = methodInput.value !== '';
        const hasConsumo = parseFloat(consumoInput.value) > 0;
        submitBtn.disabled = !(hasMethod && hasConsumo);
    }

    // Modal de confirmação
    form.addEventListener('submit', e => {
        const method = methodInput.value;
        if (!method) { e.preventDefault(); return; }

        const val = parseFloat(consumoInput.value) || 0;
        const cost = (val * RATE).toLocaleString('pt-MZ', { minimumFractionDigits: 2 });

        const colors = { 'MPESA': '#e00', 'EMOLA': '#f70', 'VISA CARD': '#1672fc' };
        modalHeader.style.background = colors[method] || '#00488d';
        modalTitle.textContent = 'Confirmar pagamento via ' + method;
        modalDesc.textContent  = `Consumo: ${val} m³ — Valor: ${cost} MZN`;

        e.preventDefault();
        overlay.classList.add('active');

        document.getElementById('modal-confirm').onclick = () => {
            overlay.classList.remove('active');
            form.removeEventListener('submit', arguments.callee);
            form.submit();
        };
    });

    document.getElementById('modal-close').addEventListener('click',  () => overlay.classList.remove('active'));
    document.getElementById('modal-cancel').addEventListener('click', () => overlay.classList.remove('active'));
    overlay.addEventListener('click', e => { if (e.target === overlay) overlay.classList.remove('active'); });
}());
</script>
</body>
</html>
