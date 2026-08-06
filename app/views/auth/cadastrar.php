<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastrar</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="/assets/css/auth/cadastrar.css"> </head>
<body>
    <div class="form-container">
        <div class="spinner-overlay" id="spinner-overlay">
            <div class="spinner"></div>
        </div>

        <a href="/home" class="botao-voltar" title="Voltar para a página inicial">
            <i class="fas fa-arrow-left"></i>
        </a>

        <h1>Cadastrar</h1>  
        
        <?php if (!empty($msg)): ?>
        <div class="alert <?php echo (strpos($msg, 'realizado') !== false) ? 'alert-sucesso' : 'alert-erro'; ?>">
            <i class="fas <?php echo (strpos($msg, 'realizado') !== false) ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
            <span><?php echo $msg; ?></span>
        </div>
        <?php endif; ?>
        <form method="POST" action="" id="cadastro-form">
            <div class="input-container">
                <i class="fas fa-user"></i>
                <input value="<?php echo isset($_POST['nome']) ? htmlspecialchars($_POST['nome']) : ''; ?>" type="text" name="nome" placeholder="Nome Completo" required>
            </div>

            <div class="input-container">
                <i class="fas fa-envelope"></i>
                <input value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" type="email" name="email" placeholder="E-mail" required>
            </div>

            <div class="input-container">
                <i class="fas fa-phone"></i>
                <input value="<?php echo isset($_POST['telefone']) ? htmlspecialchars($_POST['telefone']) : ''; ?>" placeholder="Telefone (Opcional)" type="text" name="telefone">
            </div>

            <div class="input-container">
                <i class="fas fa-lock"></i>
                <input type="password" name="senha" id="senha" placeholder="Senha" required>
                <i class="fas fa-eye password-toggle" id="togglePassword"></i>
            </div>

            <button type="submit" name="enviar">Cadastrar</button>
            
            <div class="login-link">
                <p>Já possui uma conta? <a href="/login">Faça Login</a></p>
            </div>
        </form>
    </div>
</body>
</html>