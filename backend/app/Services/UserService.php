<?php
namespace App\Services;

use App\Models\User;
use Arr;
use Auth;
use Chr15k\MeilisearchAdvancedQuery\Enums\Operator;
use Chr15k\MeilisearchAdvancedQuery\MeilisearchAdvancedQuery;
use Str;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Number;

class UserService {
    public static function meilisearch(array $val) {
        $search = MeilisearchAdvancedQuery::query();
        $me = Auth::user();
        $game = APIService::currentGame();
        // $q->withCount('viewableMods');

        if (isset($val['ids'])) {
            $search->whereIn('id', $val['ids']);
        }

        if (isset($query) && !empty($query)) {
            if (ctype_digit($query) && $query < PHP_INT_MAX) {
                $search->where('id', Operator::EQ, $query);
            }
        }

        if (isset($val['role_ids'])) {
            $roleIds = array_map('intval', array_filter($val['role_ids'], fn($id) => $id != 1));
            if (!empty($roleIds)) {
                $search->whereIn('role_ids', $roleIds);
            }
        }

        if (isset($game) && isset($val['game_role_ids'])) {
            $roleIds = array_map('intval', $val['game_role_ids']);
            if (!empty($roleIds)) {
                $search->whereIn('game_role_ids', $roleIds);
            }
        }

        if (!$me?->hasPermission('moderate-users')) {
            $search->where('purged_user', Operator::EQ, false);
        }

        $query = $val['query'] ?? '';

        $sort = null;
        if (empty($query)) {
            $sort = ['id:asc'];
        }

        $limit = Arr::get($val, 'limit', 20);
        $users = $search->forModel(User::class)
            ->search($query, $sort)
            ->paginate(Number::clamp($limit, 1, 100));
        return $users;
    }

    /**
     * Returns a list of users
     *
     * NOTE: By default when no filters are set (or query is too short),
     * we return the result using the DB instead, this is due to maxTotalHits value of users being low
     * As user search isn't as important as mods.
     *
     * @param array $val
     * @return void
     */
    public static function users(array $val) {
        $query = Arr::get($val, 'query');
        $roleIds = Arr::get($val, 'role_ids');
        $gameRoleIds = Arr::get($val, 'game_role_ids');

        if (mb_strlen($query) > 0 || !empty($roleIds) || !empty($gameRoleIds)) {
            return self::meilisearch($val);
        } else {
            return self::dbFilteredUsers($val);
        }
    }

    public static function dbFilteredUsers(array $val) {
        return User::queryGet($val, fn($q, $val) => self::dbFilters($q, $val));
    }

    public static function dbFilters(Builder $q, array $val) {
        $me = Auth::user();
        $game = APIService::currentGame();

        $q->withCount('viewableMods');

        if (isset($val['id'])) {
            $q->where('id', $val['id']);
        }
        if (isset($query) && !empty($query)) {
            if (ctype_digit($query) && $query < PHP_INT_MAX) {
                $q->where('id', $query);
            }
            if (mb_strlen($query) > 2) {
                $q->orWhere(fn($q) => $q->whereRaw('unique_name % ?', $query)->orWhereRaw("unique_name LIKE '%' || ? || '%'", Str::lower($query)));
                $q->orWhere(fn($q) => $q->whereRaw('name % ?', $query)->orWhereRaw("name ILIKE '%' || ? || '%'", $query));
            }
        }
        if (isset($val['role_ids'])) {
            $roleIds = array_filter($val['role_ids'], fn($id) => $id != 1);
            if (!empty($roleIds)) {
                $q->whereHasIn('roles', fn($q) => $q->whereIn('roles.id', $val['role_ids']));
            }
        }
        if (isset($game) && isset($val['game_role_ids'])) {
            $roleIds = $val['game_role_ids'];
            if (!empty($roleIds)) {
                $q->whereHasIn('gameRoles', fn($q) => $q->whereIn('game_roles.id', $val['game_role_ids']));
            }
        }

        if (!$me?->hasPermission('moderate-users')) {
            $q->where('purged_user', false);
        }

        $q->orderBy('id');
    }
}
