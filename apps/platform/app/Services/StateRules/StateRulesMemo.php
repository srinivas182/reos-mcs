<?php

declare(strict_types=1);

namespace App\Services\StateRules;

use App\Models\StateRule;

/**
 * The state rules already read in this request (S23.1): a broker's brief
 * checks every agent's CE against the same Texas rules, so they're read
 * once, not once per agent. Bound per request (scoped), and cleared
 * whenever a rule is saved or removed (StateRule's model events).
 */
final class StateRulesMemo
{
    /** @var array<string, array<string, StateRule>> */
    private array $inForce = [];

    /**
     * @param  callable(): array<string, StateRule>  $load
     * @return array<string, StateRule>
     */
    public function inForce(string $state, string $day, callable $load): array
    {
        return $this->inForce["{$state}|{$day}"] ??= $load();
    }

    public function forget(): void
    {
        $this->inForce = [];
    }
}
