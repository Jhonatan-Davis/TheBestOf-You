<?php
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../config/supabase.php';

use GuzzleHttp\Client;

    if(session_status() === PHP_SESSION_NONE) {
        session_start();
        }

        $usuario_id = $_SESSION['usuario'] -> id ?? null;

        if(!$usuario_id){
            header("Location: /login");
        }

    $id_dieta = $_GET['id'] ?? $_GET['id_dieta'] ?? null;
    if (!$id_dieta) {
        header("Location: /dashboard");
        exit();
    }

    $supabase_url = $_ENV['SUPABASE_URL'] ?? $_SERVER['SUPABASE_URL'] ?? 'https://antqclruyfyzmybomgyw.supabase.co';
    $secret_key = $_ENV['SUPABASE_SECRET_KEY'] ?? $_SERVER['SUPABASE_SECRET_KEY'] ?? getenv('SUPABASE_SECRET_KEY') ?? '';
    $secret_key   = trim($secret_key);

    try {
    $client = new Client([
        'timeout' => 5.0,
        'headers' => [
            'apikey'        => $secret_key,
            'Authorization' => 'Bearer ' . $secret_key,
            'Content-Type'  => 'application/json'
        ]
    ]);
    
    $endpoint = $supabase_url . '/rest/v1/dieta?id_dieta=eq.' . $id_dieta;
    $response = $client->get($endpoint);
    $dadosArray = json_decode($response->getBody()->getContents(), true);
    $dadosDieta = $dadosArray[0] ?? null;
    
    if (!$dadosDieta) {
        die("Dieta não encontrado.");
    }
    
    } catch (\Exception $e) {
    echo "Erro ao buscar dados da dieta: " . $e->getMessage();
    }

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>minha-dieta</title>
    <script src="https://cdn.jsdelivr.net/npm/marked/marked.min.js"></script>
    <link rel="stylesheet" href="/assets/css/dieta.css">
</head>
<body>
    <div id="conteudo-dieta">

    </div>
</body>
<script>
    const conteudoDieta = document.getElementById('conteudo-dieta');
    const dadosDieta = <?php echo json_encode($dadosDieta); ?>;
    const conteudoMarkdown = dadosDieta ? dadosDieta.arquivo_dieta : '';

    if (conteudoMarkdown) {
    conteudoDieta.innerHTML = marked.parse(conteudoMarkdown);
    } else {
        conteudoDieta.innerHTML = "<p>Nenhum conteúdo de dieta encontrado.</p>";
    }
</script>
</html>