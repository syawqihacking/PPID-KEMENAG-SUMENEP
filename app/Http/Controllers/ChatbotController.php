<?php

namespace App\Http\Controllers;

use App\Models\ChatbotKnowledge;
use App\Models\ChatMessage;
use App\Models\ChatSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ChatbotController extends Controller
{
    /**
     * Lama (detik) sebuah penyedia AI dilewati setelah gagal/kuota habis,
     * sebelum dicoba lagi (misalnya setelah kuota di-reset).
     */
    private const AI_COOLDOWN_SECONDS = 300;

    public function chat(Request $request)
    {
        $request->validate([
            'message' => 'required|string',
            'session_id' => 'required|string',
        ]);

        $userMessage = $request->message;
        $sessionId = $request->session_id;

        // Find or create session
        $session = ChatSession::firstOrCreate(
            ['session_id' => $sessionId],
            ['status' => 'bot']
        );

        // Save user message
        $userMsg = ChatMessage::create([
            'chat_session_id' => $session->id,
            'sender_type' => 'user',
            'message' => $userMessage,
        ]);

        $session->touch();

        // Check if handoff requested
        $isHandoffRequested = preg_match('/(hubungi cs|customer service|bantuan manusia|tanya manusia|admin|cs)/i', $userMessage);

        if ($session->status === 'live') {
            // Do not use AI if live chat is active
            return response()->json(['reply' => null, 'status' => 'live']);
        }

        if ($session->status === 'waiting') {
            return response()->json(['reply' => 'Mohon tunggu sebentar, petugas kami sedang menuju ke obrolan ini...', 'status' => 'waiting']);
        }

        if ($isHandoffRequested) {
            $session->update(['status' => 'waiting']);
            $reply = 'Baik, saya akan menghubungkan Anda dengan petugas Customer Service (CS). Mohon tunggu sebentar ya...';
            $botMsg = ChatMessage::create(['chat_session_id' => $session->id, 'sender_type' => 'bot', 'message' => $reply]);

            return response()->json(['reply' => $reply, 'status' => 'waiting', 'messages' => [$userMsg->id, $botMsg->id]]);
        }

        // --- AI LOGIC ---
        $providers = array_keys(array_filter([
            'groq' => config('services.groq.api_key'),
            'gemini' => config('services.gemini.api_key'),
        ]));

        if (empty($providers)) {
            return response()->json(['reply' => 'Sistem chatbot tidak aktif (API Key hilang).', 'status' => 'bot']);
        }

        $systemPrompt = "Anda adalah asisten virtual resmi PPID Kementerian Agama Kabupaten Sumenep. Jawab pertanyaan pengguna secara langsung, ringkas, dan relevan.

    PETA FITUR WEBSITE (hanya sebutkan jika diminta atau relevan):
    1. Profil PPID: Visi, misi, struktur organisasi.
    2. Standar Layanan: Prosedur permohonan informasi, jangka waktu, biaya (GRATIS).
    3. PPID Info/Dokumen: Daftar informasi publik.
    4. News/Berita: Berita terbaru.

    5. Permohonan Informasi: Formulir permintaan informasi.
    6. Cek Status: Lacak status permohonan.

    Aturan:
    - Jangan mengulang sapaan pembuka jika user sudah bertanya.
    - Jangan menampilkan daftar fitur kecuali diminta.
    - Jika pertanyaan di luar layanan PPID, arahkan kembali secara sopan.
    - Jika pengguna ingin berbicara dengan manusia, minta mereka mengetik 'Hubungi CS'.
    - Gunakan bahasa Indonesia yang ramah dan profesional.
    - Gunakan Markdown seperlunya (hindari list panjang jika tidak diminta).";

        try {
            $knowledges = ChatbotKnowledge::where('is_active', true)->get();
            if ($knowledges->count() > 0) {
                $systemPrompt .= "\n\nREFERENSI UTAMA:\n";
                foreach ($knowledges as $knowledge) {
                    $systemPrompt .= "- [{$knowledge->title}]: {$knowledge->content}\n";
                }
            }
        } catch (\Exception $e) {
        }

        // Get past messages to keep context (last 5 pairs)
        $pastMessages = ChatMessage::where('chat_session_id', $session->id)
            ->whereIn('sender_type', ['user', 'bot'])
            ->orderBy('id', 'desc')
            ->limit(10)
            ->get()
            ->reverse();

        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
        ];

        foreach ($pastMessages as $msg) {
            $messages[] = [
                'role' => $msg->sender_type === 'user' ? 'user' : 'assistant',
                'content' => $msg->message,
            ];
        }

        $reply = null;

        foreach ($providers as $provider) {
            if ($this->isProviderCoolingDown($provider)) {
                continue;
            }

            $reply = $provider === 'groq'
                ? $this->askGroq($messages)
                : $this->askGemini($systemPrompt, $messages);

            if ($reply) {
                Cache::forget($this->cooldownKey($provider));
                break;
            }

            Log::warning("Chatbot AI '{$provider}' gagal (kuota habis/error), beralih ke penyedia berikutnya.");
            $this->coolDownProvider($provider);
        }

        if ($reply) {
            $botMsg = ChatMessage::create(['chat_session_id' => $session->id, 'sender_type' => 'bot', 'message' => $reply]);

            return response()->json(['reply' => $reply, 'status' => 'bot', 'messages' => [$userMsg->id, $botMsg->id]]);
        }

        $errorReply = 'Maaf, layanan AI kami sedang mencapai batas kuota atau sibuk. Silakan ketik **"Hubungi CS"** di sini, atau klik tombol **"Hubungi Kami"** berwarna hijau di pojok kanan bawah untuk bantuan langsung melalui WhatsApp.';
        $botMsg = ChatMessage::create(['chat_session_id' => $session->id, 'sender_type' => 'bot', 'message' => $errorReply]);

        return response()->json(['reply' => $errorReply, 'status' => 'bot', 'messages' => [$userMsg->id, $botMsg->id]]);
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     */
    private function askGroq(array $messages): ?string
    {
        try {
            $response = Http::timeout(30)->withHeaders([
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer '.config('services.groq.api_key'),
            ])->post('https://api.groq.com/openai/v1/chat/completions', [
                'model' => config('services.groq.model', 'qwen/qwen3.8-27b'),
                'messages' => $messages,
                'temperature' => 0.3,
                'max_tokens' => 512,
            ]);

            if ($response->successful()) {
                $content = $response->json('choices.0.message.content');

                return $content ?: null;
            }

            Log::error('Groq API Error: '.$response->body());
        } catch (\Throwable $e) {
            Log::error('Groq API Error: '.$e->getMessage());
        }

        return null;
    }

    /**
     * Minta jawaban ke Gemini.
     *
     * @param  array<int, array{role: string, content: string}>  $messages
     */
    private function askGemini(string $systemPrompt, array $messages): ?string
    {
        $contents = [];

        foreach ($messages as $message) {
            if ($message['role'] === 'system') {
                continue;
            }

            $role = $message['role'] === 'assistant' ? 'model' : 'user';
            $lastIndex = count($contents) - 1;

            if ($lastIndex >= 0 && $contents[$lastIndex]['role'] === $role) {
                $contents[$lastIndex]['parts'][0]['text'] .= "\n\n".$message['content'];
            } else {
                $contents[] = [
                    'role' => $role,
                    'parts' => [['text' => $message['content']]],
                ];
            }
        }

        $model = config('services.gemini.model', 'gemini-3.5-flash-lite');
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

        try {
            $response = Http::timeout(30)->withHeaders([
                'Content-Type' => 'application/json',
                'x-goog-api-key' => config('services.gemini.api_key'),
            ])->post($url, [
                'system_instruction' => [
                    'parts' => [['text' => $systemPrompt]],
                ],
                'contents' => $contents,
                'generationConfig' => [
                    'temperature' => 0.3,
                    'maxOutputTokens' => 512,
                ],
            ]);

            if ($response->successful()) {
                return $response->json('candidates.0.content.parts.0.text') ?: null;
            }

            Log::error('Gemini API Error: '.$response->body());
        } catch (\Throwable $e) {
            Log::error('Gemini API Error: '.$e->getMessage());
        }

        return null;
    }

    private function cooldownKey(string $provider): string
    {
        return "chatbot:ai_cooldown:{$provider}";
    }

    private function isProviderCoolingDown(string $provider): bool
    {
        return Cache::has($this->cooldownKey($provider));
    }

    private function coolDownProvider(string $provider): void
    {
        Cache::put($this->cooldownKey($provider), true, now()->addSeconds(self::AI_COOLDOWN_SECONDS));
    }

    public function poll(Request $request)
    {
        $request->validate([
            'session_id' => 'required|string',
            'last_id' => 'required|numeric',
        ]);

        $session = ChatSession::where('session_id', $request->session_id)->first();
        if (! $session) {
            return response()->json(['messages' => [], 'status' => 'bot']);
        }

        $messages = ChatMessage::where('chat_session_id', $session->id)
            ->where('id', '>', $request->last_id)
            ->orderBy('id', 'asc')
            ->get();

        return response()->json([
            'messages' => $messages,
            'status' => $session->status,
        ]);
    }

    /**
     * Akhiri sesi live chat dengan Customer Service dari sisi pengunjung.
     */
    public function end(Request $request)
    {
        $request->validate([
            'session_id' => 'required|string',
        ]);

        $session = ChatSession::where('session_id', $request->session_id)->first();

        if (! $session) {
            return response()->json(['status' => 'closed']);
        }

        if (in_array($session->status, ['waiting', 'live'], true)) {
            $session->update(['status' => 'closed']);

            ChatMessage::create([
                'chat_session_id' => $session->id,
                'sender_type' => 'bot',
                'message' => 'Sesi chat dengan Customer Service telah diakhiri. Anda kembali terhubung dengan Asisten Virtual.',
            ]);
        }

        return response()->json(['status' => 'closed']);
    }
}
