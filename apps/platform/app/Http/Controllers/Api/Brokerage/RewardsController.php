<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Brokerage;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rewards\CampaignRequest;
use App\Models\User;
use App\Rewards\BonusCampaigns;
use App\Rewards\PointsStatements;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;

/**
 * Bonus campaigns and the points statement (A13.3a, B21.5): brokers run
 * campaigns for everyone or one team, team leaders for their own team, and
 * brokers see what the brokerage owes for points each month.
 */
final class RewardsController extends Controller
{
    /**
     * Campaigns and the points statement.
     *
     * A team leader gets their team's campaigns and no statement.
     *
     * @response array{data: array{brokerage: string, team: string|null, can_run: bool, teams: list<array{id: int, name: string}>, campaigns: list<array{id: string, title: string, goal: string, multiplier: int, starts_on: string, ends_on: string, budget: int, spent: int, active: bool, closed: bool, team: string|null}>, statements: array{owed: int, current: array{month: string, campaign_points: int, session_points: int, total_points: int, lines: list<array{kind: string, label: string, team: string|null, count: int, points: int}>}, statements: list<array{id: string, month: string, campaign_points: int, session_points: int, total_points: int, lines: list<array{kind: string, label: string, team: string|null, count: int, points: int}>, status: string, closed_at: string, paid_at: string|null, payment_note: string|null}>}|null}}
     */
    public function index(#[CurrentUser] User $user, BonusCampaigns $campaigns, PointsStatements $statements): JsonResponse
    {
        [$brokerage, $team] = $campaigns->place($user);

        return response()->json(['data' => [
            'brokerage' => $brokerage->name, 'team' => $team?->name, 'can_run' => $campaigns->canRun($user), 'teams' => $campaigns->teams($user),
            'campaigns' => $campaigns->list($brokerage, $team),
            'statements' => $team === null ? $statements->forBrokerage($brokerage) : null,
        ]]);
    }

    /**
     * Start a campaign.
     *
     * Extra points on a goal (or all goals) between two dates, up to a budget the brokerage funds. `team` aims it at one team; a team leader's is always for their team (403 without **Run bonus campaigns**).
     *
     * @status 201
     *
     * @response array{data: array{id: string}}
     */
    public function store(CampaignRequest $request, #[CurrentUser] User $user, BonusCampaigns $campaigns): JsonResponse
    {
        $campaign = $campaigns->create($user, $request->string('title')->toString(), $request->string('goal')->toString(), $request->integer('multiplier'), $request->string('starts_on')->toString(), $request->string('ends_on')->toString(), $request->integer('budget'), $request->team());

        return response()->json(['data' => ['id' => $campaign->uuid]], 201);
    }

    /**
     * End a campaign now.
     *
     * @response array{ended: bool}
     */
    public function end(string $campaign, #[CurrentUser] User $user, BonusCampaigns $campaigns): JsonResponse
    {
        $campaigns->end($user, $campaign);

        return response()->json(['ended' => true]);
    }
}
