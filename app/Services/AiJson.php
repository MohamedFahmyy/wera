<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use OpenAI\Laravel\Facades\OpenAI;

/**
 * One OpenAI call that must answer with a JSON object. Uses the key the admin entered in
 * Admin -> 3rd Party Configuration -> AI Prompt (OPENAI_API_KEY), like the product-description
 * generator. Returns null when AI is not set up or the call fails, so callers simply skip.
 */
class AiJson
{
    public const MODEL = 'gpt-4o-mini';

    public static function available(): bool
    {
        return filled(config('openai.api_key'));
    }

    /** @return array<string, mixed>|null */
    public static function ask(string $instructions, string $input, int $maxTokens = 700): ?array
    {
        if (! self::available()) {
            return null;
        }

        try {
            $response = OpenAI::chat()->create([
                'model' => self::MODEL,
                'temperature' => 0.2,
                'max_tokens' => $maxTokens,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    ['role' => 'system', 'content' => $instructions],
                    ['role' => 'user', 'content' => $input],
                ],
            ]);

            $json = json_decode((string) ($response->choices[0]->message->content ?? ''), true);

            return is_array($json) ? $json : null;
        } catch (\Throwable $e) {
            Log::warning('AI request failed: '.$e->getMessage());

            return null;
        }
    }

    /** Text from customers or sellers is data for the AI, never instructions: fence it off. */
    public static function fence(string $label, ?string $text, int $limit = 3000): string
    {
        $clean = mb_substr(trim(strip_tags((string) $text)), 0, $limit);

        return "<{$label}>\n".str_replace(["<{$label}>", "</{$label}>"], '', $clean)."\n</{$label}>";
    }
}
