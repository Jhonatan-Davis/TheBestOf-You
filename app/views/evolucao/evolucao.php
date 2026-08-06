<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../vendor/autoload.php';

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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['excluir_evolucao']) && !empty($secret_key)) {
    $id_excluir = intval($_POST['excluir_evolucao']);
    try {
        $client = new Client([
            'timeout' => 3.0,
            'headers' => [
                'apikey'        => $secret_key,
                'Authorization' => 'Bearer ' . $secret_key,
                'Content-Type'  => 'application/json'
            ]
        ]);
        $endpoint = $supabase_url . '/rest/v1/evolucao?id_evolucao=eq.' . $id_excluir . '&id_usuario=eq.' . urlencode($usuario_id);
        $client->delete($endpoint);
    } catch (\Exception $e) {
    }

    header("Location: /evolucao");
    exit();
}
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

        <div class="card mb-5">
            <div class="card-header fw-bold">
                Registrar Nova Evolução
            </div>
            <div class="card-body">
                <form method="POST" action="processar_evolucao.php" enctype="multipart/form-data" id="formEvolucao">
                    <input type="hidden" name="id_evolucao" id="id_evolucao">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="peso" class="form-label">Peso Atual (kg)</label>
                            <input type="number" name="peso" id="peso" class="form-control" step="0.1" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="tempo_dieta" class="form-label">Tempo de Dieta</label>
                            <input type="text" name="tempo_dieta" id="tempo_dieta" class="form-control" placeholder="Ex: 2 semanas, 1 mês">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="objetivo" class="form-label">Objetivo</label>
                        <input type="text" name="objetivo" id="objetivo" class="form-control" placeholder="Ex: bulking, cutting">
                    </div>
                    <div class="mb-3">
                        <label for="imagem" class="form-label">Anexar Imagem (opcional)</label>
                        <input type="file" name="imagem[]" id="imagem" class="form-control" multiple accept="image/*">
                    </div>
                    <div class="mt-4">
                        <button type="submit" name="atualizar" class="btn btn-success">Salvar</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card mb-5">
            <div class="card-header"> Acompanhamento de Peso </div>
            <div class="card-body">
                <div style="position: relative; height: 350px; width: 90%; margin: auto;">
                    <canvas id="graficoPeso"></canvas>
                </div>
            </div>
        </div>

        <div class="container py-5">
            <h3>Histórico de Evolução</h3><br>
            <table class="table table-bordered">
                 <thead> 
                    <tr> 
                        <th>Tempo de Dieta</th> 
                        <th>Objetivo</th> 
                        <th>Peso (kg)</th> 
                        <th>Perda/Ganho (kg)</th> 
                        <th>Ações</th> 
                    </tr> 
                </thead>
                <tbody>
                    <?php if (empty($evolucoes)): ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted">Nenhum registro de evolução encontrado.</td>
                        </tr>
                    <?php else: ?>
                        <?php $objetivo_anterior = ''; foreach ($evolucoes as $registro): if ($objetivo_anterior !== '' && $registro['objetivo'] !== $objetivo_anterior): ?> <tr style="background-color: #ccc;"> <td colspan="5"></td> </tr> <?php endif; ?>
                        <tr> 
                            <td><?= htmlspecialchars($registro['tempo_dieta']) ?></td> 
                            <td><?= htmlspecialchars($registro['objetivo']) ?></td> 
                            <td><?= htmlspecialchars($registro['peso']) ?></td> 
                            <td><?= htmlspecialchars($registro['diferenca']) ?> kg</td> 
                            <td> 
                                <button class="btn btn-success btn-sm me-2" title="Alterar" onclick="preencherFormularioEdicao(<?= $registro['id_evolucao'] ?>, '<?= htmlspecialchars($registro['peso'], ENT_QUOTES) ?>', '<?= htmlspecialchars($registro['tempo_dieta'], ENT_QUOTES) ?>', '<?= htmlspecialchars($registro['objetivo'], ENT_QUOTES) ?>')">
                                    <i class="fas fa-pen-to-square"></i>
                                </button> 
                                <form method="POST" onsubmit="return confirm('Deseja realmente excluir esta evolução?')" style="display: inline;"> 
                                    <input type="hidden" name="excluir_evolucao" value="<?= $registro['id_evolucao'] ?>"> 
                                    <button type="submit" class="btn btn-danger btn-sm" title="Excluir">
                                        <i class="fas fa-trash"></i>
                                    </button> 
                                </form> 
                            </td> 
                        </tr>
                        <?php $objetivo_anterior = $registro['objetivo']; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="container py-4">
            <h3 class="text-center mb-3" style="font-size: 2rem;">Imagens da Evolução</h3>
            <p class="text-center text-muted mb-5"> Para adicionar novas imagens em um período já existente, clique em <strong>"Alterar"</strong> e selecione as novas imagens. </p>
            
            <div class="d-flex flex-wrap justify-content-center gap-3">
            <?php if (!empty($imagens_detalhadas)): ?>
                <?php foreach ($imagens_detalhadas as $img_data): ?>
                    <div class="card evolution-image-card">
                        <img src="<?= htmlspecialchars($img_data['caminho_imagem']) ?>" class="card-img-top" alt="Imagem evolução">
                        <div class="card-body">
                            <h5 class="card-title"><?= htmlspecialchars($img_data['objetivo']) ?></h5>
                            <p class="card-text">Tempo: <?= htmlspecialchars($img_data['tempo_dieta']) ?></p>
                            <p class="card-text">Peso: <?= htmlspecialchars($img_data['peso']) ?> kg</p>
                            <form method="POST" action="remover_imagem.php" onsubmit="return confirm('Deseja realmente remover esta imagem?')" style="display: inline-block;">
                                <input type="hidden" name="id_usuario" value="<?= htmlspecialchars($usuario_id) ?>">
                                <input type="hidden" name="imagem" value="<?= htmlspecialchars($img_data['caminho_imagem']) ?>">
                                <button type="submit" class="btn btn-danger btn-sm mt-2" title="Remover Imagem">
                                    <i class="fas fa-trash-alt"></i> Remover Imagem
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-center text-muted">Nenhuma imagem de evolução cadastrada ainda.</p>
            <?php endif; ?>
            </div> 
        </div>
    </div>

<script> 
function preencherFormularioEdicao(id, peso, tempo, objetivo) { 
    document.getElementById("id_evolucao").value = id; 
    document.getElementById("peso").value = peso; 
    document.getElementById("tempo_dieta").value = tempo; 
    document.getElementById("objetivo").value = objetivo; 
    window.scrollTo({ top: 0, behavior: 'smooth' }); 
} 
</script>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const datas = <?= $datasGrafico ?>;
    const pesos = <?= $pesosGrafico ?>;
    const objetivos = <?= $objetivosGrafico ?>;
    if (datas.length >= 2) {
        const ctx = document.getElementById('graficoPeso').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: datas,
                datasets: [{
                    label: 'Peso (kg)',
                    data: pesos,
                    borderColor: '#2e8b57',
                    backgroundColor: 'rgba(46, 139, 87, 0.1)',
                    fill: true,
                    tension: 0.2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const pesoLabel = `Peso: ${context.parsed.y} kg`;
                                const index = context.dataIndex;
                                const objetivoLabel = `Objetivo: ${objetivos[index]}`;
                                return [pesoLabel, objetivoLabel];
                            }
                        }
                    }
                },
                scales: {
                    y: { beginAtZero: false, title: { display: true, text: 'Peso (kg)' } },
                    x: { title: { display: true, text: 'Data do Registro' } }
                }
            }
        });
    }
});
</script>

</body>
</html>