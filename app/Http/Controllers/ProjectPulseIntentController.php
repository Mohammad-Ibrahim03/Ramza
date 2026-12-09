<?php

namespace App\Http\Controllers;

use App\Services\Ai\GeminiMarketplace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectPulseIntentController extends Controller
{
    public function __invoke(Request $request, GeminiMarketplace $gemini): JsonResponse
    {
        $validated = $request->validate(['question' => ['required', 'string', 'max:180']]);

        return response()->json(['intent' => $gemini->classify(trim($validated['question'])) ?: null],
            headers: ['Cache-Control' => 'private, no-store']);
    }
}
