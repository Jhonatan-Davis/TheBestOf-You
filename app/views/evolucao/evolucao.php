<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../vendor/autoload.php';
require_once __DIR__ . '/../../controllers/evolucaoController.php';

use Dotenv\Dotenv;
use GuzzleHttp\Client;

$diretorio_raiz = dirname(__DIR__, 3);
if (file_exists($diretorio_raiz . '/.env')) {
    $dotenv = Dotenv::createImmutable($diretorio_raiz);
    $dotenv->safeLoad();
}

if (!isset($_SESSION['usuario'])) {
    header("Location: /login");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $controller = new EvolucaoController();
    $controller->salvar();
    exit();
}

$usuario_logado = $_SESSION['usuario'];
$usuario_id = $usuario_logado->id ?? null;

$supabase_url = $_ENV['SUPABASE_URL'] ?? $_SERVER['SUPABASE_URL'] ?? 'https://antqclruyfyzmybomgyw.supabase.co';
$secret_key = $_ENV['SUPABASE_SECRET_KEY'] ?? $_SERVER['SUPABASE_SECRET_KEY'] ?? getenv('SUPABASE_SECRET_KEY') ?? '';
$secret_key = trim($secret_key);

$evolucoes = [];
$datas = [];
$pesos = [];
$objetivos = [];
$imagens_detalhadas = [];

if (!empty($secret_key) && !empty($usuario_id)) {
    $client = new Client([
        'timeout' => 3.0,
        'headers' => [
            'apikey'        => $secret_key,
            'Authorization' => 'Bearer ' . $secret_key,
            'Content-Type'  => 'application/json'
        ]
    ]);

    try {
        $endpoint = $supabase_url . '/rest/v1/evolucao?id_usuario=eq.' . urlencode($usuario_id) . '&order=id_evolucao.asc';
        $response = $client->get($endpoint);

        if ($response->getStatusCode() === 200) {
            $dados = json_decode($response->getBody(), true);
            $peso_anterior = null;
            $objetivo_anterior = null;

            foreach ($dados as $row) {
                $peso_atual = floatval($row['peso_inicio'] ?? 0);
                $objetivo_atual = $row['objetivo'] ?? '';
                $diferenca = ($peso_anterior !== null) ? ($peso_atual - $peso_anterior) : 0.0;

                $evolucoes[] = [
                    'id_evolucao' => $row['id_evolucao'],
                    'tempo_dieta' => $row['tempo_dieta'] ?? '',
                    'objetivo'    => $objetivo_atual,
                    'peso'        => $peso_atual,
                    'diferenca'   => number_format($diferenca, 1),
                    'separador'   => ($objetivo_anterior !== null && $objetivo_anterior !== $objetivo_atual)
                ];

                if (!empty($row['data_inicio'])) {
                    $datas[] = date('d/m/Y', strtotime($row['data_inicio']));
                    $pesos[] = $peso_atual;
                    $objetivos[] = $objetivo_atual;
                }

                if (!empty($row['imagem'])) {
                    $imgs = explode(',', $row['imagem']);
                    foreach ($imgs as $img_path) {
                        $img_path = trim($img_path);
                        if (!empty($img_path)) {
                            $imagens_detalhadas[] = [
                                'id_evolucao'    => $row['id_evolucao'],
                                'tempo_dieta'    => $row['tempo_dieta'] ?? '',
                                'objetivo'       => $objetivo_atual,
                                'peso'           => $peso_atual,
                                'caminho_imagem' => $img_path
                            ];
                        }
                    }
                }

                $peso_anterior = $peso_atual;
                $objetivo_anterior = $objetivo_atual;
            }
        }
    } catch (\Exception $e) {
    }
}

$datasGrafico = json_encode($datas);
$pesosGrafico = json_encode($pesos);
$objetivosGrafico = json_encode($objetivos);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Seção de Evolução</title>
    <link rel="stylesheet" href="/assets/css/evolucao/evolucao.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        body {
            background-color: #eeeef1 !important;
        }
        .card {
            background-color: #ffffff;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1); 
            border-radius: 8px;
            transition: transform 0.3s ease-in-out, box-shadow 0.3s ease-in-out; 
        }
        .card:hover {
            transform: scale(1.03);
            box-shadow: 0 8px 16px rgba(0,0,0,0.2); 
        }
        .evolution-image-card {
            width: 320px; 
            margin-bottom: 20px;
        }
        .evolution-image-card img {
            max-width: 100%;
            height: 250px; 
            object-fit: cover; 
            border-top-left-radius: 8px;
            border-top-right-radius: 8px;
        }
        .evolution-image-card .card-body {
            padding: 15px;
            text-align: center;
        }
        .evolution-image-card .card-title {
            font-size: 1.1rem;
            font-weight: bold;
            margin-bottom: 5px;
            color: #2c2c54;
        }
        .evolution-image-card .card-text {
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 5px;
        }
        .separador-objetivo { 
            height: 5px; 
            background-color: #343a40; 
        }
    </style>
</head>
<body>

    <header>
        <div class="logo"> <a href="/dashboard"> <img src="/assets/img/Logo.png" alt="Logo"> </a> </div>
        <div class="site-name">Evolução</div>
    </header>

    <div class="container py-5">
        <h1 class="mb-4">Seção de Evolução</h1><br>

        <?php
        $ultimo_objetivo = !empty($evolucoes) ? end($evolucoes)['objetivo'] : '';
        ?>

        <div class="card mb-5">
            <div class="card-header fw-bold d-flex justify-content-between align-items-center">
                <span>Registrar Nova Evolução</span>
            </div>
            <div class="card-body">
                <form method="POST" action="/evolucao" enctype="multipart/form-data" id="formEvolucao">
                    <input type="hidden" name="id_evolucao" id="id_evolucao">

                    <ul class="nav nav-tabs mb-4" id="abaEvolucao" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="geral-tab" data-bs-toggle="tab" data-bs-target="#aba-geral" type="button" role="tab" aria-controls="aba-geral" aria-selected="true">
                                <i class="fas fa-weight-scale me-2"></i>Dados Gerais
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="medidas-tab" data-bs-toggle="tab" data-bs-target="#aba-medidas" type="button" role="tab" aria-controls="aba-medidas" aria-selected="false">
                                <i class="fas fa-ruler-combined me-2"></i>Medidas Corporais
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content" id="conteudoAbaEvolucao">
                        <div class="tab-pane fade show active" id="aba-geral" role="tabpanel" aria-labelledby="geral-tab">
                            <div class="row g-3">
                                <div class="col-12 col-md-6">
                                    <label for="peso" class="form-label">Peso Atual (kg)</label>
                                    <input type="number" name="peso" id="peso" class="form-control" step="0.1" required>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="tempo_dieta" class="form-label">Tempo de Dieta</label>
                                    <input type="text" name="tempo_dieta" id="tempo_dieta" class="form-control" placeholder="Ex: 2 semanas, 1 mês">
                                </div>
                                <div class="col-12">
                                    <label for="objetivo" class="form-label">Objetivo Atual</label>
                                    <div class="input-group">
                                        <input type="text" name="objetivo" id="objetivo" class="form-control" value="<?= htmlspecialchars($ultimo_objetivo) ?>" placeholder="Ex: Bulking, Cutting" readonly required>
                                        <button class="btn btn-outline-secondary" type="button" id="btnEditarObjetivo" onclick="alternarEdicaoObjetivo()">
                                            <i class="fas fa-pencil-alt" id="iconeLapis"></i>
                                        </button>
                                    </div>
                                    <small class="text-muted">O objetivo é preenchido com o seu último registro. Clique no lápis para alterar.</small>
                                </div>
                                <div class="col-12">
                                    <label for="imagem" class="form-label">Anexar Imagem (opcional)</label>
                                    <input type="file" name="imagem[]" id="imagem" class="form-control" multiple accept="image/*">
                                </div>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="aba-medidas" role="tabpanel" aria-labelledby="medidas-tab">
                            <div class="row g-3">
                                <div class="col-6 col-md-4 col-lg-3">
                                    <label for="medida_cintura" class="form-label">Cintura (cm)</label>
                                    <input type="number" step="0.1" name="medida_cintura" id="medida_cintura" class="form-control" placeholder="0.0">
                                </div>
                                <div class="col-6 col-md-4 col-lg-3">
                                    <label for="medida_quadril" class="form-label">Quadril (cm)</label>
                                    <input type="number" step="0.1" name="medida_quadril" id="medida_quadril" class="form-control" placeholder="0.0">
                                </div>
                                <div class="col-6 col-md-4 col-lg-3">
                                    <label for="medida_braco" class="form-label">Braço (cm)</label>
                                    <input type="number" step="0.1" name="medida_braco" id="medida_braco" class="form-control" placeholder="0.0">
                                </div>
                                <div class="col-6 col-md-4 col-lg-3">
                                    <label for="medida_coxa" class="form-label">Coxa (cm)</label>
                                    <input type="number" step="0.1" name="medida_coxa" id="medida_coxa" class="form-control" placeholder="0.0">
                                </div>
                                <div class="col-6 col-md-4 col-lg-3">
                                    <label for="medida_torax" class="form-label">Tórax (cm)</label>
                                    <input type="number" step="0.1" name="medida_torax" id="medida_torax" class="form-control" placeholder="0.0">
                                </div>
                                <div class="col-6 col-md-4 col-lg-3">
                                    <label for="medida_panturrilha" class="form-label">Panturrilha (cm)</label>
                                    <input type="number" step="0.1" name="medida_panturrilha" id="medida_panturrilha" class="form-control" placeholder="0.0">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 text-end">
                        <button type="submit" name="atualizar" class="btn btn-success px-4">Salvar Registros</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

<script>
function alternarEdicaoObjetivo() {
    const inputObjetivo = document.getElementById('objetivo');
    const icone = document.getElementById('iconeLapis');
    
    if (inputObjetivo.hasAttribute('readonly')) {
        inputObjetivo.removeAttribute('readonly');
        inputObjetivo.focus();
        icone.classList.remove('fa-pencil-alt');
        icone.classList.add('fa-check');
    } else {
        inputObjetivo.setAttribute('readonly', 'readonly');
        icone.classList.remove('fa-check');
        icone.classList.add('fa-pencil-alt');
    }
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>