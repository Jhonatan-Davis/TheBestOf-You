<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" type="text/css" href="/assets/css/auth/login.css"> 
</head>
<body>
    
    <div class="form-container"> 

        <form method="POST" action="/login" id="login-form">
            <a href="/home" class="botao-voltar" title="Voltar para a página inicial">
                <i class="fas fa-arrow-left"></i>
            </a>
            <h1 class="login-titulo">Login</h1>

            <?php if (!empty($msg)): ?>
                <div class="alert alert-erro">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?php echo htmlspecialchars($msg); ?></span>
                </div>
            <?php endif; ?>

            <div class="input-container">
                <i class="fas fa-envelope"></i>
                <input value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" type="email" name="email" placeholder="E-mail" required>
            </div>

            <div class="input-container">
                <i class="fas fa-lock"></i>
                <input type="password" name="senha" id="senha" placeholder="Senha" required>
                <i class="fas fa-eye password-toggle" id="togglePassword"></i>
            </div>

            <div class="cadastroLogin">
                <span>Esqueceu a senha?</span><br>
                <span><a href="/redefinir-senha">Redefine-a</a></span>
            </div>

            <div class="buttonLogin">
                <button type="submit">Login</button>
            </div>

            <div class="cadastroLogin">
                <span>Não possui conta?</span><br>
                <span><a href="/cadastrar">Cadastre-se</a></span>
            </div>
        </form>
    </div>

    <script>
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('senha'); 

        togglePassword.addEventListener('click', function () {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });
    </script>
</body>
</html>