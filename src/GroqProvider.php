<?php
require_once __DIR__ . '/AiProviderInterface.php';

class GroqProvider implements AiProviderInterface {
    private string $apiKey;
    private string $endpoint;
    private string $model;

    public function __construct() {
        // Ambil API Key dari constant (diset di config/env.php)
        $this->apiKey = defined('GROQ_API_KEY') ? GROQ_API_KEY : '';
        $this->endpoint = 'https://api.groq.com/openai/v1/chat/completions';
        // Model Llama 3.1 terbaru yang tersedia di Groq (karena llama3-8b-8192 sudah decommissioned)
        $this->model = 'llama-3.1-8b-instant'; 
    }

    public function generateResponse(string $prompt): string {
        if (empty($this->apiKey) || $this->apiKey === 'YOUR_GROQ_API_KEY_HERE') {
            return "Error: Groq API Key belum dikonfigurasi.";
        }

        $data = [
            'model' => $this->model,
            'messages' => [
                [
                    'role' => 'user',
                    'content' => $prompt
                ]
            ],
            'temperature' => 0.7
        ];

        $ch = curl_init($this->endpoint);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $this->apiKey,
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        // SSL Verify false hanya untuk mempermudah di XAMPP lokal
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if(curl_errno($ch)){
            $errorMsg = curl_error($ch);
            curl_close($ch);
            return "Error cURL (Groq): " . $errorMsg;
        }

        curl_close($ch);

        $result = json_decode($response, true);
        
        if ($httpCode >= 200 && $httpCode < 300) {
            if (isset($result['choices'][0]['message']['content'])) {
                return $result['choices'][0]['message']['content'];
            }
            return "Error: Format response dari Groq tidak sesuai dugaan.";
        } else {
            $errorMsg = isset($result['error']['message']) ? $result['error']['message'] : 'Unknown HTTP Error';
            return "HTTP Error ($httpCode) dari Groq: $errorMsg";
        }
    }
}
