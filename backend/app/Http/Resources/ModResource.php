<?php

namespace App\Http\Resources;

use App\Models\File;
use App\Models\Link;
use Arr;
use Illuminate\Http\Request;
use App\Http\Resources\BaseResource;
use Illuminate\Http\Resources\MissingValue;

class ModResource extends BaseResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array
     */
    public function toArray($request)
    {
        //Basically nothing, no "key": null just nothing!
        $missingValue = new MissingValue;

        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'game_id' => $this->game_id,
            'user_id' => $this->user_id,
            'name' => $this->name,
            'desc' => $this->desc,
            'short_desc' => $this->short_desc,
            'changelog' => $this->changelog,
            'license' => $this->license,
            'instructions' => $this->instructions,
            'visibility' => $this->visibility,
            'legacy_banner_url' => $this->legacy_banner_url,
            'repo_url' => $this->repo_url,
            'downloads' => $this->downloads,
            'likes' => $this->likes,
            'views' => $this->views,
            'custom_version' => $this->custom_version,
            'donation' => $this->donation,
            'suspended' => $this->suspended,
            'comments_disabled' => $this->comments_disabled,
            'score' => $this->score,
            'daily_score' => $this->daily_score,
            'weekly_score' => $this->weekly_score,
            'bumped_at' => $this->bumped_at,
            'published_at' => $this->published_at,
            'download_id' => $this->download_id,
            'download_type' => $this->download_type,
            'last_user_id' => $this->last_user_id,
            'has_download' => $this->has_download,
            'approved' => $this->approved,
            'allowed_storage' => $this->allowed_storage,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'thumbnail_id' => $this->thumbnail_id,
            'background_id' => $this->background_id,
            'banner_id' => $this->banner_id,
            'files_are_versions' => $this->files_are_versions,
            'background_opacity' => $this->background_opacity,
            'instructs_template_id' => $this->instructs_template_id,
            'disable_mod_managers' => $this->disable_mod_managers,
            'parser_version' => $this->parser_version,
            'mod_type' => $this->mod_type,
            'custom_mod_type' => $this->custom_mod_type,
            'highlighted' => $this->highlighted,
            'hide_from_game_sdk' => $this->hide_from_game_sdk,
            'breadcrumb' => $this->whenAppended('breadcrumb'),
            'download' => $this->whenAppended('download'),
            'version' => $this->whenAppended('version'),
            'mod_managers' => $this->whenAppended('mod_managers'),
            'banner' => $this->bannerAttribute,
            'thumbnail' => $this->thumbnailAttribute,
            'background' => $this->whenLoaded('background'),
            'dependencies' => $this->whenLoaded('dependencies'),
            'instructs_template' => $this->whenLoaded('instructsTemplate'),
            'user' => $this->whenLoaded('user', fn() => new UserResource($this->user)),
            'files' => $this->whenLoaded('files', fn() => new LightCollection($this->withSecureConstraints(fn() => $this->files()->paginate(5)))),
            'links' => $this->whenLoaded('links', fn() => new LightCollection($this->withSecureConstraints(fn() => $this->links()->paginate(5)))),
            'files_count' => $this->when($this->fullLoad, fn() => $this->files_count),
            'links_count' => $this->when($this->fullLoad, fn() => $this->links_count),
            'images' => $this->whenLoaded('images'),
            'followed' => $this->whenLoaded('followed'),
            'last_suspension' => $this->whenLoaded('lastSuspension'),
            'members' => $this->whenLoaded('members', function() use ($missingValue, $request) {
                $members = [];
                foreach ($this->members as $member) {
                    $memberCopy = (new UserResource($member))->toArray($request);
                    $memberCopy['accepted'] = $member->pivot->accepted;
                    $memberCopy['level'] = $member->pivot->level;
                    $memberCopy['pivot'] = $missingValue;

                    $members[] = $memberCopy;
                }

                return $members;
            }),
            'game' => $this->whenLoaded('game', fn() => $this->fullLoad ? new GameResource($this->game) : new SmallGameResource($this->game)),
            'category' => $this->whenLoaded('category', fn() => $this->fullLoad ? new CategoryResource($this->category) : new SmallCategoryResource($this->category)),
            'transfer_request' => $this->whenLoaded('transferRequest'),
            'last_user' => $this->whenAppended('last_user_attribute', fn() => new UserResource($this->last_user_attribute)),
            'tags' => $this->whenLoaded('tags', fn() => TagResource::collection($this->tags)),
            'tag_ids' => $this->whenLoaded('tags', fn () => Arr::pluck($this->tags, 'id')),
            'liked' => $this->whenLoaded('liked'),
            'subscribed' => $this->whenLoaded('subscribed', fn() => isset($this->subscribed)),
            'used_storage' => $this->whenAggregated('files', 'size', 'sum', fn($val) => intval($val)),
            'ignored' => $this->whenLoaded('ignored'),
        ];
    }
}
