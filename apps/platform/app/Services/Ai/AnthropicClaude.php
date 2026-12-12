<?php

declare(strict_types=1);

namespace App\Services\Ai;

use Illuminate\Http\Client\Factory;
use RuntimeException;

/**
 * Claude straight from Anthropic's Messages API (S23.2a, ADR 0116). It turns
 * a Converse-shaped request into a Messages request and the answer back, so
 * the writers don't know which provider served them. Anthropic doesn't train
 * on API data; the key is kept in the credential vault like every other.
 *
 * @phpstan-import-type ConverseRequest from ClaudeClient
 */
final readonly class AnthropicClaude implements ClaudeClient
{
    public const URL = 'https://api.anthropic.com/v1/messages';

    public const VERSION = '2023-06-01';

    private const DEFAULT_MAX_TOKENS = 1024;

    public function __construct(
        private Factory $http,
        private string $apiKey,
        private int $timeout = 15,
    ) {}

    public function provider(): string
    {
        return 'anthropic';
    }

    public function converse(array $request): array
    {
        $response = $this->http
            ->withHeaders(['x-api-key' => $this->apiKey, 'anthropic-version' => self::VERSION])
            ->acceptJson()
            ->asJson()
            ->connectTimeout(5)
            ->timeout($this->timeout)
            ->post(self::URL, self::messagesRequest($request));

        if ($response->failed()) {
            $message = $response->json('error.message');

            throw new RuntimeException('Anthropic answered '.$response->status().(is_string($message) ? ': '.mb_substr($message, 0, 200) : '.'));
        }

        $body = $response->json();

        return self::converseAnswer(is_array($body) ? $body : []);
    }

    /**
     * Converse request → Messages request.
     *
     * @param  array<string, mixed>  $request
     * @return array<string, mixed>
     */
    public static function messagesRequest(array $request): array
    {
        $inference = is_array($request['inferenceConfig'] ?? null) ? $request['inferenceConfig'] : [];
        $body = [
            'model' => is_string($request['modelId'] ?? null) ? $request['modelId'] : '',
            'max_tokens' => is_int($inference['maxTokens'] ?? null) ? $inference['maxTokens'] : self::DEFAULT_MAX_TOKENS,
            'messages' => [],
        ];

        $system = [];
        foreach (is_array($request['system'] ?? null) ? $request['system'] : [] as $block) {
            if (is_array($block) && is_string($block['text'] ?? null)) {
                $system[] = $block['text'];
            }
        }
        if ($system !== []) {
            $body['system'] = implode("\n\n", $system);
        }

        foreach (is_array($request['messages'] ?? null) ? $request['messages'] : [] as $message) {
            if (! is_array($message)) {
                continue;
            }

            $content = [];
            foreach (is_array($message['content'] ?? null) ? $message['content'] : [] as $block) {
                $converted = is_array($block) ? self::block($block) : null;

                if ($converted !== null) {
                    $content[] = $converted;
                }
            }

            $body['messages'][] = ['role' => ($message['role'] ?? null) === 'assistant' ? 'assistant' : 'user', 'content' => $content];
        }

        if (is_numeric($inference['temperature'] ?? null)) {
            $body['temperature'] = (float) $inference['temperature'];
        }
        if (is_numeric($inference['topP'] ?? null)) {
            $body['top_p'] = (float) $inference['topP'];
        }
        if (is_array($inference['stopSequences'] ?? null) && $inference['stopSequences'] !== []) {
            $body['stop_sequences'] = array_values(array_filter($inference['stopSequences'], 'is_string'));
        }

        $tools = is_array($request['toolConfig'] ?? null) ? $request['toolConfig'] : [];
        foreach (is_array($tools['tools'] ?? null) ? $tools['tools'] : [] as $tool) {
            $spec = is_array($tool) && is_array($tool['toolSpec'] ?? null) ? $tool['toolSpec'] : null;

            if ($spec === null || ! is_string($spec['name'] ?? null)) {
                continue;
            }

            $schema = is_array($spec['inputSchema'] ?? null) && is_array($spec['inputSchema']['json'] ?? null) ? $spec['inputSchema']['json'] : ['type' => 'object'];
            $body['tools'][] = array_filter([
                'name' => $spec['name'],
                'description' => is_string($spec['description'] ?? null) ? $spec['description'] : null,
                'input_schema' => $schema,
            ], static fn (mixed $v): bool => $v !== null);
        }

        $choice = is_array($tools['toolChoice'] ?? null) ? $tools['toolChoice'] : null;
        if ($choice !== null && isset($body['tools'])) {
            $named = is_array($choice['tool'] ?? null) && is_string($choice['tool']['name'] ?? null) ? $choice['tool']['name'] : null;
            $body['tool_choice'] = match (true) {
                $named !== null => ['type' => 'tool', 'name' => $named],
                array_key_exists('any', $choice) => ['type' => 'any'],
                default => ['type' => 'auto'],
            };
        }

        return $body;
    }

    /**
     * Messages answer → Converse answer.
     *
     * @param  array<array-key, mixed>  $body
     * @return array<string, mixed>
     */
    public static function converseAnswer(array $body): array
    {
        $content = [];

        foreach (is_array($body['content'] ?? null) ? $body['content'] : [] as $block) {
            if (! is_array($block)) {
                continue;
            }

            if (($block['type'] ?? null) === 'text' && is_string($block['text'] ?? null)) {
                $content[] = ['text' => $block['text']];
            } elseif (($block['type'] ?? null) === 'tool_use' && is_string($block['name'] ?? null)) {
                $content[] = ['toolUse' => [
                    'toolUseId' => is_string($block['id'] ?? null) ? $block['id'] : '',
                    'name' => $block['name'],
                    'input' => is_array($block['input'] ?? null) ? $block['input'] : [],
                ]];
            }
        }

        $usage = is_array($body['usage'] ?? null) ? $body['usage'] : [];
        $in = is_int($usage['input_tokens'] ?? null) ? $usage['input_tokens'] : 0;
        $out = is_int($usage['output_tokens'] ?? null) ? $usage['output_tokens'] : 0;

        return [
            'output' => ['message' => ['role' => 'assistant', 'content' => $content]],
            'stopReason' => is_string($body['stop_reason'] ?? null) ? $body['stop_reason'] : 'end_turn',
            'usage' => ['inputTokens' => $in, 'outputTokens' => $out, 'totalTokens' => $in + $out],
        ];
    }

    /**
     * One Converse content block as a Messages block; null for kinds REOS
     * doesn't send.
     *
     * @param  array<array-key, mixed>  $block
     * @return array<string, mixed>|null
     */
    private static function block(array $block): ?array
    {
        if (is_string($block['text'] ?? null)) {
            return ['type' => 'text', 'text' => $block['text']];
        }

        $document = is_array($block['document'] ?? null) ? $block['document'] : null;
        $bytes = self::bytes($document);
        if ($document !== null && ($document['format'] ?? null) === 'pdf' && $bytes !== null) {
            return ['type' => 'document', 'source' => ['type' => 'base64', 'media_type' => 'application/pdf', 'data' => base64_encode($bytes)]];
        }

        $image = is_array($block['image'] ?? null) ? $block['image'] : null;
        $bytes = self::bytes($image);
        if ($image !== null && $bytes !== null) {
            $format = is_string($image['format'] ?? null) && in_array($image['format'], ['png', 'jpeg', 'gif', 'webp'], true) ? $image['format'] : 'jpeg';

            return ['type' => 'image', 'source' => ['type' => 'base64', 'media_type' => 'image/'.$format, 'data' => base64_encode($bytes)]];
        }

        return null;
    }

    /**
     * The raw bytes of a document or image block's source.
     *
     * @param  array<array-key, mixed>|null  $block
     */
    private static function bytes(?array $block): ?string
    {
        $source = is_array($block['source'] ?? null) ? $block['source'] : [];

        return is_string($source['bytes'] ?? null) ? $source['bytes'] : null;
    }
}
