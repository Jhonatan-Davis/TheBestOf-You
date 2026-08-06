<?php 
require_once __DIR__ . '/../config/supabase.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use Dotenv\Dotenv;

class AuthController {

    public function cadastrar() {
        $msg = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nome = $_POST['nome'] ?? null;
            $email = $_POST['email'] ?? null;
            $telefone = $_POST['telefone'] ?? null;
            $senha = $_POST['senha'] ?? null;

            $client = new GuzzleHttp\Client();

            $body = [
                'email' => $email,
                'password' => $senha,
                'options' => [
                    'emailRedirectTo' => 'http://localhost:8000/login',
                    'data' => [
                    'nome'     => $nome,
                    'telefone' => $telefone
                ]
                ]
            ];

            try {
                $response = $client->post(
                    baseUri('signup'),
                    [
                        'headers' => getHeader(),
                        'body' => json_encode($body)
                    ]
                );
                $data = json_decode($response->getBody());
                if (isset($data->id) || isset($data->user)) {
                    $msg = 'Cadastro realizado! Enviamos um e-mail de verificação para ' . htmlspecialchars($email) . '. Por favor, confira sua caixa de entrada.';
                } else {
                    $msg = 'Erro ao criar o usuário.';
                }

            } catch (\GuzzleHttp\Exception\ClientException $e) {
                $response = $e->getResponse();
                if ($response) {
                    $statusCode = $response->getStatusCode();

                    if ($statusCode == '400') {
                        $msg = 'Email já cadastrado';
                    } elseif ($statusCode == '422') {
                        $res = json_decode($response->getBody());
                        $msg = $res->msg ?? 'Senha inválida';
                    }
                }
            } catch (\Exception $e) {
                $msg = 'Erro inesperado: ' . $e->getMessage();
            }
        }

        require_once __DIR__ . '/../views/auth/cadastrar.php';
    }

    public function exibirLogin() {
    $msg = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $email = $_POST['email'] ?? null;
        $senha = $_POST['senha'] ?? null;

        $client = new \GuzzleHttp\Client();

        $body = [
            'email'    => $email,
            'password' => $senha
        ];

        try {
            $response = $client->post(
                'https://antqclruyfyzmybomgyw.supabase.co/auth/v1/token?grant_type=password',
                [
                    'headers' => getHeader(),
                    'body'    => json_encode($body)
                ]
            );

            $data = json_decode($response->getBody());

            if (isset($data->access_token)) {
                if (session_status() === PHP_SESSION_NONE) {
                    session_start();
                }
                $_SESSION['usuario'] = $data->user;
                
                header('Location: /dashboard');
                exit();
            }

        } catch (\GuzzleHttp\Exception\ClientException $e) {
            $msg = 'E-mail ou senha incorretos!';
        } catch (\Exception $e) {
            $msg = 'Erro inesperado ao conectar: ' . $e->getMessage();
        }
    }

    require_once __DIR__ . '/../views/auth/login.php';
    }
}

function baseUri($method = ''){
    return 'https://antqclruyfyzmybomgyw.supabase.co/auth/v1/' . $method;
}

function getHeader(){
    return [
        'Content-Type' => 'application/json',
        'apikey' => 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6ImFudHFjbHJ1eWZ5em15Ym9tZ3l3Iiwicm9sZSI6ImFub24iLCJpYXQiOjE3ODU4Nzg5MDEsImV4cCI6MjEwMTQ1NDkwMX0.KZK3gPTSurjlwmDPkO5fk2SsQWy0eZ3KRnFTLQiiE4k',
    ];
}