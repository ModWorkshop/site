<?php

namespace App\Http\Controllers;

use App\Models\Dependency;
use App\Models\Mod;
use App\Services\DependencyService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * @group Dependencies
 */
class ModDependencyController extends Controller
{
    public function __construct() {
        $this->authorizeWithParentResource(Dependency::class, Mod::class);
    }

    /**
     * Returns mod dependencies
     *
     * @authenticated
     */
    public function index(Request $request, Mod $mod)
    {
        $val = $request->validate([
            'custom_only' => 'boolean', // Only depdendencies that are defined in the mod, not including the ones in chosen template
        ]);

        if ($val['custom_only']) {
            return $mod->customDependencies;
        } else {
            return $mod->dependencies;
        }
    }

    /**
     * Create a mod dependency
     *
     * @authenticated
     */
    public function store(Request $request, Mod $mod)
    {
        return DependencyService::store($request, $mod, $mod->customDependencies());
    }

    /**
     * Update a mod dependency
     *
     * @authenticated
     */
    public function update(Request $request, Mod $mod, Dependency $dependency)
    {
        return DependencyService::update($request, $mod, $mod->customDependencies(), $dependency);
    }

    /**
     * Delete a mod dependency
     *
     * @authenticated
     */
    public function destroy(Request $request, Mod $mod, Dependency $dependency)
    {
        return DependencyService::destroy($request, $mod, $mod->customDependencies(), $dependency);
    }
}
