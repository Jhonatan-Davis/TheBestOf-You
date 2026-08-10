<?php

require_once __DIR__ . '/../vendor/autoload.php';

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = str_replace('/THEBESTOF-YOU/public', '', $uri);

if (file_exists(__DIR__ . $uri) && !is_dir(__DIR__ . $uri)) {
    return false;
}

switch ($uri) {
    case '/':
    case '/home':
        require_once __DIR__ . '/../app/views/home/pagina_principal.php';
        break;

    case '/cadastrar':
        require_once __DIR__ . '/../app/controllers/authController.php';
        $controller = new AuthController();
        $controller->cadastrar();
        break;

    case '/login':
        require_once __DIR__ . '/../app/controllers/authController.php';
        $controller = new AuthController();
        $controller->exibirLogin();
        break;

    case '/dashboard':
        require_once __DIR__ . '/../app/views/dashboard/index.php';
        break;

    case '/perfil':
        require_once __DIR__ . '/../app/views/perfil/perfil.php';
        break;

    case '/evolucao':
        require_once __DIR__ . '/../app/views/evolucao/evolucao.php';
        break;
    
    case '/dieta':
        require_once __DIR__ . '/../app/views/dieta/dieta.php';
        break;

    case '/treino':
        require_once __DIR__ . '/../app/views/treino/treino.php';
        break;

    case '/usuario':
        require_once __DIR__ . '/../app/controllers/UsuarioController.php';
        $controllerUsuario = new UsuarioController();
        $controllerUsuario->processarUsuario();
        break;

    default:
        http_response_code(404);
        echo "Página não encontrada!";
        break;
}