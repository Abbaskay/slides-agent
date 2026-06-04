<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SlidesController extends Controller
{
    protected string $difyApiUrl;

    public function __construct()
    {
        $this->difyApiUrl = config('services.dify.url', env('DIFY_API_URL', ''));
        Log::info('SlidesController: initialized', [
            'dify_configured' => !empty($this->difyApiUrl),
        ]);
    }

    protected function callDify(array $inputs, string $apiKey, string $conversationId = ''): array
    {
        $workflow = $inputs['topic'] ?? $inputs['project_title'] ?? 'unknown';
        Log::info('Slides: callDify start', [
            'workflow' => $workflow,
            'has_api_key' => !empty($apiKey),
            'has_conversation' => !empty($conversationId),
        ]);

        if (!$this->difyApiUrl || !$apiKey) {
            Log::warning('Slides: Dify not configured');
            return ['reply' => 'Dify is not configured. Please set DIFY_API_URL and the required API key.', 'source' => 'fallback'];
        }

        $cacheKey = 'dify_slides_' . md5(json_encode($inputs) . $apiKey . $conversationId);

        try {
            $data = Cache::store('file')->remember($cacheKey, 3600, function () use ($inputs, $apiKey, $conversationId) {
                $payload = [
                    'inputs' => $inputs,
                    'response_mode' => 'blocking',
                    'user' => 'slides-agent',
                ];
                if ($conversationId) {
                    $payload['conversation_id'] = $conversationId;
                }

                $response = Http::timeout(60)->withHeaders([
                    'Authorization' => 'Bearer ' . $apiKey,
                    'Content-Type' => 'application/json',
                ])->post($this->difyApiUrl, $payload);

                $response->throw();
                return $response->json();
            });

            $outputs = $data['data'] ?? $data;
            $reply = $outputs['outputs']['text']
                ?? $outputs['outputs']['reply']
                ?? $outputs['outputs']['output']
                ?? $outputs['outputs']['result']
                ?? $outputs['answer']
                ?? (is_array($outputs['outputs'] ?? null) ? reset($outputs['outputs']) : null)
                ?? 'No output generated.';

            $reply = preg_replace('/<think>[\s\S]*?<\/think>/', '', $reply);
            $reply = trim($reply);

            Log::info('Slides: Dify response processed', [
                'workflow' => $workflow,
                'reply_length' => mb_strlen($reply),
                'conversation_id' => $data['conversation_id'] ?? null,
            ]);

            return [
                'reply' => $reply,
                'source' => 'dify',
                'conversation_id' => $data['conversation_id'] ?? null,
            ];
        } catch (\Exception $e) {
            Log::error('SlidesAgent Dify API call failed', [
                'error' => $e->getMessage(),
                'workflow' => $inputs['topic'] ?? 'unknown',
            ]);
            return [
                'reply' => 'An error occurred while processing your request. Please try again later.',
                'source' => 'error',
            ];
        }
    }

    public function generateSlides(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'topic' => 'required|string',
            'mode' => 'nullable|string',
            'slide_count' => 'nullable|integer',
            'theme' => 'nullable|string',
            'research_context' => 'nullable|string',
            'conversation_id' => 'nullable|string',
        ]);

        $requestedCount = (int) ($validated['slide_count'] ?? 10);
        Log::info('Slides: generateSlides', ['topic' => $validated['topic'], 'mode' => $validated['mode'] ?? 'standard', 'requested_count' => $requestedCount]);

        $result = $this->callDify([
            'topic' => $validated['topic'],
            'mode' => $validated['mode'] ?? 'standard',
            'slide_count' => $validated['slide_count'] ?? 10,
            'theme' => $validated['theme'] ?? '',
            'research_context' => $validated['research_context'] ?? '',
        ], config('services.dify.key_slides_agent', env('DIFY_APP_KEY_SLIDES_AGENT', '')), $validated['conversation_id'] ?? '');

        // Trim excess slides if the model generated more than requested
        if ($result['source'] === 'dify' && $requestedCount > 0 && !empty($result['reply'])) {
            $result['reply'] = $this->trimSlidesToCount($result['reply'], $requestedCount);
        }

        Log::info('Slides: generateSlides done', ['source' => $result['source'] ?? 'unknown']);
        return response()->json($result);
    }

    /**
     * Parse the Dify response JSON and trim slides to the requested count.
     */
    protected function trimSlidesToCount(string $reply, int $requestedCount): string
    {
        $clean = preg_replace('/^```(?:json)?\s*/i', '', $reply);
        $clean = preg_replace('/\s*```$/i', '', $clean);
        if (preg_match('/\{[\s\S]*\}/', $clean, $matches)) {
            $data = json_decode($matches[0], true);
            if ($data && (isset($data['slides']) || isset($data['presentation']))) {
                $key = isset($data['slides']) ? 'slides' : 'presentation';
                $count = count($data[$key]);
                if ($count > $requestedCount) {
                    $data[$key] = array_slice($data[$key], 0, $requestedCount);
                    $trimmed = json_encode($data);
                    Log::info('Slides: trimmed slide count', [
                        'requested' => $requestedCount,
                        'original' => $count,
                        'trimmed_to' => $requestedCount,
                    ]);
                    return $trimmed;
                }
            }
        }
        return $reply;
    }

    public function generateOutline(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'topic' => 'required|string',
            'mode' => 'nullable|string',
            'slide_count' => 'nullable|integer',
            'guide_answers' => 'nullable|array',
            'conversation_id' => 'nullable|string',
        ]);

        Log::info('Slides: generateOutline', ['topic' => $validated['topic'], 'slide_count' => $validated['slide_count'] ?? 10]);

        $result = $this->callDify([
            'topic' => $validated['topic'],
            'mode' => $validated['mode'] ?? 'standard',
            'slide_count' => $validated['slide_count'] ?? 10,
            'guide_answers' => $validated['guide_answers'] ?? [],
        ], config('services.dify.key_outline_generator', env('DIFY_APP_KEY_OUTLINE_GENERATOR', '')), $validated['conversation_id'] ?? '');

        Log::info('Slides: generateOutline done', ['source' => $result['source'] ?? 'unknown']);
        return response()->json($result);
    }

    public function refineDeck(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'project_title' => 'required|string',
            'slides' => 'required|array',
            'user_message' => 'required|string',
            'conversation_id' => 'nullable|string',
        ]);

        Log::info('Slides: refineDeck', ['project_title' => $validated['project_title']]);

        $result = $this->callDify([
            'project_title' => $validated['project_title'],
            'slides' => ['data' => $validated['slides']],
            'user_message' => $validated['user_message'],
        ], config('services.dify.key_deck_refiner', env('DIFY_APP_KEY_DECK_REFINER', '')), $validated['conversation_id'] ?? '');

        Log::info('Slides: refineDeck done', ['source' => $result['source'] ?? 'unknown']);
        return response()->json($result);
    }

    public function refineSlide(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'project_title' => 'required|string',
            'slide_title' => 'required|string',
            'slide_content' => 'required|string',
            'user_message' => 'required|string',
            'conversation_id' => 'nullable|string',
        ]);

        Log::info('Slides: refineSlide', ['project_title' => $validated['project_title'], 'slide_title' => $validated['slide_title']]);

        $result = $this->callDify([
            'project_title' => $validated['project_title'],
            'slide_title' => $validated['slide_title'],
            'slide_content' => ['text' => $validated['slide_content']],
            'user_message' => $validated['user_message'],
        ], config('services.dify.key_slide_refiner', env('DIFY_APP_KEY_SLIDE_REFINER', '')), $validated['conversation_id'] ?? '');

        Log::info('Slides: refineSlide done', ['source' => $result['source'] ?? 'unknown']);
        return response()->json($result);
    }

    public function generateGuideQuestions(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'topic' => 'required|string',
            'audience' => 'nullable|string',
            'purpose' => 'nullable|string',
            'conversation_id' => 'nullable|string',
        ]);

        Log::info('Slides: generateGuideQuestions', ['topic' => $validated['topic']]);

        $result = $this->callDify([
            'topic' => $validated['topic'],
            'audience' => $validated['audience'] ?? '',
            'purpose' => $validated['purpose'] ?? '',
        ], config('services.dify.key_guide_questions', env('DIFY_APP_KEY_GUIDE_QUESTIONS', '')), $validated['conversation_id'] ?? '');

        Log::info('Slides: generateGuideQuestions done', ['source' => $result['source'] ?? 'unknown']);
        return response()->json($result);
    }

    public function webResearch(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'topic' => 'required|string',
            'conversation_id' => 'nullable|string',
        ]);

        Log::info('Slides: webResearch', ['topic' => $validated['topic']]);

        $result = $this->callDify([
            'topic' => $validated['topic'],
        ], config('services.dify.key_web_research', env('DIFY_APP_KEY_WEB_RESEARCH', '')), $validated['conversation_id'] ?? '');

        Log::info('Slides: webResearch done', ['source' => $result['source'] ?? 'unknown']);
        return response()->json($result);
    }
}
