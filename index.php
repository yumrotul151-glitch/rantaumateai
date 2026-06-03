<?php
session_start();

// Load Config & Providers
if (file_exists(__DIR__ . '/config/env.php')) {
    require_once __DIR__ . '/config/env.php';
}
require_once __DIR__ . '/src/GeminiProvider.php';
require_once __DIR__ . '/src/GroqProvider.php';
require_once __DIR__ . '/src/RantauMateContext.php';

// Inisialisasi variabel untuk form dan response
$responseOutput = '';
$errorMsg = '';
$isLoading = false;

// Validasi dan Sanitasi Input (Tersedia untuk form value)
$origin = isset($_POST['origin']) ? trim(htmlspecialchars($_POST['origin'])) : '';
$destination = isset($_POST['destination']) ? trim(htmlspecialchars($_POST['destination'])) : '';
$category = isset($_POST['category']) ? trim(htmlspecialchars($_POST['category'])) : '';
$question = isset($_POST['question']) ? trim(htmlspecialchars($_POST['question'])) : '';
$aiModel = isset($_POST['ai_model']) ? trim(htmlspecialchars($_POST['ai_model'])) : 'groq';

// Proses Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($origin) || empty($destination) || empty($category) || empty($question)) {
        $errorMsg = 'Harap isi daerah asal, tujuan, kategori, dan pertanyaan.';
    } else {
        // Strategy Pattern: Pilih AI Provider secara dinamis
        $provider = ($aiModel === 'groq') ? new GroqProvider() : new GeminiProvider();
        $aiContext = new RantauMateContext($provider);

        // Susun Prompt sesuai Ketentuan
        $systemInstructions = "
Kamu adalah ahli bahasa dan budaya Indonesia, penerjemah, dan konsultan komunikasi sosial.
Gunakan Bahasa Indonesia yang mudah dipahami, ramah, edukatif, dan informatif.
Fokus pada budaya lokal, etika sosial, bahasa sehari-hari, dan adaptasi lingkungan baru.
HINDARI stereotip negatif, diskriminasi, dan generalisasi berlebihan terhadap suku/daerah manapun.

Bantu pengguna memahami dan menerjemahkan interaksi sosial berikut:
Bahasa/Budaya Asal: {$origin}
Bahasa/Budaya Tujuan: {$destination}
Kategori Bantuan: {$category}
Pertanyaan/Kalimat: {$question}

PENTING: Dalam memberikan penjelasan dan contoh percakapan, kamu WAJIB menampilkan kalimat dalam DUA BAHASA secara berdampingan (yaitu dalam {$origin} dan terjemahannya dalam {$destination}).

Berikan jawaban dengan format terstruktur persis seperti berikut (jangan ubah strukturnya, gunakan penomoran):
1. Ringkasan Situasi
2. Pemahaman Lintas Budaya (Perbedaan/kesamaan antara {$origin} dan {$destination})
3. Etika Sosial yang Dianjurkan
4. Contoh Percakapan / Terjemahan (Sajikan dialog berpasangan: teks {$origin} beserta teks {$destination})
5. Tips Praktis Adaptasi
6. Hal yang Sebaiknya Dihindari
";

        // Generate response
        $responseOutput = $aiContext->execute($systemInstructions);
        
        // Simpan ke Riwayat (Session) jika tidak ada curl error
        if (strpos($responseOutput, 'Error cURL') === false && strpos($responseOutput, 'HTTP Error') === false) {
             if (!isset($_SESSION['history'])) {
                 $_SESSION['history'] = [];
             }
             // Simpan ke awal array
             array_unshift($_SESSION['history'], [
                 'time' => date('Y-m-d H:i:s'),
                 'question' => $question,
                 'destination' => $destination,
                 'category' => $category,
                 'model' => $aiModel,
                 'answer' => $responseOutput
             ]);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RantauMate AI - Cultural Adaptation Assistant</title>
    <!-- Menggunakan Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Inter Font untuk tampilan modern & elegan -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc; /* Slate 50 */
            color: #1e293b; /* Slate 800 */
        }
        .markdown-body h3 { font-size: 1.125rem; font-weight: 600; margin-top: 1rem; margin-bottom: 0.5rem; color: #0f172a; }
        .markdown-body p { margin-bottom: 0.75rem; line-height: 1.6; }
        .markdown-body ul, .markdown-body ol { margin-bottom: 1rem; padding-left: 1.5rem; }
        .markdown-body li { margin-bottom: 0.25rem; }
        /* Loader Spinner */
        .loader {
            border: 3px solid #f3f3f3;
            border-top: 3px solid #2563eb;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            animation: spin 1s linear infinite;
            display: inline-block;
            vertical-align: middle;
            margin-right: 8px;
        }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
    </style>
</head>
<body class="min-h-screen flex flex-col items-center py-10 px-4">

    <!-- Header Section -->
    <header class="w-full max-w-5xl mb-10 text-center">
        <h1 class="text-3xl md:text-4xl font-bold text-blue-600 mb-2">RantauMate AI</h1>
        <p class="text-slate-500 text-sm md:text-base max-w-xl mx-auto">
            Asisten cerdas untuk membantu adaptasi budaya lokal, bahasa daerah, dan etika sosial di lingkungan baru Anda.
        </p>
    </header>

    <!-- Main Content -->
    <main class="w-full max-w-5xl grid grid-cols-1 lg:grid-cols-12 gap-8">
        
        <!-- Form Section -->
        <section class="lg:col-span-5 bg-white p-6 md:p-8 rounded-2xl shadow-sm border border-slate-100">
            <h2 class="text-lg font-semibold mb-6 flex items-center text-slate-700">
                <svg class="w-5 h-5 mr-2 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                Minta Bantuan Adaptasi
            </h2>
            
            <?php if (!empty($errorMsg)): ?>
                <div class="mb-4 p-3 bg-red-50 text-red-600 text-sm rounded-lg border border-red-100">
                    <?= $errorMsg ?>
                </div>
            <?php endif; ?>

            <form action="" method="POST" id="rantauForm" class="space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-600 mb-1">Bahasa/Budaya Asal</label>
                        <select name="origin" required class="w-full px-4 py-2 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-colors bg-slate-50 text-slate-700 appearance-none">
                            <option value="">Pilih Bahasa Asal...</option>
                            <option value="Bahasa Indonesia" <?= $origin === 'Bahasa Indonesia' ? 'selected' : '' ?>>Bahasa Indonesia</option>
                            <option value="Bahasa Jawa" <?= $origin === 'Bahasa Jawa' ? 'selected' : '' ?>>Bahasa Jawa</option>
                            <option value="Bahasa Sunda" <?= $origin === 'Bahasa Sunda' ? 'selected' : '' ?>>Bahasa Sunda</option>
                            <option value="Bahasa Madura" <?= $origin === 'Bahasa Madura' ? 'selected' : '' ?>>Bahasa Madura</option>
                            <option value="Bahasa Minang" <?= $origin === 'Bahasa Minang' ? 'selected' : '' ?>>Bahasa Minang</option>
                            <option value="Bahasa Batak" <?= $origin === 'Bahasa Batak' ? 'selected' : '' ?>>Bahasa Batak</option>
                            <option value="Bahasa Bali" <?= $origin === 'Bahasa Bali' ? 'selected' : '' ?>>Bahasa Bali</option>
                            <option value="Bahasa Bugis" <?= $origin === 'Bahasa Bugis' ? 'selected' : '' ?>>Bahasa Bugis</option>
                            <option value="Bahasa Betawi" <?= $origin === 'Bahasa Betawi' ? 'selected' : '' ?>>Bahasa Betawi</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-600 mb-1">Bahasa/Budaya Tujuan</label>
                        <select name="destination" required class="w-full px-4 py-2 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-colors bg-slate-50 text-slate-700 appearance-none">
                            <option value="">Pilih Bahasa Tujuan...</option>
                            <option value="Bahasa Indonesia" <?= $destination === 'Bahasa Indonesia' ? 'selected' : '' ?>>Bahasa Indonesia</option>
                            <option value="Bahasa Jawa" <?= $destination === 'Bahasa Jawa' ? 'selected' : '' ?>>Bahasa Jawa</option>
                            <option value="Bahasa Sunda" <?= $destination === 'Bahasa Sunda' ? 'selected' : '' ?>>Bahasa Sunda</option>
                            <option value="Bahasa Madura" <?= $destination === 'Bahasa Madura' ? 'selected' : '' ?>>Bahasa Madura</option>
                            <option value="Bahasa Minang" <?= $destination === 'Bahasa Minang' ? 'selected' : '' ?>>Bahasa Minang</option>
                            <option value="Bahasa Batak" <?= $destination === 'Bahasa Batak' ? 'selected' : '' ?>>Bahasa Batak</option>
                            <option value="Bahasa Bali" <?= $destination === 'Bahasa Bali' ? 'selected' : '' ?>>Bahasa Bali</option>
                            <option value="Bahasa Bugis" <?= $destination === 'Bahasa Bugis' ? 'selected' : '' ?>>Bahasa Bugis</option>
                            <option value="Bahasa Betawi" <?= $destination === 'Bahasa Betawi' ? 'selected' : '' ?>>Bahasa Betawi</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-600 mb-1">Kategori Bantuan</label>
                    <select name="category" required class="w-full px-4 py-2 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-colors bg-slate-50 text-slate-700 appearance-none">
                        <option value="">Pilih Kategori...</option>
                        <option value="Panduan Budaya Lokal" <?= $category === 'Panduan Budaya Lokal' ? 'selected' : '' ?>>Panduan Budaya Lokal</option>
                        <option value="Penerjemah Bahasa Daerah" <?= $category === 'Penerjemah Bahasa Daerah' ? 'selected' : '' ?>>Penerjemah Bahasa Daerah</option>
                        <option value="Simulasi Percakapan" <?= $category === 'Simulasi Percakapan' ? 'selected' : '' ?>>Simulasi Percakapan</option>
                        <option value="Bantuan Menawar di Pasar" <?= $category === 'Bantuan Menawar di Pasar' ? 'selected' : '' ?>>Bantuan Menawar di Pasar</option>
                        <option value="Etika Sosial" <?= $category === 'Etika Sosial' ? 'selected' : '' ?>>Etika Sosial</option>
                        <option value="Panduan Adaptasi Kerja" <?= $category === 'Panduan Adaptasi Kerja' ? 'selected' : '' ?>>Panduan Adaptasi Kerja</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-600 mb-1">Pilih Model AI</label>
                    <select name="ai_model" class="w-full px-4 py-2 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-colors bg-slate-50 text-slate-700 appearance-none">
                        <option value="groq" <?= $aiModel === 'groq' ? 'selected' : '' ?>>Groq Llama 3 (Default)</option>
                        <option value="gemini" <?= $aiModel === 'gemini' ? 'selected' : '' ?>>Google Gemini</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-600 mb-1">Pertanyaan Anda</label>
                    <textarea name="question" rows="3" required placeholder="Contoh: Apa budaya dan etika yang perlu saya pahami agar mudah beradaptasi?"
                              class="w-full px-4 py-2 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-colors bg-slate-50 resize-none"><?= $question ?></textarea>
                </div>

                <button type="submit" id="submitBtn" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-2.5 px-4 rounded-xl transition-colors mt-2 flex justify-center items-center">
                    <span id="btnText">Dapatkan Panduan</span>
                    <span id="loadingIndicator" class="hidden"><span class="loader"></span> Memproses...</span>
                </button>
            </form>
        </section>

        <!-- Result & History Section -->
        <section class="lg:col-span-7 flex flex-col gap-6">
            
            <!-- AI Response Box -->
            <div class="bg-white p-6 md:p-8 rounded-2xl shadow-sm border border-slate-100 min-h-[300px] flex flex-col">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-lg font-semibold text-slate-700">Hasil Analisis AI</h2>
                    <?php if (!empty($responseOutput)): ?>
                        <button onclick="copyToClipboard()" class="text-sm px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg transition-colors flex items-center">
                            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>
                            Copy
                        </button>
                    <?php endif; ?>
                </div>

                <div class="flex-grow">
                    <?php if (!empty($responseOutput)): ?>
                        <div id="aiResult" class="markdown-body text-sm whitespace-pre-wrap text-slate-600"><?= htmlspecialchars($responseOutput) ?></div>
                    <?php else: ?>
                        <div class="h-full flex flex-col items-center justify-center text-slate-400">
                            <svg class="w-12 h-12 mb-3 text-slate-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 002-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                            <p class="text-sm">Silakan isi form di samping untuk mendapatkan panduan adaptasi.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- History Box -->
            <?php if (isset($_SESSION['history']) && count($_SESSION['history']) > 0): ?>
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100">
                <h3 class="text-sm font-semibold text-slate-700 mb-4 uppercase tracking-wider">Riwayat Pertanyaan</h3>
                <div class="space-y-4 max-h-64 overflow-y-auto pr-2 custom-scrollbar">
                    <?php foreach ($_SESSION['history'] as $hist): ?>
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-100">
                            <div class="flex justify-between items-start mb-2">
                                <span class="text-xs font-medium px-2 py-1 bg-blue-100 text-blue-700 rounded-md">
                                    <?= htmlspecialchars($hist['category']) ?>
                                </span>
                                <span class="text-xs text-slate-400 flex items-center">
                                    <span class="mr-1 capitalize font-medium text-slate-500"><?= htmlspecialchars($hist['model']) ?></span>
                                    &bull; <?= date('H:i', strtotime($hist['time'])) ?>
                                </span>
                            </div>
                            <p class="text-sm font-medium text-slate-700 mb-1">
                                Tujuan: <?= htmlspecialchars($hist['destination']) ?>
                            </p>
                            <p class="text-sm text-slate-500 italic mb-2">"<?= htmlspecialchars($hist['question']) ?>"</p>
                            
                            <details class="text-sm text-slate-600">
                                <summary class="cursor-pointer text-blue-600 font-medium hover:underline outline-none">Lihat Jawaban</summary>
                                <div class="mt-2 p-3 bg-white border border-slate-100 rounded-lg whitespace-pre-wrap text-xs"><?= htmlspecialchars($hist['answer']) ?></div>
                            </details>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
        </section>
    </main>

    <!-- Toast Notification for Copy -->
    <div id="toast" class="fixed bottom-5 right-5 bg-slate-800 text-white px-4 py-2 rounded-lg shadow-lg opacity-0 transition-opacity duration-300 pointer-events-none text-sm font-medium z-50">
        Disalin ke clipboard!
    </div>

    <script>
        // Interactivity: Loading Indicator
        const form = document.getElementById('rantauForm');
        const submitBtn = document.getElementById('submitBtn');
        const btnText = document.getElementById('btnText');
        const loadingIndicator = document.getElementById('loadingIndicator');

        form.addEventListener('submit', function() {
            submitBtn.disabled = true;
            submitBtn.classList.add('opacity-80', 'cursor-not-allowed');
            btnText.classList.add('hidden');
            loadingIndicator.classList.remove('hidden');
        });

        // Interactivity: Copy to Clipboard
        function copyToClipboard() {
            const aiResult = document.getElementById('aiResult');
            if (aiResult) {
                const text = aiResult.innerText;
                navigator.clipboard.writeText(text).then(() => {
                    const toast = document.getElementById('toast');
                    toast.classList.remove('opacity-0');
                    setTimeout(() => {
                        toast.classList.add('opacity-0');
                    }, 2500);
                }).catch(err => {
                    console.error('Failed to copy text: ', err);
                });
            }
        }
    </script>
</body>
</html>
