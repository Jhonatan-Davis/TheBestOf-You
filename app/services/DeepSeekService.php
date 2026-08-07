<?php

require_once __DIR__ . '/../config/supabase.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use GuzzleHttp\Client;
use Dotenv\Dotenv;

class DeepSeekService {
    private string $apikey;
    private string $apiurl;

    public function __construct() {
        // Carrega o .env ANTES de tentar ler as variáveis de ambiente
        $dotenv = Dotenv::createImmutable(dirname(__DIR__, 2));
        $dotenv->safeLoad();

        $this->apikey = $_ENV['DEEPSEEK_API_KEY'] ?? getenv('DEEPSEEK_API_KEY') ?? '';
        $this->apiurl = $_ENV['DEEPSEEK_API_URL'] ?? 'https://api.deepseek.com/v1/chat/completions';
    }

    public function enviarPrompt(string $prompt): string {
        // Define as regras de comportamento do sistema e insere o prompt do usuário
        $payload = [
            'model' => 'deepseek-chat',
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'Você é um nutricionista especialista. Responda sempre formatando a dieta estritamente em uma tabela Markdown com as colunas: Refeição, Alimentos / Descrição, Calorias (kcal), Proteínas (g), Carboidratos (g), Gorduras (g).'
                ],
                [
                    'role' => 'user',
                    'content' => $prompt
                ]
            ],
            'temperature' => 0.7,
        ];

        try {
            $client = new Client([
                'timeout' => 30.0,
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->apikey,
                    'Content-Type'  => 'application/json',
                ]
            ]);

            $response = $client->post($this->apiurl, [
                'json' => $payload
            ]);

            $dados = json_decode($response->getBody()->getContents(), true);

            return $dados['choices'][0]['message']['content'] ?? 'Erro: A IA não retornou nenhum texto.';

        } catch (\GuzzleHttp\Exception\ClientException $e) {
            $erroBody = $e->getResponse()->getBody()->getContents();
            throw new \Exception("Erro na API do DeepSeek: " . $erroBody);

        } catch (\Exception $e) {
            throw new \Exception("Erro ao se comunicar com o DeepSeek: " . $e->getMessage());
        }
    }
}