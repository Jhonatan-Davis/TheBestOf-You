<?php
require_once __DIR__ . '/../config/supabase.php';
require_once __DIR__ . '/../services/DeepSeekService.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use GuzzleHttp\Client;

    if(session_status() === PHP_SESSION_NONE) {
        session_start();
        }

        $usuario_id = $_SESSION['usuario'] -> id ?? null;

        if(!$usuario_id){
            header("Location: /login");
            exit();
        }

if (isset($_POST['gerar_dieta'])) {
    $supabase_url = $_ENV['SUPABASE_URL'] ?? $_SERVER['SUPABASE_URL'] ?? 'https://antqclruyfyzmybomgyw.supabase.co';
    $secret_key = $_ENV['SUPABASE_SECRET_KEY'] ?? $_SERVER['SUPABASE_SECRET_KEY'] ?? getenv('SUPABASE_SECRET_KEY') ?? '';
    $secret_key   = trim($secret_key);
    $alimentos = $_POST['alimentos'] ?? [];
    $num_refeicoes = $_POST['num_refeicoes'] ?? 4;

    //get dados do usuario
    try {
    $client = new Client([
        'timeout' => 5.0,
        'headers' => [
            'apikey'        => $secret_key,
            'Authorization' => 'Bearer ' . $secret_key,
            'Content-Type'  => 'application/json'
        ]
    ]);
    
    $endpoint = $supabase_url . '/rest/v1/usuario?usuario_id=eq.' . $usuario_id;
    $response = $client->get($endpoint);
    $dadosArray = json_decode($response->getBody()->getContents(), true);
    $dadosUsuario = $dadosArray[0] ?? null;
    
    if (!$dadosUsuario) {
        die("Usuário não encontrado.");
    }
    
    } catch (\Exception $e) {
    echo "Erro ao buscar dados do usuário: " . $e->getMessage();
    }
    

    $deepSeek = new DeepSeekService();

    $promptFormatado = $deepSeek->montarPromptDieta($dadosUsuario, $alimentos, $num_refeicoes);

    $respostaMarkdown = $deepSeek->enviarPrompt($promptFormatado);

    $dadosParaSalvar = [
        'data_inicio' => date('Y-m-d H:i:s'),
        'id_usuario' => $usuario_id,
        'objetivo' => $dadosUsuario['objetivo'] ?? '',
        'situacao' => $dadosUsuario['situacao'] ?? '',
        'refeicoes' => $num_refeicoes,
        'arquivo_dieta' => $respostaMarkdown,
    ];


        if (!empty($secret_key) && !empty($usuario_id)) {
            // Salvar os dados da dieta no Supabase
    try { 
        $client = new Client([
            'timeout' => 5.0,
            'headers' => [
                'apikey'        => $secret_key,
                'Authorization' => 'Bearer ' . $secret_key,
                'Content-Type'  => 'application/json',
                'Prefer'        => 'return=representation'
            ]
        ]);

        $endpoint = $supabase_url . '/rest/v1/dieta';
        $response = $client->post($endpoint, ['json' => $dadosParaSalvar]);

        $statusCode = $response->getStatusCode();
if ($statusCode === 201 || $statusCode === 200) {
    $dietaCriada = json_decode($response->getBody()->getContents(), true);
    $id_dieta = $dietaCriada[0]['id_dieta'] ?? null;
} else {
    echo "Status inesperado do Supabase: " . $statusCode;
    exit();
}

    } catch (\GuzzleHttp\Exception\ClientException $e) {
        echo "<h1>Detalhes do Erro do Supabase:</h1>";
        echo "<pre>" . htmlspecialchars($e->getResponse()->getBody()->getContents()) . "</pre>";
        exit();
    } catch (\Exception $e) {
        echo "<h1>Erro Geral:</h1>";
        echo "<pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
        exit();
    }
    }

    //post alimentos
    if ($id_dieta && !empty($alimentos)) {
    try { 
        $clientAlimentos = new Client([
            'timeout' => 5.0,
            'headers' => [
                'apikey'        => $secret_key,
                'Authorization' => 'Bearer ' . $secret_key,
                'Content-Type'  => 'application/json'
            ]
        ]);

        $payloadAlimentos = [];
        foreach ($alimentos as $nomeAlimento) {
            $payloadAlimentos[] = [
                'nome'     => $nomeAlimento,
                'id_dieta' => $id_dieta
            ];
        }

        $endpointAlimentos = $supabase_url . '/rest/v1/alimentos';
        $responseAlimentos = $clientAlimentos->post($endpointAlimentos, ['json' => $payloadAlimentos]);

    } catch (\Exception $e) {
        echo "<h1>Erro ao salvar alimentos:</h1> " . $e->getMessage();
        exit();
    }
    }
    header("Location: /minha-dieta?id=" . $id_dieta);
    exit();
}
?>