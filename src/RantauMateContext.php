<?php
require_once __DIR__ . '/AiProviderInterface.php';

/**
 * Class RantauMateContext
 * Context class untuk mengeksekusi Strategy Pattern.
 */
class RantauMateContext {
    private AiProviderInterface $provider;

    public function __construct(AiProviderInterface $provider) {
        $this->provider = $provider;
    }

    /**
     * Mengganti provider AI pada runtime jika diperlukan.
     */
    public function setProvider(AiProviderInterface $provider): void {
        $this->provider = $provider;
    }

    /**
     * Mengeksekusi generasi respon menggunakan provider yang sedang aktif.
     */
    public function execute(string $prompt): string {
        return $this->provider->generateResponse($prompt);
    }
}
