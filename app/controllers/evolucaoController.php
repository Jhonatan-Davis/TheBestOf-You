<?php
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../config/supabase.php';
use Dotenv\Dotenv;
use GuzzleHttp\Client;

$diretorio_raiz = dirname(__DIR__, 3);
if (file_exists($diretorio_raiz . '/.env')) {
    $dotenv = Dotenv::createImmutable($diretorio_raiz);
    $dotenv->safeLoad();
}
class EvolucaoController 
{
    public function salvar() 
    {
        if(session_status() === PHP_SESSION_NONE) {
        session_start();
        }

        $usuario_id = $_SESSION['usuario'] -> id ?? null;

        if(!$usuario_id){
            header("Location: /login");
        }

        if($_SERVER ['REQUEST_METHOD'] !== 'POST'){
            header("Location: /evolucao");
            exit();
            }
    
            $peso          = (isset($_POST['peso']) && $_POST['peso'] !== '') ? floatval($_POST['peso']) : 0.0;
            $tempoDieta    = isset($_POST['tempo_dieta']) ? trim($_POST['tempo_dieta']) : '';
            $objetivo      = isset($_POST['objetivo']) ? trim($_POST['objetivo']) : '';

            $medidaCintura     = !empty($_POST['medida_cintura']) ? floatval($_POST['medida_cintura']) : null;
            $medidaQuadril     = !empty($_POST['medida_quadril']) ? floatval($_POST['medida_quadril']) : null;
            $medidaBraco       = !empty($_POST['medida_braco']) ? floatval($_POST['medida_braco']) : null;
            $medidaCoxa        = !empty($_POST['medida_coxa']) ? floatval($_POST['medida_coxa']) : null;
            $medidaTorax       = !empty($_POST['medida_torax']) ? floatval($_POST['medida_torax']) : null;
            $medidaPanturrilha = !empty($_POST['medida_panturrilha']) ? floatval($_POST['medida_panturrilha']) : null;

            $dadosParaSalvar = [
                'id_usuario'         => $usuario_id,
                'peso_inicio'        => $peso,
                'tempo_dieta'        => $tempoDieta,
                'objetivo'           => $objetivo,
                'medida_cintura'     => $medidaCintura,
                'medida_quadril'     => $medidaQuadril,
                'medida_braco'       => $medidaBraco,
                'medida_coxa'        => $medidaCoxa,
                'medida_torax'       => $medidaTorax,
                'medida_panturrilha' => $medidaPanturrilha,
                'data_inicio'        => date('Y-m-d')
            ];
        $supabase_url = $_ENV['SUPABASE_URL'] ?? $_SERVER['SUPABASE_URL'] ?? 'https://antqclruyfyzmybomgyw.supabase.co';
        $secret_key = $_ENV['SUPABASE_SECRET_KEY'] ?? $_SERVER['SUPABASE_SECRET_KEY'] ?? getenv('SUPABASE_SECRET_KEY') ?? '';
        $secret_key   = trim($secret_key);

        if (!empty($secret_key) && !empty($usuario_id)) {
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

        $endpoint = $supabase_url . '/rest/v1/evolucao';
        $response = $client->post($endpoint, ['json' => $dadosParaSalvar]);

        $statusCode = $response->getStatusCode();
        if ($statusCode === 201 || $statusCode === 200) {
            header("Location: /evolucao?sucesso=1");
            exit();
        } else {
            echo "Status inesperado do Supabase: " . $statusCode;
            echo "<pre>" . htmlspecialchars($response->getBody()->getContents()) . "</pre>";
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
}
}