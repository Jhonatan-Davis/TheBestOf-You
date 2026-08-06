<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../vendor/autoload.php';

use Dotenv\Dotenv;

$diretorio_raiz = dirname(__DIR__, 3); 
if (file_exists($diretorio_raiz . '/.env')) {
    $dotenv = Dotenv::createImmutable($diretorio_raiz);
    $dotenv->safeLoad();
}

$supabase_url = $_ENV['SUPABASE_URL'] ?? $_SERVER['SUPABASE_URL'] ?? 'https://antqclruyfyzmybomgyw.supabase.co';

$secret_key = $_ENV['SUPABASE_SECRET_KEY'] 
            ?? $_SERVER['SUPABASE_SECRET_KEY'] 
            ?? getenv('SUPABASE_SECRET_KEY') 
            ?? '';

$secret_key = trim($secret_key);

if (empty($secret_key)) {
    die("Erro: A SUPABASE_SECRET_KEY não foi encontrada no arquivo .env no caminho: " . $diretorio_raiz . '/.env');
}

if (!isset($_SESSION['usuario'])) {
    header("Location: /login");
    exit();
}

$usuario_logado = $_SESSION['usuario'];
$id_usuario = $usuario_logado->id ?? null;
$email_usuario = $usuario_logado->email ?? '';
$nome_usuario = $usuario_logado->user_metadata->nome ?? 'Usuário';

$mensagem_sucesso = "";
$mensagem_erro = "";

if (isset($_POST['atualizar_perfil'])) {
    $novo_nome = trim($_POST['nome']);
    $foto_temp_name = $_FILES['foto_perfil']['tmp_name'] ?? null;
    $foto_name = $_FILES['foto_perfil']['name'] ?? null;
    $foto_error = $_FILES['foto_perfil']['error'] ?? UPLOAD_ERR_NO_FILE;
    $foto_size = $_FILES['foto_perfil']['size'] ?? 0;

    if (empty($novo_nome)) {
        $mensagem_erro = "O nome não pode estar vazio.";
    } else {
        $url_foto_supabase = $_SESSION['usuario']->user_metadata->foto_perfil ?? null;

        if ($foto_error === UPLOAD_ERR_OK) {
            $extensao = strtolower(pathinfo($foto_name, PATHINFO_EXTENSION));
            $permitidos = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $max_size = 5 * 1024 * 1024; 

            if (!in_array($extensao, $permitidos)) {
                $mensagem_erro = "Tipo de arquivo não permitido.";
            } elseif ($foto_size > $max_size) {
                $mensagem_erro = "O arquivo é muito grande. Máximo 5MB.";
            } else {
                $nome_arquivo_storage = $id_usuario . '_' . time() . '.' . $extensao;
                $conteudo_arquivo = file_get_contents($foto_temp_name);
                $bucket_name = 'avatars';
                $endpoint_upload = $supabase_url . '/storage/v1/object/' . $bucket_name . '/' . $nome_arquivo_storage;

                $client = new \GuzzleHttp\Client();

                try {
                    $response = $client->post($endpoint_upload, [
                        'headers' => [
                            'apikey'        => $secret_key,
                            'Authorization' => 'Bearer ' . $secret_key, 
                            'x-upsert'      => 'true', 
                            'Content-Type'  => mime_content_type($foto_temp_name)
                        ],
                        'body' => $conteudo_arquivo
                    ]);

                    if ($response->getStatusCode() === 200 || $response->getStatusCode() === 201) {
                        $url_foto_supabase = $supabase_url . '/storage/v1/object/public/' . $bucket_name . '/' . $nome_arquivo_storage;
                    }
                } catch (\Exception $e) {
                    $mensagem_erro = "Erro no upload da foto: " . $e->getMessage();
                }
            }
        }

        if (empty($mensagem_erro)) {
            try {
                $client = new \GuzzleHttp\Client();
                
                $metadados_atuais = (array)($_SESSION['usuario']->user_metadata ?? []);
                $metadados_atuais['nome'] = $novo_nome;
                
                if ($url_foto_supabase) {
                    $metadados_atuais['foto_perfil'] = $url_foto_supabase;
                }

                $payload = [
                    'user_metadata' => $metadados_atuais
                ];

                $endpoint_user = $supabase_url . '/auth/v1/admin/users/' . $id_usuario;

                $response_user = $client->put($endpoint_user, [
                    'headers' => [
                        'apikey'        => $secret_key,
                        'Authorization' => 'Bearer ' . $secret_key,
                        'Content-Type'  => 'application/json'
                    ],
                    'body' => json_encode($payload)
                ]);

                if ($response_user->getStatusCode() === 200) {
                    $dados_usuario = json_decode($response_user->getBody());
                    $_SESSION['usuario'] = $dados_usuario;

                    $mensagem_sucesso = "Perfil atualizado com sucesso!";
                    $nome_usuario = $novo_nome;
                } else {
                    $mensagem_erro = "Erro ao salvar perfil no Supabase Auth.";
                }

            } catch (\Exception $e) {
                $mensagem_erro = "Erro ao atualizar dados: " . $e->getMessage();
            }
        }
    }
}

$usuario_dados = [
    'nome' => $nome_usuario,
    'email' => $email_usuario,
    'foto_perfil' => $_SESSION['usuario']->user_metadata->foto_perfil ?? '/assets/images/foto_padrao.png'
];

$foto_perfil_exibicao = $usuario_dados['foto_perfil'];
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Perfil - TheBestOF-You</title>
    <link href="/assets/css/global/index.css" rel="stylesheet">
    <link href="/assets/css/perfil/perfil.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>

<body>
    <header>
        <div class="logo">
            <a href="/dashboard"><img src="/assets/img/Logo.png" alt="Logo"></a>
        </div>
        <div class="site-name">
            <h1>Perfil</h1>
        </div>
    </header>

    <main class="perfil-main">
        <div class="perfil-container">
            <h2>Configurações do Perfil</h2>

            <?php if (!empty($mensagem_sucesso)): ?>
                <div class="mensagem sucesso"><?php echo $mensagem_sucesso; ?></div>
            <?php endif; ?>
            <?php if (!empty($mensagem_erro)): ?>
                <div class="mensagem erro"><?php echo $mensagem_erro; ?></div>
            <?php endif; ?>

            <form action="/perfil" method="POST" enctype="multipart/form-data" class="perfil-form">
                <div class="form-group foto-perfil-preview">
                    <label for="foto_perfil">Foto de Perfil:</label>
                    <img src="<?php echo htmlspecialchars($foto_perfil_exibicao); ?>" alt="Foto de Perfil Atual" class="current-profile-pic" id="profilePicPreview">
                    <input type="file" id="foto_perfil" name="foto_perfil" accept="image/*">
                    <small>Clique na foto ou aqui para alterar (máx. 5MB)</small>
                </div>

                <div class="form-group">
                    <label for="nome">Nome:</label>
                    <input type="text" id="nome" name="nome" value="<?php echo htmlspecialchars($usuario_dados['nome']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($usuario_dados['email']); ?>" disabled>
                    <small>O email não pode ser alterado por aqui.</small>
                </div>

                <button type="submit" name="atualizar_perfil" class="btn-atualizar">Atualizar Perfil</button>
            </form>

            <div class="perfil-actions-group">
                 <a href="/login" class="btn-logout">Sair da Conta</a>
            </div>

            <div class="connected-devices-section">
                <h3>Dispositivos Conectados</h3>
                <p>Gerencie os dispositivos que estão logados na sua conta. Você pode deslogar sessões ativas remotamente.</p>
                <div class="device-list">
                    <?php if (empty($dispositivos_conectados)): ?>
                        <p class="no-devices">Nenhum dispositivo conectado encontrado.</p>
                    <?php else: ?>
                        <?php foreach ($dispositivos_conectados as $device): ?>
                            <div class="device-item <?php echo $device['ativo'] ? 'active-device' : ''; ?>">
                                <div class="device-info">
                                    <i class="<?php echo htmlspecialchars($device['icon']); ?> device-icon"></i>
                                    <div>
                                        <h4><?php echo htmlspecialchars($device['nome']); ?></h4>
                                        <p><?php echo htmlspecialchars($device['local']); ?> - Último acesso: <?php echo htmlspecialchars($device['ultimo_acesso']); ?></p>
                                    </div>
                                </div>
                                <?php if (!$device['ativo']): ?>
                                    <form action="/perfil" method="POST" onsubmit="return confirm('Tem certeza que deseja deslogar este dispositivo?');" style="margin:0;">
                                        <input type="hidden" name="sessao_id" value="<?php echo htmlspecialchars($device['id_sessao']); ?>">
                                        <button type="submit" name="deslogar_dispositivo" class="btn-deslogar-dispositivo">Deslogar</button>
                                    </form>
                                <?php else: ?>
                                    <span class="active-tag">Ativo agora</span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            <div class="excluir-conta-section">
                <h3>Excluir Conta</h3>
                <p>Esta ação é irreversível e excluirá todos os seus dados. Por favor, prossiga com cautela.</p>
                <form action="/perfil" method="POST" onsubmit="return confirm('ATENÇÃO: Tem certeza que deseja EXCLUIR sua conta? Todos os seus dados serão perdidos de forma permanente!');">
                    <button type="submit" name="excluir_conta" class="btn-excluir">Excluir Minha Conta</button>
                </form>
            </div>
        </div>
    </main>
    <script>
        document.getElementById('foto_perfil').addEventListener('change', function(event) {
            const reader = new FileReader();
            reader.onload = function() {
                const output = document.getElementById('profilePicPreview');
                output.src = reader.result;
            };
            reader.readAsDataURL(event.target.files[0]);
        });
        document.getElementById('profilePicPreview').addEventListener('click', function() {
            document.getElementById('foto_perfil').click();
        });
    </script>
</body>

</html>