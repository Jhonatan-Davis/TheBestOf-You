//RECEBE OS DADOS DO FORMULARIO DE USUARIO E FAZ A MATEMATICA DO TMB E DO GET SALVANDO NO BANCO;
    <?php
    require_once __DIR__ . '/../config/supabase.php';
    use GuzzleHttp\Client;

    if(!isset($_SESSION['usuario_id'])){
        header("Location: /login");
        exit();
    }

    $usuario_id = $_SESSION['usuario_id'];
    $sql = "SELECT nome FROM usuario WHERE usuario_id = '$usuario_id'";

    if (isset($_POST['calcular'])) {

        $peso = $_POST['peso'];
        $altura = $_POST['altura'];
        $idade = $_POST['idade'];
        $sexo = $_POST['sexo'];
        $protocolo = $_POST['protocolo'];
        $nivel_atv = $_POST['nivel_atv_fisica'];
        $objetivo = $_POST['objetivo'];

        if (!$peso || !$altura || !$idade) {
            echo "<h3>Erro: Preencha todos os campos corretamente.</h3>";
            exit;
        }

        switch ($protocolo) {
            case 'harris':
                $mb = ($sexo == 'masculino')
                    ? 88.36 + (13.4 * $peso) + (4.8 * $altura) - (5.7 * $idade)
                    : 447.6 + (9.2 * $peso) + (3.1 * $altura) - (4.3 * $idade);
                break;
            case 'mifflin':
                $mb = ($sexo == 'masculino')
                    ? (10 * $peso) + (6.25 * $altura) - (5 * $idade) + 5
                    : (10 * $peso) + (6.25 * $altura) - (5 * $idade) - 161;
                break;
            case 'cunningham':
                $mb = 500 + (22 * $peso * 0.75);
                break;
            case 'owen':
                $mb = ($sexo == 'masculino')
                    ? 879 + (10.2 * $peso)
                    : 795 + (7.18 * $peso);
                break;

            default:
            $mb = ($sexo == 'masculino')
            ? (10 * $peso) + (6.25 * $altura) - (5 * $idade) + 5
            : (10 * $peso) + (6.25 * $altura) - (5 * $idade) - 161;
            break;
        }

        $tmb_total = $mb * $nivel_atv;

        echo "
        <div class='php-message'>
            <strong>Seu metabolismo basal é:</strong> " . round($mb, 2) . " kcal/dia<br>
            <strong>Seu gasto calórico total (TMB + nível de atividade) é:</strong> " . round($tmb_total, 2) . " kcal/dia
        </div>";


        echo "
        
        <form method='POST' class='avancar'>
        <input type='hidden' name='peso' value='$peso'>
        <input type='hidden' name='altura' value='$altura'>
        <input type='hidden' name='idade' value='$idade'>
        <input type='hidden' name='sexo' value='$sexo'>
        <input type='hidden' name='protocolo' value='$protocolo'>
        <input type='hidden' name='nivel_atv_fisica' value='$nivel_atv'>
        <input type='hidden' name='objetivo' value='$objetivo'>
        <input type='hidden' name='mb' value='$mb'>
        <input type='hidden' name='tmb_total' value='$tmb_total'>
        <button type='submit' name='avancar' class='btn-avc'>Avançar</button>
    </form>";
    }

    if (isset($_POST['avancar'])) {
        $peso = $_POST['peso'];
        $altura = $_POST['altura'];
        $idade = $_POST['idade'];
        $sexo = $_POST['sexo'];
        $protocolo = $_POST['protocolo'];
        $nivel_atv = $_POST['nivel_atv_fisica'];
        $objetivo = $_POST['objetivo'];
        $mb = $_POST['mb'];
        $tmb_total = $_POST['tmb_total'];

        $prot_necessarias = 0;
        $carbo_necessarias = 0;
        $gord_necessarias = 0;


        if ($objetivo == 'cutting') {
            $prot_necessarias  = round($peso * 1.8, 2);
            $carbo_necessarias = round($peso * 3.0, 2);
            $gord_necessarias  = round($peso * 0.5, 2);
        } elseif ($objetivo == 'bulking') {
            $prot_necessarias  = round($peso * 2.0, 2);
            $carbo_necessarias = round($peso * 4.0, 2);
            $gord_necessarias  = round($peso * 1.0, 2);
        } elseif ($objetivo == 'manutencao' || $objetivo == 'manutenção') {
            $prot_necessarias  = round($peso * 2.0, 2);
            $carbo_necessarias = round($peso * 3.5, 2);
            $gord_necessarias  = round($peso * 0.9, 2);
        } else {
            $prot_necessarias  = round($peso * 2.0, 2);
            $carbo_necessarias = round($peso * 3.0, 2);
            $gord_necessarias  = round($peso * 0.8, 2);
        }

        $dadosParaSalvar = [
            'peso' => $peso,
            'altura' => $altura,
            'idade' => $idade,
            'sexo' => $sexo,
            'protocolo' => $protocolo,
            'nivel_atv_fisica' => $nivel_atv,
            'objetivo' => $objetivo,
            'mb' => $mb,
            'tmb_total' => $tmb_total,
            'prot_necessarias' => $prot_necessarias,
            'carbo_necessarias' => $carbo_necessarias,
            'gord_necessarias' => $gord_necessarias,
        ];

        $data_inicio = date('Y-m-d');
        $situacao = 'A';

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

        $endpoint = $supabase_url . '/rest/v1/usuario?usuario_id=eq.' . $usuario_id;
        $response = $client->patch($endpoint, ['json' => $dadosParaSalvar]);

        $statusCode = $response->getStatusCode();
        if ($statusCode === 201 || $statusCode === 200) {
            header("Location: /usuario?sucesso=1");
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
    ?>