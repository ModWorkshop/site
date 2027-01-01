<?php

namespace App\Models;

use App\Interfaces\SubscribableInterface;
use App\Services\Utils;
use App\Traits\RelationsListener;
use App\Traits\Reportable;
use App\Traits\Subscribable;
use Arr;
use Auth;
use Carbon\Carbon;
use Database\Factories\ModFactory;
use Eloquent;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Http\Resources\MissingValue;
use Laravel\Scout\Searchable;
use Spatie\QueryBuilder\QueryBuilder;

abstract class Visibility {
    public const public = 'public';
    public const private = 'private';
    public const unlisted = 'unlisted';
}

/**
 * App\Models\Mod
 *
 * @property int $id
 * @property int|null $thumbnail_id
 * @property int|null $category_id
 * @property int|null $game_id
 * @property int $user_id
 * @property string $name
 * @property string $desc
 * @property string $short_desc
 * @property string $changelog
 * @property string $license
 * @property string $instructions
 * @property mixed|null $depends_on
 * @property int $visibility
 * @property string $legacy_banner_url
 * @property string $url
 * @property int $downloads
 * @property int $views
 * @property int $likes
 * @property string $version
 * @property string $donation
 * @property bool $suspended
 * @property bool $comments_disabled
 * @property int $file_status
 * @property float $score
 * @property string|null $bumped_at
 * @property string|null $published_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read Category|null $category
 * @property-read Game|null $game
 * @property-read User|null $user
 * @property-read Collection|Tag[] $tags
 * @property-read int|null $tags_count
 * @method static ModFactory factory(...$parameters)
 * @method static Builder|Mod list()
 * @method static Builder|Mod newModelQuery()
 * @method static Builder|Mod newQuery()
 * @method static Builder|Mod query()
 * @method static Builder|Mod whereAccessIds($value)
 * @method static Builder|Mod whereLegacyBannerUrl($value)
 * @method static Builder|Mod whereBumpDate($value)
 * @method static Builder|Mod whereCategoryId($value)
 * @method static Builder|Mod whereChangelog($value)
 * @method static Builder|Mod whereCommentsDisabled($value)
 * @method static Builder|Mod whereCreatedAt($value)
 * @method static Builder|Mod whereDependsOn($value)
 * @method static Builder|Mod whereDesc($value)
 * @method static Builder|Mod whereDonation($value)
 * @method static Builder|Mod whereDownloads($value)
 * @method static Builder|Mod whereFileStatus($value)
 * @method static Builder|Mod whereGameId($value)
 * @method static Builder|Mod whereId($value)
 * @method static Builder|Mod whereInstructions($value)
 * @method static Builder|Mod whereLicense($value)
 * @method static Builder|Mod whereName($value)
 * @method static Builder|Mod wherePublishDate($value)
 * @method static Builder|Mod whereScore($value)
 * @method static Builder|Mod whereShortDesc($value)
 * @method static Builder|Mod whereUserUid($value)
 * @method static Builder|Mod whereSuspended($value)
 * @method static Builder|Mod whereThumbnailId($value)
 * @method static Builder|Mod whereUpdatedAt($value)
 * @method static Builder|Mod whereUrl($value)
 * @method static Builder|Mod whereVersion($value)
 * @method static Builder|Mod whereViews($value)
 * @method static Builder|Mod whereVisibility($value)
 * @property-read void $breadcrumb
 * @property-read mixed $tag_ids
 * @property-read Collection|Image[] $images
 * @property-read int|null $images_count
 * @property int|null $
 * _id
 * @property string|null $download_type
 * @property-read Collection|File[] $files
 * @property-read int|null $files_count
 * @method static Builder|Mod whereDownloadId($value)
 * @method static Builder|Mod whereDownloadType($value)
 * @property-read Collection|Comment[] $comments
 * @property-read int|null $comment_count
 * @property-read Model|Eloquent $download
 * @method static Builder|Mod whereUserId($value)
 * @property-read Image|null $thumbnail
 * @property int|null $banner_id
 * @property-read Image|null $banner
 * @property-read bool $liked
 * @property-read Collection|Link[] $links
 * @property-read int|null $links_count
 * @property-read Collection|ModMember[] $members
 * @property-read int|null $members_count
 * @method static Builder|Mod whereBannerId($value)
 * @method static Builder|Mod whereLikes($value)
 * @method static Builder|Mod whereBumpedAt($value)
 * @method static Builder|Mod wherePublishedAt($value)
 * @property-read TransferRequest|null $transferRequest
 * @property int|null $last_user_id
 * @property-read User|null $lastUser
 * @method static Builder|Mod whereLastUserId($value)
 * @property string $access_ids
 * @property-read Follows|null $follows
 * @property-read Follows|null $followsUsingCategory
 * @property-read Suspension|null $lastSuspension
 * @property-read FollowedMod|null $followed
 * @property-read Collection|Taggable[] $tagsSpecial
 * @property-read int|null $tags_special_count
 * @property-read Collection|Subscription[] $subscriptions
 * @property-read int|null $subscriptions_count
 * @property-read Collection|FollowedMod[] $followers
 * @property-read int|null $followers_count
 * @property-read Subscription|null $subscribed
 * @property bool $has_download
 * @property bool $approved
 * @method static Builder|Mod whereApproved($value)
 * @method static Builder|Mod whereHasDownload($value)
 * @property int|null $instructs_template_id
 * @property-read Collection|Dependency[] $dependencies
 * @property-read int|null $dependencies_count
 * @property-read InstructsTemplate|null $instructsTemplate
 * @property-read Collection|User[] $membersThatCanEdit
 * @property-read int|null $members_that_can_edit_count
 * @property-read Collection|Report[] $reports
 * @property-read int|null $reports_count
 * @method static Builder|Mod whereInstructsTemplateId($value)
 * @property float $daily_score
 * @property float $weekly_score
 * @property int|null $allowed_storage
 * @method static Builder|Mod whereAllowedStorage($value)
 * @method static Builder|Mod whereDailyScore($value)
 * @method static Builder|Mod whereWeeklyScore($value)
 * @property int|null $download_id
 * @property-read BlockedUser|null $blockedByMe
 * @property-read int|null $comments_count
 * @property bool $disable_mod_managers
 * @property int|null $background_id
 * @property float $background_opacity
 * @property-read \App\Models\Image|null $background
 * @property-read \Illuminate\Database\Eloquent\Model|\Eloquent $downloadRelation
 * @property-read mixed $mod_managers
 * @property-read \App\Models\ModMember|null $selfMember
 * @method static Builder|Mod whereBackgroundId($value)
 * @method static Builder|Mod whereBackgroundOpacity($value)
 * @method static Builder|Mod whereDisableModManagers($value)
 * @property int $parser_version
 * @method static Builder|Mod whereParserVersion($value)
 * @property-read mixed $current_storage
 * @property-read mixed $used_storage
 * @property string|null $repo_url
 * @property-read \App\Models\IgnoredGame|null $gameIgnoredByMe
 * @method static Builder<static>|Mod whereRepoUrl($value)
 * @property-read mixed $background_attribute
 * @property-read mixed $thumbnail_attribute
 * @property-read Collection<int, \App\Models\User> $acceptedMembersForSearch
 * @property-read int|null $accepted_members_for_search_count
 * @property-read mixed $banner_attribute
 * @property-read \App\Models\IgnoredMod|null $ignored
 * @property-read mixed $last_user_attribute
 * @property-read mixed $max_storage
 * @property-read \App\Models\IgnoredCategory|null $categoryIgnoredByMe
 * @method static Builder<static>|Mod isMemberOf(int $userId)
 * @property string|null $mod_type
 * @property-read mixed $download_strictly_file
 * @method static Builder<static>|Mod whereModType($value)
 * @property string $custom_version
 * @property bool $files_are_versions
 * @property-read Collection<int, \App\Models\File> $allFiles
 * @property-read int|null $all_files_count
 * @property-read mixed $page_url
 * @property-read mixed $location
 * @property-read Collection<int, \App\Models\File> $sortedFiles
 * @property-read int|null $sorted_files_count
 * @method static Builder<static>|Mod whereCustomVersion($value)
 * @method static Builder<static>|Mod whereFilesAreVersions($value)
 * @mixin Eloquent
 */
class Mod extends Model implements SubscribableInterface
{
    use HasFactory, RelationsListener, Subscribable, Reportable, Searchable;

    public static $allowedIncludes = [
        'category',
        'thumbnail',
        'background',
        'user',
        'tags',
        'images',
        'files',
        'links',
        'game',
        'download',
        'members',
        'banner',
        'lastUser',
        'liked',
        'transferRequest',
        'subscribed',
        'dependencies',
        'instructsTemplate',
    ];

    public static $allowedFields = [
        'id',
        'category_id',
        'game_id',
        'user_id',
        'name',
        'desc',
        'short_desc',
        'changelog',
        'license',
        'instructions',
        'visibility',
        'legacy_banner_url',
        'downloads',
        'likes',
        'views',
        'donation',
        'suspended',
        'comments_disabled',
        'score',
        'daily_score',
        'weekly_score',
        'bumped_at',
        'published_at',
        'download_id',
        'download_type',
        'last_user_id',
        'has_download',
        'approved',
        'thumbnail_id',
        'background_id',
        'background_opacity',
        'banner_id',
        'allowed_storage',
        'updated_at',
        'created_at',
    ];

    public $commentsOrder = 'DESC';

    /**
     * The attributes that aren't mass assignable.
     * download_type/id are handled by Laravel
     *
     * @var array
     */
    protected $guarded = ['download_type', 'download_id'];
    protected $saveToReport = ['desc', 'version', 'short_desc'];

    public const DEFAULT_MOD_WITH = [
        'user',
        'game'
    ];

    public const LIST_MOD_WITH = [
        'category',
        'thumbnail',
        'tags',
    ];

    public const LIST_MOD_EXTRA_WITH = [
        'category',
        'thumbnail',
        'tags',
        'game'
    ];

    public $fullLoad = false;

    protected $with = self::DEFAULT_MOD_WITH;
    protected $appends = ['page_url'];
    protected $hidden = [];

    protected $casts = [
        'bumped_at' => 'datetime',
        'published_at' => 'datetime',
    ];

    protected function makeAllSearchableUsing(Builder $query): Builder
    {
        return $query->withOnly(['tags', 'acceptedMembersForSearch']);
    }

    public function toSearchableArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'bumped_at' => $this->bumped_at?->timestamp,
            'hot_score' => $this->bumped_at?->timestamp / 3600 + log($this->daily_score + 1, 2)*2.4,
            'game_id' => $this->game_id,
            'category_id' => $this->category_id,
            'tag_ids' => $this->tags->pluck('id'),
            'member_ids' => $this->acceptedMembersForSearch->pluck('id'),
            'score' => $this->score,
            'daily_score' => $this->daily_score,
            'weekly_score' => $this->weekly_score,
            'published_at' => $this->published_at?->timestamp,
            'user_id' => $this->user_id,
            'likes' => $this->likes,
            'downloads' => $this->downloads,
            'views' => $this->views,
            'visibility' => $this->visibility,
            'suspended' => $this->suspended,
            'approved' => $this->approved,
            'has_download' => $this->has_download,
            'highlighted' => $this->highlighted,
            'mod_type' => $this->mod_type,
            'listed' => $this->has_download && $this->approved && !$this->suspended && $this->visibility == Visibility::public && $this->published_at != null
        ];
    }

    public function resolveRouteBinding($value, $field = null)
    {
        $mod = QueryBuilder::for(Mod::without(self::DEFAULT_MOD_WITH))->allowedFields(Mod::$allowedFields)->allowedIncludes(Mod::$allowedIncludes);
        return $mod->findOrFail($value);
    }

    public function getMorphClass(): string {
        return 'mod';
    }

    public function withFetchResourceGame()
    {
        $this->append('breadcrumb');
        $this->fullLoad = true; // Files and links handled in resource
        // Gets loaded on mod page
        $this->Load(['game' => fn($q) => $q->withUserPerfs()]);
        $this->loadMissing([
            'user',
            'tags',
            'images',
            // 'lastUser',
            'liked',
            'transferRequest',
            'subscribed',
            'instructsTemplate',
            'members',
            'category',
            'background',
            'customDependencies'
        ]);
        $this->loadCount(['links', 'files']);
        $this->loadSum('files', 'size');
        $this->append(['download', 'last_user_attribute', 'version', 'mod_type', 'dependencies']);
        if (Auth::hasUser()) {
            $this->loadMissing('followed');
            $this->loadMissing('ignored');
        }
        if ($this->suspended) {
            $this->loadMissing('lastSuspension');
        }
    }

    protected static function booted() {
        static::retrieved(function(Mod $mod) {
            app('siteState')->addMod($mod);
        });

        static::deleting(function(Mod $mod) {
            $mod->load('user');
            Webhook::sendModEvent($mod, 'mod_deleted');

            foreach ($mod->comments as $comment) {
                $comment->delete();
            }
            //While there's onDelete cascade, this unfortunately doesn't work with event hooking.
            //Basically we must do this or images won't be deleted!
            foreach ($mod->images as $image) {
                $image->delete();
            }
            foreach ($mod->files as $file) {
                $file->delete();
            }
            $mod->subscriptions()->delete();

            Notification::deleteRelated($mod);
        });
        static::creating(function(Mod $mod) {
            $mod->bumped_at ??= $mod->freshTimestampString();
        });

        static::created(function(Mod $mod) {
            //Auto-sub ourselves
            if ($mod->user->extra->auto_subscribe_to_mod) {
                $mod->subscriptions()->create([
                    'user_id' => $mod->user_id
                ]);
            }
        });

        static::saving(function(Mod $mod) {
            if ($mod->isDirty('custom_mod_type')) {
                $mod->computedModType(false); // Save happens after this event
            }
        });
    }

    public function scopeList(Builder $query)
    {
        return $query->without(['tags']);
    }

    public function followers()
    {
        return $this->hasMany(FollowedMod::class)->with('user');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function lastUser()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function game()
    {
        return $this->belongsTo(Game::class);
    }

    public function thumbnail()
    {
        return $this->belongsTo(Image::class);
    }

    public function background()
    {
        return $this->belongsTo(Image::class);
    }

    public function banner()
    {
        return $this->belongsTo(Image::class);
    }

    public function tagsSpecial(): HasMany
    {
        return $this->hasMany(Taggable::class, 'taggable_id')
            ->where('taggable_type', 'mod');
    }

    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable')
            ->orderByRaw('tags.display_order DESC, taggables.id ASC')
            ->withPivot('applied_by_mod');
    }

    public function images()
    {
        return $this->hasMany(Image::class)->orderByRaw('display_order ASC, created_at ASC');
    }

    public function allFiles() : HasMany
    {
        return $this->hasMany(File::class);
    }

    public function files() : HasMany
    {
        return $this->hasMany(File::class)->where('completed', true);
    }

    public function sortedFiles() : HasMany {
        return $this->hasMany(File::class)
            ->where('completed', true)
            ->orderByRaw("semver_version IS NOT NULL DESC, (get_semver_prerelease (semver_version) = '') IS FALSE, semver_version DESC, display_order DESC, created_at DESC");
    }

    public function links()
    {
        return $this->hasMany(Link::class)->orderByRaw("display_order DESC, created_at DESC");
    }

    public function selfMember()
    {
        $user = Auth::user();
        return $this->hasOne(ModMember::class)
            ->when(isset($user), fn($q) => $q->where('user_id', $user->id))
            ->where('accepted', true);
    }

    public function members()
    {
        return $this->belongsToMany(User::class, 'mod_members')->withPivot(['level', 'accepted', 'created_at']);
    }

    public function acceptedMembersForSearch()
    {
        return $this->belongsToMany(User::class, 'mod_members')->where('accepted', true)->whereNot('level', 'viewer');
    }

    /**
     * Depenencies of the mod for the instructions
     */
    public function customDependencies() : MorphMany
    {
        return $this->morphMany(Dependency::class, 'dependable');
    }

    /**
     * Instructions template in the mod
     */
    public function instructsTemplate() : BelongsTo
    {
        return $this->belongsTo(InstructsTemplate::class);
    }

    public function membersThatCanEdit()
    {
        return $this->belongsToMany(User::class, 'mod_members')
            ->withPivot(['level', 'accepted', 'created_at'])
            ->wherePivot('level', '<=', 1)
            ->wherePivot('accepted', true);
    }

    public function getMemberLevel(int $userId, $acceptedOnly=true)
    {
        if ($userId === $this->user_id) {
            return 'owner';
        }

        $members = $this->members;

        foreach ($members as $member) {
            if ((!$acceptedOnly || $member->pivot->accepted) && $member->id === $userId) {
                return $member->pivot->level;
            }
        }

        return null;
    }

    public function comments() : MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable')->whereNull('reply_to');
    }

    public function transferRequest()
    {
        return $this->hasOne(TransferRequest::class);
    }

    /**
     * Returns the primary download same as the attribute,
     *
     * @return MorphTo
     */
    public function downloadRelation() : MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'download_type', 'download_id');
    }

    /**
     * Returns an array with breadcrumbs
     *
     * @return array
     */
    public function getBreadcrumbAttribute()
    {
        if (!$this->relationLoaded('game') || !$this->relationLoaded('category')) {
            return [];
        }

        return [
            [
                'name' => $this->game->name,
                'id' => $this->game->short_name ?? $this->game->id,
                'type' => 'game'
            ],
            ...$this->category?->computed_breadcrumb ?? [],
            [
                'name' => $this->name,
                'id' => $this->id,
                'type' => 'mod'
            ]
        ];
    }

    // Returns some banner loaded either from "banner" or through loaded images if exists
    public function bannerAttribute(): Attribute {
        return Attribute::make(function() {
            if ($this->relationLoaded('banner')) {
                return $this->banner;
            }
            if ($this->relationLoaded('images')) {
                return $this->images->find($this->banner_id);
            }
            return new MissingValue;
        });
    }

    public function lastUserAttribute(): Attribute {
        return Attribute::make(function() {
            if ($this->relationLoaded('last_user')) {
                return $this->last_user;
            }
            if ($this->user_id === $this->last_user_id) {
                return $this->user;
            }
            return $this->last_user; // Eager load it anyway
        });
    }

    public function ThumbnailAttribute(): Attribute {
        return Attribute::make(function() {
            if ($this->relationLoaded('thumbnail')) {
                return $this->thumbnail;
            }
            if ($this->relationLoaded('images')) {
                return $this->images->find($this->thumbnail_id);
            }
            return new MissingValue;
        });
    }

    public function BackgroundAttribute(): Attribute {
        return Attribute::make(function() {
            if ($this->relationLoaded('background_id')) {
                return $this->background;
            }
            if ($this->relationLoaded('images')) {
                return $this->images->find($this->background_id);
            }
            return new MissingValue;
        });
    }

    public function maxStorage(): Attribute {
        return Attribute::make(function() {
            $size = $this->allowed_storage ?? Setting::getValue('mod_storage_size');

            if (isset($this->user->hasSupporterPerks)) {
                $size = max($size, Setting::getValue('supporter_mod_storage_size'));
            }

            return $size;
        });
    }

    public function currentStorage(): Attribute {
        return Attribute::make(function() {
            if (!isset($this->files_sum_size)) {
                $this->loadSum('files', 'size');
            }
            return $this->maxStorage - $this->files_sum_size;
        });
    }

    public function modManagers(): Attribute {
        return Attribute::make(function() {
            $gameId = $this->game_id;
            return ModManager::where(function($q) {
                    $user = Auth::user();
                    if (!$user?->extra->developer_mode) {
                        $q->where('hidden', false);
                    }
                })->where(fn($q) => $q->where('game_id', $gameId)->orWhereHasIn('games', fn($q) => $q->where('game_id', $gameId)))
            ->get();
        });
    }

    public function getPageUrlAttribute() {
        $siteUrl = env('FRONTEND_URL');

        return "{$siteUrl}/mod/{$this->id}";
    }

    /**
     * Returns a combination of the instructions template instructions and set custom instructions by user
     *
     * @return string
     */
    public function getInstructionsAttribute() {
        $templateInst = $this->instructsTemplate?->instructions ?? '';
        $inst = $this->custom_instructions ?? '';

        $res = $templateInst;
        if (!empty($res)) {
            $res .= "\n\n";
        }

        return $res.$inst;
    }

    function getDependenciesAttribute() {
        $depsDirty = [
            ...$this->instructsTemplate?->dependencies ?? [],
            ...$this->customDependencies
        ];

        $retDeps = [];

        foreach ($depsDirty as $dep) {
            if (!array_any($retDeps, fn($d) => $d->mod->id === $dep->mod->id)) {
                $retDeps[] = $dep;
            }
        }

        return $retDeps;
    }

    public function getDownload(bool $onlyFiles = false) {
        $linksLoaded = $this->relationLoaded('links');
        $filesLoaded = $this->relationLoaded('files');

        // If download exists, just return it
        if ($this->relationLoaded('downloadRelation') || !($linksLoaded && $filesLoaded)) {
            if (isset($this->downloadRelation)) {
                return $this->downloadRelation;
            }
        }

        $id = $this->download_id;
        $type = $this->download_type;
        $filesCount = $this->files_count;
        $linksCount = $this->links_count;
        $hasPrimary = isset($id) && isset($type);

        // Has no files or links
        if ($linksLoaded && $filesLoaded && $filesCount == 0 && $linksCount == 0) {
            return null;
        }

        // Has primary download and both links and files relations are loaded
        if ($hasPrimary && (!$onlyFiles || $type !== 'link')) {
            if ($type === 'link') {
                if ($linksLoaded && ($link = $this->links->find($id))) {
                    return $link;
                } else {
                    return $this->withSecureConstraints(fn() => $this->links()->find($id));
                }
            } else {
                if ($filesLoaded && ($link = $this->files->find($id))) {
                    return $link;
                } else {
                    return $this->withSecureConstraints(fn() => $this->sortedFiles()->find($id));
                }
            }
        }

        // Has only a single file/link so just return it
        // Or mod uses files as versions
        if ($this->files_are_versions || $filesCount === 1 || ($filesCount === 0 && $linksCount === 1)) {
            if ($filesLoaded && $file = $this->files[0] ?? null) {
                return $file;
            } else if ($linksLoaded) {
                if (!$onlyFiles) {
                    return $this->links[0];
                }
            } else if (!$onlyFiles) {
                return $this->withSecureConstraints(fn() => $this->sortedFiles()->first() ?? $this->links()->first());
            } else {
                return $this->withSecureConstraints(fn() => $this->sortedFiles()->first());
            }
        }
    }

    /**
     * Smartly returns current download ($this->download)
     * In case it's not loaded, tries to calculate it using download_id and download_type
     */
    public function download(): Attribute {
        return Attribute::make(fn() => $this->getDownload());
    }

    /**
     * Similar to download but returns only files. Meant to be used for API use where downloading links aren't supported.
     *
     * Generally the result should almost always be the same, possible difference is if a mod has purposely set primary download as link
     * The API then will try to get the first file it sees (as long as the mod uses files are versions)
     */
    public function downloadStrictlyFile(): Attribute {
        return Attribute::make(fn() => $this->getDownload(true));
    }

    public function modType(): Attribute {
        return Attribute::make(function() {
            $primary = $this->downloadStrictlyFile;
            if (isset($primary)) {
                return $primary->mod_type;
            }

            return 'unknown_no_file';
        });
    }

    public function version(): Attribute {
        return Attribute::make(function() {
            if ($this->files_are_versions) {
                $primary = $this->download;
                if (isset($primary)) {
                    if ($primary->version === '') {
                        return $this->custom_version;
                    } else {
                        return $primary->version;
                    }
                }
            }

            return $this->custom_version;
        });
    }

    public function getlocationAttribute() {
        $game = $this->game;
        $category = $this->category;

        return ($game ? $game->name : 'NA').($category ? '/'.$category->name : '');
    }

    public function liked()
    {
        return $this->hasOne(ModLike::class)->where('user_id', Auth::id());
    }

    public function blockedByMe()
    {
        return $this->hasOne(BlockedUser::class, 'block_user_id', 'user_id')->where('user_id', Auth::id());
    }

    public function gameIgnoredByMe()
    {
        return $this->hasOne(IgnoredGame::class, 'game_id', 'game_id')->where('user_id', Auth::id());
    }

    public function categoryIgnoredByMe()
    {
        return $this->hasOne(IgnoredCategory::class, 'category_id', 'category_id')->where('user_id', Auth::id());
    }

    /**
     * Returns whether the mod is ignored by the authenticated user
     */
    public function ignored() : HasOne
    {
        return $this->hasOne(IgnoredMod::class)->where('user_id', Auth::user()?->id)->without('mod');
    }

    /**
     * Returns the follow model (if exists) of the mod for the authenticated user
     */
    public function followed() : HasOne
    {
        return $this->hasOne(FollowedMod::class)->where('user_id', Auth::user()?->id);
    }

    public function lastSuspension() : HasOne
    {
        return $this->hasOne(Suspension::class)->where('status', true);
    }

    public function lastHighlight() : HasOne {
        return $this->hasOne(HighlightedMod::class)
            ->where('status', true)
            ->where('expires_at', ">", now());
    }

    public function computedModType(bool $save=true) {
        if ($this->mod_type_set_by_mod) {
            return;
        }

        $modType = $this->custom_mod_type;
        if (empty($modType)) {
            $modType = $this->getDownload(true)?->mod_type ?? 'unknown';
        }

        $this->mod_type = $modType;

        if ($save) {
            $this->save();
        }
    }

    /**
     * Checks the files/links of the mod and sets the file status accordingly
     *
     * @param boolean $save
     * @return void
     */
    public function calculateFileStatus(bool $save=true)
    {
        $this->has_download = $this->withSecureConstraints(fn() => $this->files()->count()) > 0 || $this->withSecureConstraints(fn() => $this->links()->count()) > 0;

        if ($save) {
            $this->save();
        }
    }

    public function publish(bool $save=true)
    {
        if (isset($this->published_at) || !$this->approved || !$this->has_download || $this->visibility != Visibility::public) {
            return;
        }

        $this->published_at = Carbon::now();
        $this->bumped_at = $this->freshTimestampString();

        if ($save) {
            $this->save();
        }

        $this->append('location');
        Webhook::sendModEvent($this, 'mod_published');

        // Update the game's last date since the mod was published
        $this->game->update([
            'last_date' => Carbon::now()
        ]);
    }

    public function bump($save=true)
    {
        $this->bumped_at = Carbon::now();

        Webhook::sendModEvent($this, 'mod_bumped');

        $userId = Auth::user()->id;

        //If we are the owner or one of the members, show ourselves as the last updater. Otherwise, show no one.
        if ($this->user->id === $userId || $this->getMemberLevel($userId) !== null) {
            $this->last_user_id = $userId;
        } else {
            $this->last_user_id = null;
        }

        if ($save) {
            $this->save();
        }
    }

    #[Scope]
    protected function isMemberOf(Builder $query, int $userId): void
    {
        $query->whereHasIn('members', function($q) use ($userId) {
            $q->where('user_id', $userId)->where('accepted', true)->whereNot('level', 'viewer');
        });
    }
}
