<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Services\CommandAssistantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CommandController extends Controller
{
    public function __construct(
        private readonly CommandAssistantService $assistant
    ) {}

    public function execute(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'prompt' => ['required', 'string', 'max:500'],
        ]);

        $branch = Branch::first();
        $user = $request->user();

        $result = $this->assistant->handle(
            $validated['prompt'],
            $branch?->id ?? 1,
            $user?->id,
            $user?->name ?? 'Owner'
        );

        return response()->json($result);
    }
}
