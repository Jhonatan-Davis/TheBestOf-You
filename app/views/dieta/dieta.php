<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Dieta Atual</title>
    <link rel="stylesheet" href="/assets/css/dieta/dieta.css?=3"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <style>
        .dieta table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            background-color: #fff;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            border-radius: 8px;
            overflow: hidden;
        }
        .dieta th, .dieta td {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }
        .dieta th {
            background-color: #00c853;
            color: white;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 0.9em;
        }
        .dieta tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .dieta tr:hover {
            background-color: #f1f1f1;
        }
    </style>
</head>
<body>

<header>
    <div class="logo">
        <a href="/dashboard">
            <img src="/assets/img/Logo.png" alt="Logo">
        </a>
    </div>

    <div class="site-name">Dieta</div>

    <nav class="nav-links">
        <a href="/dietas_anteriores">Dietas Anteriores</a>
    </nav>

    <div class="logo">
        <a href="/dashboard">
            <img src="/assets/img/Logo.png" alt="Logo">
        </a>
    </div>
</header>

<div id="loader-wrapper">
    <div class="loader"></div>
</div>

<div class="qlqr">
    <h1>Plano Atual:</h1>

    <div class="dieta"><?= $dieta_html ?></div>

    <div class="info-dieta-atual">
        <p><strong>Objetivo atual:</strong> <?= htmlspecialchars($objetivo_atual) ?></p>
        <p><strong>Refeições atuais:</strong> <?= htmlspecialchars($refeicoes_atuais) ?></p>
    </div>

    <form method="post" id="alteracaoForm"> 
        <div class="form-group">
            <label for="chatDieta"><strong>Solicitar alteração:</strong></label>
            <div class="input-with-icon">
                <i class="fas fa-pen-fancy"></i>
                <textarea id="chatDieta" name="chatDieta" class="styled-input" rows="4" placeholder="Descreva o que deseja alterar..." required></textarea>
            </div>
        </div>

        <div class="form-group">
            <label for="refeicoes"><strong>Deseja alterar o número de refeições?</strong></label>
            <div class="input-with-icon">
                <i class="fas fa-utensils"></i>
                <input type="number" name="refeicoes" id="refeicoes" class="styled-input" placeholder="(Opcional)" min="1">
            </div>
        </div>
        
        <div class="botoes">
            <button type="submit" name="enviar_alteracao" id="btnEnviarAlteracao">
            <i class="fas fa-paper-plane"></i> Enviar
            </button>
            <button class="outra" onclick="window.location.href='/usuario'" type="button">
                <i class="fas fa-sync-alt"></i> Começar outra dieta
            </button>
            
        </div>
    </form>

        <h2>Nova Dieta Gerada:</h2>
        <div id="respostaDeepSeek" class="dieta">
            <?= $Parsedown->text($resposta_deepseek) ?>
        </div>
        <form method="post">
            <button type="submit" name="salvar_dieta" class="salvar">
                <i class="fas fa-save"></i> Salvar como nova dieta atual
            </button>
        </form>
</div>

<script>
    const form = document.getElementById('alteracaoForm');
    const loader = document.getElementById('loader-wrapper');

    form.addEventListener('submit', function() {
        const chatInput = document.getElementById('chatDieta');
        if (chatInput.value.trim() !== '') {
            loader.style.display = 'flex';
        }
    });
</script>

</body>
</html>