<?php
require_once __DIR__ . '/AiProviderInterface.php';

class GeminiProvider implements AiProviderInterface {
    private string $apiKey;
    private string $endpoint;

    public function __construct() {
        // Ambil API Key dari constant (diset di config/env.php)
        $this->apiKey = defined('GEMINI_API_KEY') ? GEMINI_API_KEY : '';
        $this->endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=' . $this->apiKey;
    }

    public function generateResponse(string $prompt): string {
        if (empty($this->apiKey) || $this->apiKey === 'YOUR_GEMINI_API_KEY_HERE') {
            return "Error: Gemini API Key belum dikonfigurasi.";
        }

        $data = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt]
                    ]
                ]
            ]
        ];

        $ch = curl_init($this->endpoint);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        // Hindari timeout yang terlalu cepat karena AI butuh waktu berpikir
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        // SSL Verify false hanya untuk mempermudah di XAMPP lokal (sebaiknya true di production dengan sertifikat valid)
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); 

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if(curl_errno($ch)){
            $errorMsg = curl_error($ch);
            curl_close($ch);
            return "Error cURL (Gemini): " . $errorMsg;
        }

        curl_close($ch);

        $result = json_decode($response, true);
        
        if ($httpCode >= 200 && $httpCode < 300) {
            if (isset($result['candidates'][0]['content']['parts'][0]['text'])) {
                return $result['candidates'][0]['content']['parts'][0]['text'];
            }
            return "Error: Format response dari Gemini tidak sesuai dugaan.";
        } else {
            $errorMsg = isset($result['error']['message']) ? $result['error']['message'] : 'Unknown HTTP Error';
            return "HTTP Error ($httpCode) dari Gemini: $errorMsg";
        }
    }
}
