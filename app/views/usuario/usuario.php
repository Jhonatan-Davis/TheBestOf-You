<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coleta Informações</title>
    <link rel="stylesheet" href="/assets/css/usuario/usuario.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
</head>
<header>
    <div class="logo">
        <a href="/dashboard">
            <img src="/assets/img/Logo.png" alt="Logo"> 
        </a>
    </div>
    <div class="site-name">
        Dieta
    </div>
    <div class="logo">
        <a href="/dashboard">
            <img src="/assets/img/Logo.png" alt="Logo">
        </a>
    </div>
</header>

<body>
    <h2>Preencha as informações abaixo:</h2>


    <form method="post" id="form-calc" class="form-usu">

        <div class="input-group">
            <i class="fas fa-weight icon"></i>
            <label>Peso Atual (kg):</label>
        </div>
        <input type="number" name="peso" step="0.1" class="animated-select" required>

        <div class="input-group">
            <i class="fas fa-ruler-vertical icon"></i>
            <label>Altura (cm):</label>
        </div>
        <input type="number" name="altura" class="animated-select" required>

        <div class="input-group">
            <i class="fas fa-calendar-alt icon"></i>
            <label>Idade:</label>
        </div>
        <input type="number" name="idade" class="animated-select" required>

        <div class="input-group">
            <i class="fas fa-venus-mars icon"></i>
            <label>Sexo:</label>
        </div>
        <select name="sexo" class="animated-select" required>
            <option value="masculino">Masculino</option>
            <option value="feminino">Feminino</option>
        </select>

        <div class="input-group">
            <i class="fas fa-book icon"></i>
            <label>Protocolo:</label>
        </div>
        <select name="protocolo" class="animated-select" required>
            <option value="harris">Harris-Benedict (Geral, populações variadas)</option>
            <option value="mifflin">Mifflin-St Jeor (Mais precisa para indivíduos comuns)</option>
            <option value="cunningham">Cunningham (Melhor para atletas e fisiculturistas)</option>
            <option value="owen">Owen (Estimativa rápida, menos precisa)</option>
        </select>

        <div class="input-group">
            <i class="fas fa-running icon"></i>
            <label>Nível de Atividade Física:</label>
        </div>
        <select name="nivel_atv_fisica" class="animated-select" required>
            <option value="1.2">Sedentário (pouca ou nenhuma atividade física)</option>
            <option value="1.375">Leve (1 a 3 dias por semana de exercício leve)</option>
            <option value="1.55">Moderado (3 a 5 dias por semana de treino moderado)</option>
            <option value="1.725">Ativo (treino intenso 6 a 7 dias por semana)</option>
            <option value="1.9">Muito Ativo (atletas ou trabalho físico pesado)</option>
        </select>

        <div class="input-group">
            <i class="fas fa-bullseye icon"></i>
            <label>Objetivo:</label>
        </div>
        <select name="objetivo" class="animated-select" required>
            <option value="cutting">Cutting</option>
            <option value="bulking">Bulking</option>
            <option value="manutencao">Manutenção</option>
        </select>

        <div class="button_container">
            <button type="submit" name="calcular">
                <i class="icon-button fas fa-calculator"></i> Calcular
            </button>

        </div>

    </form>
    <script src="/assets/js/usuario.js"></script>
</body>

</html>