<?php
/**
 * Interface AiProviderInterface
 * Kontrak untuk setiap provider AI (Gemini, Groq, dll).
 */
interface AiProviderInterface {
    /**
     * Menghasilkan response dari AI berdasarkan prompt yang diberikan.
     * 
     * @param string $prompt Pertanyaan atau instruksi dari user.
     * @return string Jawaban dari AI atau pesan error.
     */
    public function generateResponse(string $prompt): string;
}
