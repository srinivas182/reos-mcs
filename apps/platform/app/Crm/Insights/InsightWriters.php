<?php

declare(strict_types=1);

namespace App\Crm\Insights;

use App\Services\Ai\Claude;

/** Claude when "Claude on Amazon Bedrock" has test or live keys; otherwise the simulator. */
final readonly class InsightWriters
{
    public function __construct(private Claude $claude) {}

    public function writer(): InsightWriter
    {
        $claude = $this->claude->client(30);

        return $claude === null ? new SimulatedInsightWriter : new ClaudeInsightWriter($claude['client'], $claude['model']);
    }
}
