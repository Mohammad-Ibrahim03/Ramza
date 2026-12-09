<?php

namespace App\Http\Controllers;

use App\Services\Ai\GeminiMarketplace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BriefReviewController extends Controller
{
    public function __invoke(Request $request, GeminiMarketplace $gemini): JsonResponse
    {
        $data = $request->validate([
            'description' => 'required|string|max:1800',
            'clarifications' => 'sometimes|array|max:3',
            'clarifications.*.question' => 'required|string|max:240',
            'clarifications.*.answer' => 'nullable|string|max:350',
        ]);

        return response()->json(
            $gemini->reviewSearchBrief($data['description'], $data['clarifications'] ?? null),
            headers: ['Cache-Control' => 'private, no-store'],
        );
    }
}
