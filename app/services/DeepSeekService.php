<?php

require_once __DIR__ . '/../config/supabase.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use GuzzleHttp\Client;
use Dotenv\Dotenv;

class DeepSeekService {
    private string $apikey;
    private string $apiurl;

    public function __construct() {
        $dotenv = Dotenv::createImmutable(dirname(__DIR__, 2));
        $dotenv->safeLoad();

        $this->apikey = $_ENV['DEEPSEEK_API_KEY'] ?? getenv('DEEPSEEK_API_KEY') ?? '';
        $this->apiurl = $_ENV['DEEPSEEK_API_URL'] ?? 'https://api.deepseek.com/v1/chat/completions';
    }

    public function montarPromptDieta(array $dadosUsuario, array $alimentosEscolhidos = [], int $numRefeicoes = 4): string 
    {
        $alimentosStr = !empty($alimentosEscolhidos) 
            ? implode(', ', $alimentosEscolhidos) 
            : 'Sem preferência específica (utilizar alimentos variados e saudáveis)';

        return "
    Atue como um nutricionista esportivo de alto nível e monte um plano alimentar personalizado com base nos seguintes dados:

    ### 🎯 PERFIL E METAS DO USUÁRIO
    - **Objetivo Principal:** {$dadosUsuario['objetivo']}
    - **Meta Calórica Diária:** {$dadosUsuario['tmb_total']} kcal
    - **Proteínas Alvo:** {$dadosUsuario['prot_necessarias']}g
    - **Carboidratos Alvo:** {$dadosUsuario['carbo_necessarias']}g
    - **Gorduras Alvo:** {$dadosUsuario['gord_necessarias']}g
    - **Número de Refeições Desejado:** {$numRefeicoes}
    - **Alimentos Preferenciais:** {$alimentosStr}

    ---

    ### 📋 REGRAS RÍGIDAS DE MONTAGEM E FORMATAÇÃO:
    1. **Divisão de Refeições:** Distribua os macronutrientes totais igualmente ou de forma lógica entre as {$numRefeicoes} refeições (ex: Café da Manhã, Almoço, Lanche, Jantar).
    2. **Precisão de Macros:** A soma de todas as refeições DEVE bater o mais próximo possível das metas diárias informadas.
    3. **Formato Obrigatório:** Retorne **Apenas** a tabela final formatada em Markdown com as seguintes colunas exatas:
    | Refeição | Alimentos / Descrição | Quantidade (g/ml) | Calorias (kcal) | Proteínas (g) | Carboidratos (g) | Gorduras (g) |
    4. **Resumo Final:** No rodapé da tabela, adicione uma linha de **TOTAL** somando as calorias e os macronutrientes da dieta completa.
    5. **Avisos:** Não adicione introduções, saudações ou explicações fora da tabela.
    ";
    }

    public function enviarPrompt(string $prompt): string {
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