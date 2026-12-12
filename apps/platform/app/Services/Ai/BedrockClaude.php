<?php

declare(strict_types=1);

namespace App\Services\Ai;

use Aws\BedrockRuntime\BedrockRuntimeClient;

/**
 * Claude on Amazon Bedrock: the request goes to the Converse API as it is.
 *
 * @phpstan-import-type ConverseRequest from ClaudeClient
 */
final readonly class BedrockClaude implements ClaudeClient
{
    public function __construct(private BedrockRuntimeClient $client) {}

    public function converse(array $request): array
    {
        return $this->client->converse($request)->toArray();
    }

    public function provider(): string
    {
        return 'bedrock';
    }
}
