<?php
if (!defined('GLPI_ROOT')) {
    die("Sorry. You can't access this file directly");
}

class PluginProjectsummaryAi {

    public static function generateSummary($projectName, $projectStatus, $projectPercent, $projectContent, $tasks, $provider, $apiKey) {
        
        // LIMPEZA EXTREMA: Remove qualquer espaço, quebra de linha ou caractere invisível da chave
        $apiKey = preg_replace('/\s+/', '', $apiKey);

        if (empty($apiKey)) {
            return "<p style='color:red;'>Erro: A chave da API não foi configurada no painel do plugin.</p>";
        }

        $prompt = "Aja como um gerente de projetos sênior. Escreva um sumário executivo profissional baseado nos dados abaixo.\n";
        $prompt .= "Instrução Crítica: Retorne APENAS código HTML válido e limpo, sem marcações de markdown como ```html. Use tags como <h3>, <p>, <ul>, <li> e <strong> para formatar o texto.\n\n";
        
        $prompt .= "=== DADOS DO PROJETO ===\n";
        $prompt .= "Título: {$projectName}\n";
        $prompt .= "Status Atual: {$projectStatus} ({$projectPercent}% concluído)\n";
        $prompt .= "Descrição e Objetivo: {$projectContent}\n\n";
        
        $prompt .= "=== TAREFAS VINCULADAS ===\n";
        if (empty($tasks)) {
            $prompt .= "Nenhuma tarefa cadastrada.\n";
        } else {
            foreach ($tasks as $t) {
                $prompt .= "- NOME: {$t['name']} | STATUS: {$t['status']} | PROGRESSO: {$t['percent']}%\n";
            }
        }

        // Roteador de IA
        switch ($provider) {
            case 'openai': return self::callOpenAI($prompt, $apiKey);
            case 'claude': return self::callClaude($prompt, $apiKey);
            case 'perplexity': return self::callPerplexity($prompt, $apiKey);
            case 'deepseek': return self::callDeepSeek($prompt, $apiKey);
            case 'gemini':
            default: return self::callGemini($prompt, $apiKey);
        }
    }

    // 1. Google Gemini
    private static function callGemini($prompt, $apiKey) {
        // A URL deve ser uma string simples e limpa:
        $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=" . $apiKey;
        
        $data = [
            "contents" => [
                [
                    "parts" => [
                        ["text" => $prompt]
                    ]
                ]
            ], 
            "generationConfig" => [
                "temperature" => 0.3
            ]
        ];
        
        return self::executeCurl($url, $data, ['Content-Type: application/json'], 'gemini');
    }

    // 2. OpenAI (ChatGPT)
    private static function callOpenAI($prompt, $apiKey) {
        $url = "https://api.openai.com/v1/chat/completions";
        $data = [
            "model" => "gpt-4o-mini", // Modelo rápido e barato
            "messages" => [
                ["role" => "system", "content" => "Você é um assistente que retorna apenas HTML limpo."],
                ["role" => "user", "content" => $prompt]
            ],
            "temperature" => 0.3
        ];
        return self::executeCurl($url, $data, ["Content-Type: application/json", "Authorization: Bearer " . $apiKey], 'openai');
    }

    // 3. Anthropic Claude
    private static function callClaude($prompt, $apiKey) {
        $url = "https://api.anthropic.com/v1/messages";
        $data = [
            "model" => "claude-3-haiku-20240307",
            "max_tokens" => 2000,
            "system" => "Você é um assistente que retorna apenas HTML limpo.",
            "messages" => [["role" => "user", "content" => $prompt]],
            "temperature" => 0.3
        ];
        return self::executeCurl($url, $data, ["x-api-key: " . $apiKey, "anthropic-version: 2023-06-01", "content-type: application/json"], 'claude');
    }

    // 4. Perplexity AI
    private static function callPerplexity($prompt, $apiKey) {
        $url = "https://api.perplexity.ai/chat/completions";
        $data = [
            "model" => "sonar-small-chat", 
            "messages" => [
                ["role" => "system", "content" => "Você é um assistente que retorna apenas HTML limpo."],
                ["role" => "user", "content" => $prompt]
            ],
            "temperature" => 0.3
        ];
        return self::executeCurl($url, $data, ["Content-Type: application/json", "Authorization: Bearer " . $apiKey], 'openai'); 
    }

    // 5. DeepSeek
    private static function callDeepSeek($prompt, $apiKey) {
        $url = "https://api.deepseek.com/chat/completions";
        $data = [
            "model" => "deepseek-chat",
            "messages" => [
                ["role" => "system", "content" => "Você é um assistente que retorna apenas HTML limpo."],
                ["role" => "user", "content" => $prompt]
            ],
            "temperature" => 0.3
        ];
        return self::executeCurl($url, $data, ["Content-Type: application/json", "Authorization: Bearer " . $apiKey], 'openai'); 
    }

    // Motor Central de Requisições HTTP (Blindado contra HTTP 0)
    private static function executeCurl($url, $data, $headers, $parserType) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        
        // Força a ignorar verificações de certificado SSL que costumam travar servidores locais
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); 
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0); 
        
        // Adiciona um tempo limite para evitar que o servidor fique travado
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_err = curl_error($ch);
        curl_close($ch);

        // Se a conexão não chegou na internet (Erro HTTP 0)
        if ($response === false || $http_code == 0) {
            $safe_url = preg_replace('/key=[^&]*/', 'key=***MASCARADA***', $url);
            $safe_url = preg_replace('/Bearer [a-zA-Z0-9\-_]+/', 'Bearer ***MASCARADA***', $safe_url);
            
            return "<div style='background: #f8d7da; padding: 15px; color: #721c24; border: 1px solid #f5c6cb;'>
                    <strong>Erro Crítico de Conexão (HTTP 0):</strong><br>
                    O seu servidor GLPI não conseguiu acessar a internet ou formar a URL corretamente.<br><br>
                    <strong>URL Tentada:</strong> {$safe_url}<br>
                    <strong>Detalhe Técnico do PHP:</strong> " . ($curl_err ?: 'Nenhum erro reportado pelo motor cURL') . "
                    </div>";
        }

        $json = json_decode($response, true);
        $html = '';

        if ($parserType == 'gemini' && isset($json['candidates'][0]['content']['parts'][0]['text'])) {
            $html = $json['candidates'][0]['content']['parts'][0]['text'];
        } elseif ($parserType == 'openai' && isset($json['choices'][0]['message']['content'])) {
            $html = $json['choices'][0]['message']['content'];
        } elseif ($parserType == 'claude' && isset($json['content'][0]['text'])) {
            $html = $json['content'][0]['text'];
        } else {
            return "<div style='background: #fff3cd; padding: 10px; color: #856404;'>
                    <strong>Resposta inesperada da API (Código HTTP: {$http_code}):</strong><br>
                    <pre style='font-size: 10px;'>" . htmlspecialchars($response) . "</pre>
                    </div>";
        }

        return trim(str_replace(['```html', '```'], '', $html));
    }
}