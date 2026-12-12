<?php

declare(strict_types=1);

namespace App\Services\Ai;

/**
 * One Claude request, whoever serves it (S23.2a, ADR 0116). Requests and
 * answers use the shape of Bedrock's Converse API, which every REOS writer
 * already speaks: `system`, `messages` (text, PDF and image blocks),
 * `toolConfig` with a forced tool and `inferenceConfig`. The answer carries
 * `output.message.content` with `text` and `toolUse` blocks, which
 * {@see Claude::toolInput()} reads.
 *
 * @phpstan-type ConverseRequest array{
 *     modelId: string,
 *     messages: list<array{role: 'assistant'|'user', content: list<array<string, mixed>>}>,
 *     system?: list<array{text: string}>,
 *     inferenceConfig?: array{maxTokens?: int, temperature?: float, topP?: float, stopSequences?: list<string>},
 *     toolConfig?: array{tools: list<array<string, mixed>>, toolChoice?: array{tool: array{name: string}}}
 * }
 */
interface ClaudeClient
{
    /**
     * @param  ConverseRequest  $request
     * @return array<array-key, mixed>
     */
    public function converse(array $request): array;

    /** anthropic or bedrock, for logs and the integrations screen. */
    public function provider(): string;
}
