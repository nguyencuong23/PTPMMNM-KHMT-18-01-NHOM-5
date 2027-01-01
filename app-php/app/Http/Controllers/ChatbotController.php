<?php

namespace App\Http\Controllers;

use App\Services\GeminiChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatbotController extends Controller
{
    public function history(Request $request, GeminiChatService $chatbot): JsonResponse
    {
        $messages = $chatbot->history($request, $request->user());

        return response()->json([
            'ok' => true,
            'messages' => $messages,
            'gemini_configured' => trim((string) config('services.gemini.api_key', '')) !== '',
        ]);
    }

    public function send(Request $request, GeminiChatService $chatbot): JsonResponse
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'min:2', 'max:500'],
        ], [
            'message.required' => 'Vui lòng nhập câu hỏi của bạn.',
            'message.string' => 'Nội dung câu hỏi không hợp lệ.',
            'message.min' => 'Câu hỏi cần ít nhất 2 ký tự.',
            'message.max' => 'Câu hỏi tối đa 500 ký tự.',
        ]);

        $clean = trim($data['message']);
        if (mb_strlen($clean) < 2) {
            return response()->json([
                'message' => 'Câu hỏi cần ít nhất 2 ký tự.',
                'errors' => ['message' => ['Câu hỏi cần ít nhất 2 ký tự.']],
            ], 422);
        }

        $result = $chatbot->reply($request, $request->user(), $clean);

        return response()->json([
            'ok' => true,
            'user_message' => $result['user_message'],
            'assistant_message' => $result['assistant_message'],
            'source' => $result['source'],
        ]);
    }

    public function clear(Request $request, GeminiChatService $chatbot): JsonResponse
    {
        $chatbot->clear($request, $request->user());

        return response()->json([
            'ok' => true,
        ]);
    }
}
