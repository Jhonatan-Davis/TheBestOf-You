<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['usuario'])) {
    header("Location: /login");
    exit();
}

$usuario_logado = $_SESSION['usuario'];
$id_usuario = $usuario_logado->id ?? null;

$caminho_conexao = __DIR__ . '/../../conexao.php'; 
if (file_exists($caminho_conexao)) {
    require_once $caminho_conexao;
}

if (isset($conexao) && $conexao && $id_usuario) {
    $session_id_atual = session_id(); 

    $stmt_check_active_session = $conexao->prepare("SELECT COUNT(*) FROM sessoes_ativas WHERE id_usuario = ? AND session_id = ?");
    if ($stmt_check_active_session) {
        $stmt_check_active_session->bind_param("ss", $id_usuario, $session_id_atual);
        $stmt_check_active_session->execute();
        $stmt_check_active_session->bind_result($session_count);
        $stmt_check_active_session->fetch();
        $stmt_check_active_session->close();
    }
}

if (isset($_GET['action'])) {
    switch ($_GET['action']) {
        case 'dieta':
            if (isset($conexao) && $conexao) {
                $sql_dieta = "SELECT id_dieta FROM dieta WHERE id_usuario = ? AND arquivo_dieta IS NOT NULL AND arquivo_dieta != '' ORDER BY id_dieta DESC LIMIT 1";
                $stmt_dieta = $conexao->prepare($sql_dieta);
                if ($stmt_dieta) {
                    $stmt_dieta->bind_param("s", $id_usuario);
                    $stmt_dieta->execute();
                    $resultado_dieta = $stmt_dieta->get_result();

                    if ($resultado_dieta && $resultado_dieta->num_rows > 0) {
                        header("Location: /dieta");
                        exit();
                    }
                }
            }
            header("Location: /usuario"); 
            exit();

        case 'treino':
            if (isset($conexao) && $conexao) {
                $sql_treino = "SELECT id_treino FROM treino WHERE id_usuario = ? AND arquivo_treino IS NOT NULL AND arquivo_treino != '' ORDER BY id_treino DESC LIMIT 1";
                $stmt_treino = $conexao->prepare($sql_treino);
                if ($stmt_treino) {
                    $stmt_treino->bind_param("s", $id_usuario);
                    $stmt_treino->execute();
                    $resultado_treino = $stmt_treino->get_result();

                    if ($resultado_treino && $resultado_treino->num_rows > 0) {
                        header("Location: /treino");
                        exit();
                    }
                }
            }
            header("Location: /selecao_treino");
            exit();
    }
}

$nome_usuario = $usuario_logado->user_metadata->nome ?? "Usuário";
$foto_perfil = $usuario_logado->user_metadata->foto_perfil ?? '/assets/images/foto_padrao.png';

if (isset($conexao) && $conexao && $id_usuario) {
    $sql_usuario = "SELECT nome, foto_perfil FROM usuario WHERE id_usuario = ? LIMIT 1";
    $stmt_usuario = $conexao->prepare($sql_usuario);
    if ($stmt_usuario) {
        $stmt_usuario->bind_param("s", $id_usuario);
        $stmt_usuario->execute();
        $resultado_usuario = $stmt_usuario->get_result();

        if ($resultado_usuario && $resultado_usuario->num_rows > 0) {
            $usuario_db = $resultado_usuario->fetch_assoc();
            $nome_usuario = $usuario_db['nome'] ?? $nome_usuario;
            if (!empty($usuario_db['foto_perfil'])) {
                $foto_perfil_exibicao_index = '/perfil/' . htmlspecialchars($usuario_db['foto_perfil']);
            }
        }
    }
}
    $foto_perfil_exibicao_index = $_SESSION['usuario']->user_metadata->foto_perfil ?? '/assets/images/foto_padrao.png';

    if (isset($conexao) && $conexao && $id_usuario) {
        $sql_usuario = "SELECT foto_perfil FROM usuario WHERE id_usuario = ? LIMIT 1";
        $stmt_usuario = $conexao->prepare($sql_usuario);
    if ($stmt_usuario) {
        $stmt_usuario->bind_param("s", $id_usuario);
        $stmt_usuario->execute();
        $resultado_usuario = $stmt_usuario->get_result();

        if ($resultado_usuario && $resultado_usuario->num_rows > 0) {
            $usuario_db = $resultado_usuario->fetch_assoc();
            if (!empty($usuario_db['foto_perfil'])) {
                $foto_perfil_exibicao_index = $usuario_db['foto_perfil'];
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TheBestOF-You</title>
    <link href="/assets/css/global/index.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>

<body>
    <header>
        <div class="logo">
            <img src="/assets/img/Logo.png" alt="Logo">
        </div>
        <div class="site-name">TheBestOF-You</div>

        <nav class="nav-links">
            <a href="/usuario">Dieta</a>
            <a href="/treino">Treino</a>
            <a href="/evolucao">Evolução</a>
        </nav>

        <div class="auth-container">
        <a href="/perfil" class="perfil-icon">
            <img src="<?php echo htmlspecialchars($foto_perfil); ?>" 
                 alt="Foto de Perfil" 
                 style="background-color: #ffffff; object-fit: cover; border-radius: 50%;">
            <span class="tooltip-text">Bem-vindo, <?php echo htmlspecialchars($nome_usuario); ?>!</span>
        </a>
    </div>
    </header>

    <main>
        <section class="intro">
            <div class="intro-text">
                <h1><span class="tooltip-text">Bem-vindo, <?php echo htmlspecialchars($nome_usuario); ?> </span> à sua jornada personalizada de saúde e performance</h1>
                <p>Acesse seus planos personalizados de dieta, treino e acompanhe sua evolução em tempo real.</p>
                
                <ul>
                    <li>Planos de dieta feitos sob medida para você.</li>
                    <li>Treinos otimizados e adaptados ao seu ritmo.</li>
                    <li>Acompanhamento detalhado do seu progresso em tempo real.</li>
                    <li>Suporte completo em cada etapa da sua evolução.</li>
                </ul>
            </div>

            <div class="intro-image">
                <img src="/assets/img/imagem.png" alt="Imagem" style="max-width: 100%; height: auto;">
            </div>
        </section>
    </main>
    <footer>
        <p>&copy; 2025 TheBestOF-You. Todos os direitos reservados.</p>
    </footer>
</body>

</html>