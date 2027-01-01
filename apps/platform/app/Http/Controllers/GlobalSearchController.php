<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Search\GlobalSearchRequest;
use App\Models\User;
use App\Search\GlobalSearch;
use App\Services\Authorization\ActiveRole;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;

/** The top bar's global search (S23.24): courses and lessons the person builds. */
final class GlobalSearchController extends Controller
{
    public function __invoke(GlobalSearchRequest $request, #[CurrentUser] User $user, ActiveRole $roles, GlobalSearch $search): JsonResponse
    {
        return response()->json(['data' => $search->find($user, $roles->for($user), $request->term())]);
    }
}
