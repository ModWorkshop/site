<?php

namespace App\Models;

use App\Notifications\PendingEmailVerificationNotification;
use App\Services\APIService;
use App\Services\ModService;
use App\Services\Utils;
use App\Traits\Reportable;
use Auth;
use Carbon\Carbon;
use Database\Factories\UserFactory;
use Eloquent;
use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Contracts\Auth\MustVerifyEmail as MustVerifyEmailContract;
use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Contracts\Auth\CanResetPassword as CanResetPasswordContract;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\Access\Authorizable;
use Illuminate\Auth\Authenticatable;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Http\Resources\MissingValue;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\DatabaseNotificationCollection;
use Illuminate\Notifications\Notifiable;
use Illuminate\Notifications\Notification as NotificationsNotification;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Scout\Searchable;
use Storage;
use Str;

/**
 * App\Models\User
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property \Illuminate\Support\Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $remember_token
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property string $avatar
 * @property-read mixed $permissions
 * @property-read mixed $role_names
 * @property-read DatabaseNotificationCollection|DatabaseNotification[] $notifications
 * @property-read int|null $notifications_count
 * @property-read Collection|Role[] $roles
 * @property-read int|null $roles_count
 * @method static UserFactory factory(...$parameters)
 * @method static Builder|User newModelQuery()
 * @method static Builder|User newQuery()
 * @method static Builder|User query()
 * @method static Builder|User whereAvatar($value)
 * @method static Builder|User whereCreatedAt($value)
 * @method static Builder|User whereEmail($value)
 * @method static Builder|User whereEmailVerifiedAt($value)
 * @method static Builder|User whereId($value)
 * @method static Builder|User whereName($value)
 * @method static Builder|User wherePassword($value)
 * @method static Builder|User whereRememberToken($value)
 * @method static Builder|User whereUpdatedAt($value)
 * @method static Builder|User withPermissions()
 * @property-read UserExtra|null $extra
 * @property string $custom_color
 * @method static Builder|User whereCustomColor($value)
 * @property string|null $unique_name
 * @method static Builder|User whereUniqueName($value)
 * @property-read Ban|null $lastBan
 * @property-read Collection|BlockedTag[] $blockedTags
 * @property-read int|null $blocked_tags_count
 * @property-read Collection|User[] $blockedUsers
 * @property-read int|null $blocked_users_count
 * @property-read Collection|User[] $fullyBlockedUsers
 * @property-read int|null $fully_blocked_users_count
 * @property-read Collection|Mod[] $mods
 * @property-read int|null $mod_count
 * @property-read Collection|Game[] $followedGames
 * @property-read int|null $followed_games_count
 * @property-read Collection|Mod[] $followedMods
 * @property-read int|null $followed_mod_count
 * @property-read Collection|User[] $followedUsers
 * @property-read int|null $followed_users_count
 * @property \Illuminate\Support\Carbon|null $last_online
 * @property-read Collection|GameRole[] $allGameRoles
 * @property-read int|null $all_game_roles_count
 * @property-read Ban|null $ban
 * @property-read mixed $last_ban
 * @property-read Collection|Report[] $reports
 * @property-read int|null $reports_count
 * @method static Builder|User whereLastOnline($value)
 * @property string $banner
 * @property string $bio
 * @property bool $private_profile
 * @property string $custom_title
 * @property bool $invisible
 * @property string|null $donation_url
 * @property string $show_tag
 * @property-read Ban|null $gameBan
 * @property-read Collection|Ban[] $gameBans
 * @property-read int|null $game_bans_count
 * @property-read Collection|GameRole[] $gameRoles
 * @property-read int|null $game_roles_count
 * @property-read mixed $last_game_ban
 * @property-read Collection|SocialLogin[] $socialLogins
 * @property-read int|null $social_logins_count
 * @property-read Supporter|null $supporter
 * @method static Builder|User whereBanner($value)
 * @method static Builder|User whereBio($value)
 * @method static Builder|User whereCustomTitle($value)
 * @method static Builder|User whereDonationUrl($value)
 * @method static Builder|User whereInvisible($value)
 * @method static Builder|User wherePrivateProfile($value)
 * @method static Builder|User whereShowTag($value)
 * @property-read Collection|BlockedTag[] $allBlockedTags
 * @property-read int|null $all_blocked_tags_count
 * @property-read Collection|BlockedUser[] $allBlockedUsers
 * @property-read int|null $all_blocked_users_count
 * @property-read Collection|FollowedGame[] $allFollowedGames
 * @property-read int|null $all_followed_games_count
 * @property-read Collection|FollowedMod[] $allFollowedMods
 * @property-read int|null $all_followed_mod_count
 * @property-read Collection|FollowedUser[] $allFollowedUsers
 * @property-read int|null $all_followed_users_count
 * @property-read Collection|Comment[] $comments
 * @property-read int|null $comment_count
 * @property-read Collection|Thread[] $threads
 * @property-read int|null $threads_count
 * @property-read Collection|PersonalAccessToken[] $tokens
 * @property-read int|null $tokens_count
 * @property string|null $last_ip_address
 * @property bool $activated
 * @property string|null $waiting_email
 * @property string|null $pending_email
 * @property string|null $pending_email_set_at
 * @property-read int|null $all_followed_mods_count
 * @property-read int|null $followed_mods_count
 * @property-read int|null $mods_count
 * @method static Builder|User whereActivated($value)
 * @method static Builder|User whereLastIpAddress($value)
 * @method static Builder|User whereModCount($value)
 * @method static Builder|User wherePendingEmail($value)
 * @method static Builder|User wherePendingEmailSetAt($value)
 * @method static Builder|User whereWaitingEmail($value)
 * @property-read int|null $comments_count
 * @property-read TrackSession|null $trackSession
 * @property-read mixed $active_supporter
 * @property-read mixed $color
 * @property-read mixed $has_supporter_perks
 * @property-read mixed $highest_role_order
 * @property-read mixed $permission_list
 * @property-read mixed $role_list
 * @property-read mixed $signable
 * @property-read mixed $tag
 * @property-read Collection<int, \App\Models\Mod> $viewableMods
 * @property-read int|null $viewable_mods_count
 * @property bool $avatar_has_thumb
 * @method static Builder|User whereAvatarHasThumb($value)
 * @property-read Collection<int, \App\Models\Game> $ignoredGames
 * @property-read int|null $ignored_games_count
 * @property-read Collection<int, \App\Models\Ban> $bans
 * @property-read int|null $bans_count
 * @property-read Collection<int, \App\Models\Mod> $ignoredMods
 * @property-read int|null $ignored_mods_count
 * @property bool $needs_mod_approval
 * @property bool $purged_user
 * @property-read Collection<int, \App\Models\Category> $ignoredCategories
 * @property-read int|null $ignored_categories_count
 * @property-read Collection<int, \App\Models\Mod> $pinnedMods
 * @property-read int|null $pinned_mods_count
 * @method static Builder<static>|User whereNeedsModApproval($value)
 * @method static Builder<static>|User wherePurgedUser($value)
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property string|null $two_factor_confirmed_at
 * @property-read mixed $page_url
 * @method static Builder<static>|User whereTwoFactorConfirmedAt($value)
 * @method static Builder<static>|User whereTwoFactorRecoveryCodes($value)
 * @method static Builder<static>|User whereTwoFactorSecret($value)
 * @mixin Eloquent
 */
class User extends Model implements
    MustVerifyEmailContract,
    AuthenticatableContract,
    AuthorizableContract,
    CanResetPasswordContract
{
    use HasFactory, HasApiTokens, Notifiable, Reportable, Searchable;
    use Authenticatable, Authorizable, CanResetPassword, MustVerifyEmailTrait;

    use TwoFactorAuthenticatable;

    protected $saveToReport = ['bio', 'custom_title'];

    // Always return roles for users
    protected $appends = ['color', 'active_supporter', 'page_url'];
    protected $with = ['roles', 'bans', 'supporter'];

    //Permissions and roles stuff
    private $gameRolesCache = [];
    private $permissions = [];
    private $gamePermissions = [];
    private $permissionsLoaded = false;

    // DO NOT use for permission checking it's safer to load games again
    public int $eagerLoadedGameId = 0;

    public string $nitroToken = '';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'name',
        'email',
        'avatar',
        'avatar_has_thumb',
        'last_online',
        'last_ip_address',
        'custom_color',
        'unique_name',
        'banner',
        'bio',
        'invisible',
        'private_profile',
        'custom_title',
        'donation_url',
        'show_tag',
        'needs_mod_approval',
        'purged_user'
    ];

    /**
     * The attributes that should be hidden for arrays.
     */
    protected $hidden = [
        'roles',
        'password',
        'updated_at',
        'remember_token',
        'last_ip_address',
        'email',
        'pending_email',
        'email_verified_at',

        'last_online',
        'bio',
        'custom_title',
        'created_at',

        'two_factor_recovery_codes',
        'two_factor_secret',
        'two_factor_confirmed_at' // Should also be private, duh
    ];

    /**
     * The attributes that should be cast to native types.
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'last_online' => 'datetime',
    ];

    protected function makeAllSearchableUsing(Builder $query): Builder
    {
        return $query->withOnly(['roles', 'gameRoles']);
    }

   public function toSearchableArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'unique_name' => $this->unique_name,
            'purged_user' => $this->purged_user,
            'role_ids' => $this->roles->pluck('id'),
            'game_role_ids' => $this->allGameRoles->pluck('id'),
        ];
    }

    #region Relations

    public function blockedByMe(): HasOne
    {
        return $this->hasOne(BlockedUser::class, 'block_user_id')
            ->where('user_id', Auth::user()?->id);
    }

    public function blockedMe(): HasOne
    {
        return $this->hasOne(BlockedUser::class)
            ->where('block_user_id', Auth::user()?->id)
            ->where('silent', false);
    }

    /**
     * Returns the follow model (if exists) of the user for the authenticated user
     */
    public function followed() : HasOne
    {
        return $this->hasOne(FollowedUser::class, 'follow_user_id')->where('user_id', Auth::user()->id);
    }

    public function allFollowedGames()
    {
        return $this->hasMany(FollowedGame::class);
    }

    public function trackSession() {
        return $this->hasOne(TrackSession::class);
    }

    public function followedGames() : BelongsToMany
    {
        return $this->belongsToMany(Game::class, FollowedGame::class)->select('games.*');
    }

    public function ignoredGames() : BelongsToMany
    {
        return $this->belongsToMany(Game::class, IgnoredGame::class)->select('games.*');
    }

    public function ignoredCategories() : BelongsToMany
    {
        return $this->belongsToMany(Category::class, IgnoredCategory::class)->select('categories.*');
    }

    public function ignoredMods() : BelongsToMany
    {
        return $this->belongsToMany(Mod::class, IgnoredMod::class)->select('mods.*');
    }

    public function allFollowedMods()
    {
        return $this->hasMany(FollowedMod::class);
    }

    public function followedMods() : BelongsToMany
    {
        return $this->belongsToMany(Mod::class, FollowedMod::class)->select('mods.*');
    }

    public function allFollowedUsers()
    {
        return $this->hasMany(FollowedUser::class);
    }

    public function followedUsers() : BelongsToMany
    {
        return $this->belongsToMany(User::class, FollowedUser::class, null, 'follow_user_id')->select('users.*');
    }

    public function pinnedMods() : BelongsToMany {
        $mods = $this->belongsToMany(Mod::class, 'user_pinned_mods')->with(Mod::LIST_MOD_EXTRA_WITH);
        ModService::viewFilters($mods, showUnlisted: true);
        return $mods;
    }

    public function getMorphClass(): string {
        return 'user';
    }

    public function isVisibleForProfile($name) {
        if (!$this->private_profile) {
            return true;
        }

        $profileHidden = [
            'last_online',
            'bio',
            'mods_count',
            'custom_title',
            'created_at',
        ];

        $me = Auth::user();
        foreach ($profileHidden as $hidden) {
            if ($hidden === $name) {
                return isset($me) && ($me->id === $this->id || $me->hasPermission('manage-users'));
            }
        }
        return true;
    }

    public function __construct(array $attributes = []) {
        $this->currentGameChanged();
        if (Auth::hasUser()) {
            $this->with[] = 'blockedByMe';
            $this->with[] = 'blockedMe';
        }

        parent::__construct($attributes);
    }

    protected static function booted()
    {
        static::retrieved(function(User $user) {
            app('siteState')->addUser($user);

            $user->currentGameChanged();
            if (Auth::hasUser()) {
                $user->with[] = 'blockedByMe';
                $user->with[] = 'blockedMe';
            }
        });

        static::created(fn(User $user) => $user->extra()->create());

        static::deleting(function(User $user) {
            if (Ban::where('user_id', $user->id)->exists() || UserCase::where('user_id', $user->id)) {
                $logins = SocialLogin::where('user_id', $user->id)->get();
                $savedLogins = [];
                foreach ($logins as $login) {
                    $savedLogins[$login->social_id] = $login->special_id;
                }
                UserRecord::create([
                    'user_id' => $user->id,
                    'last_ip_address' => $user->last_ip_address,
                    'email' => $user->email,
                    'social_logins' => $savedLogins
                ]);
            }
            if (isset($user->avatar) && !str_contains($user->avatar, 'http')) {
                Storage::delete('users/images/'.$user->avatar);
            }

            if (isset($user->banner)) {
                Storage::delete('users/images/'.$user->banner);
            }

            foreach ($user->mods as $mod) {
                $mod->delete();
            }
        });
    }

    public function allBlockedUsers()
    {
        return $this->hasMany(BlockedUser::class);
    }

    /**
     * The users the user has blocked fully. No mods no communication
     */
    public function fullyBlockedUsers() : BelongsToMany
    {
        return $this->belongsToMany(User::class, BlockedUser::class, null, 'block_user_id')->where('silent', false);
    }

    /**
     * The users the user "soft blocked" i.e. hid their mods (also includes fully blocked)
     *
     */
    public function blockedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, BlockedUser::class, null, 'block_user_id')->withPivot('silent')->select('users.*');
    }

    /**
     * The user's blocked tags. Not loaded normally
     */
    public function blockedTags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, BlockedTag::class)->select('tags.*');
    }

    public function allBlockedTags()
    {
        return $this->hasMany(BlockedTag::class);
    }

    // Mods that the current user is able to see
    public function viewableMods(): HasMany
    {
        $mods = $this->hasMany(Mod::class);
        ModService::viewFilters($mods);
        return $mods;
    }

    public function mods(): HasMany
    {
        return $this->hasMany(Mod::class);
    }

    public function threads(): HasMany
    {
        return $this->hasMany(Thread::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function extra(): HasOne
    {
        return $this->hasOne(UserExtra::class);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)->orderBy('order')->distinct();
    }

    public function allGameRoles(): BelongsToMany
    {
        return $this->belongsToMany(GameRole::class)->orderBy('order')->distinct();
    }

    public function gameRoles(): BelongsToMany
    {
        return $this->belongsToMany(GameRole::class)->where('game_id', $this->eagerLoadedGameId)->orderBy('order')->distinct();
    }

    public function bans(): HasMany
    {
        return $this->hasMany(Ban::class)->active();
    }

    public function supporter(): HasOne
    {
        return $this->hasOne(Supporter::class)->orderByRaw('expired ASC, expire_date DESC NULLS FIRST')->without('user');
    }

    public function ban(): HasOne
    {
        return $this->hasOne(Ban::class)->active();
    }

    public function socialLogins(): HasMany
    {
        return $this->hasMany(SocialLogin::class);
    }

    #endregion

    #region Attributes

    public function hasPassword(): Attribute
{
        return Attribute::make(fn($value, $attrs) => isset($attrs['password']));
    }

    /**
     * Checks if the user has a password and email set to be able to login into the account
     * Used to check whether the user can remove SSO.
     */
    public function signable(): Attribute
    {
        return Attribute::make(fn($value, $attrs) => isset($attrs['password']) && isset($attrs['email']));
    }

    public function customColor(): Attribute
    {
        return Attribute::make(fn($value) =>  preg_replace('/\s+/', '', $value));
    }

    public function activeSupporter(): Attribute
    {
        return Attribute::make(function($value, $attributes) {
            $supporter = $this->supporter;
            if (isset($supporter) && !$supporter->expired && (!isset($supporter->expire_date) || Carbon::now()->lessThan($supporter->expire_date))) {
                return $supporter;
            } else {
                return null;
            }
        });
    }

    public function color(): Attribute
    {
        return Attribute::make(function($value, $attributes) {
            if (!Utils::isEmpty($attributes['custom_color']) && $this->hasSupporterPerks) {
                return $attributes['custom_color'];
            }

            $firstVanity = function($roles) {
                foreach ($roles as $role) {
                    if ($role->is_vanity && !Utils::isEmpty($role->color)) {
                        return $role->color;
                    }
                }
            };

            $firstRegular = function($roles) {
                foreach ($roles as $role) {
                    if (!$role->is_vanity && !Utils::isEmpty($role->color)) {
                        return $role->color;
                    }
                }
            };

            $firstGlobalVanity = $firstVanity($this->roles);
            $firstGlobalRegular = $firstRegular($this->roles);

            $returnColor = null;
            if ($this->eagerLoadedGameId) {
                $returnColor = $firstVanity($this->gameRoles) ?? $firstGlobalVanity ?? $firstRegular($this->gameRoles) ?? $firstGlobalRegular;
            } else {
                $returnColor = $firstGlobalVanity ?? $firstGlobalRegular;
            }

            return $returnColor ? trim($returnColor) : (new MissingValue);
        });
    }

    public function tag(): Attribute
    {
        return Attribute::make(function() {
            //Supporter handled in frontend
            if ($this->show_tag === 'none' || (isset($this->activeSupporter) && $this->show_tag === 'supporter_or_role')) {
                return null;
            }

            $firstVanity = function($roles) {
                foreach ($roles as $role) {
                    if ($role->is_vanity && $role->tag) {
                        return $role->tag;
                    }
                }
            };

            $firstRegular = function($roles) {
                foreach ($roles as $role) {
                    if (!$role->is_vanity && $role->tag) {
                        return $role->tag;
                    }
                }
            };

            $firstGlobalRegular = $firstRegular($this->roles);
            $firstGlobalVanity = $firstVanity($this->roles);

            if ($this->eagerLoadedGameId) {
                return $firstGlobalRegular ?? $firstRegular($this->gameRoles) ?? $firstVanity($this->gameRoles) ?? $firstGlobalVanity;
            }

            return $firstGlobalRegular ?? $firstGlobalVanity;
        });
    }

    /**
     * User roles but with assured members role.
     */
    public function roleList(): Attribute
    {
        return Attribute::make(function() {
            $membersRole = app('siteState')->getMembersRole();
            $roles = [...$this->roles];
            if (isset($membersRole) && !in_array($membersRole, $roles)) {
                $roles[] = $membersRole;
            }

            return $roles;
        });
    }

    public function permissionList(): Attribute
    {
        return Attribute::make(function() {
            if ($this->permissionsLoaded) {
                return $this->permissions;
            }

            // \Log::info("collect perms");
            $this->permissions = Utils::collectPermissions($this->roleList);

            if ($this->id === 1) {
                return ['admin' => true];
            }

            $this->permissionsLoaded = true;

            return $this->permissions;
        });
    }

    /**
     * Returns the "highest" order role
     * Highest goes from lowest to highest. So 0 is the highest.
     * -1, or Members, is returned as null, it could be seen as "infinite" as it will awlays be the lowest.
     * @return int|null
     */
    public function highestRoleOrder(): Attribute
    {
        return Attribute::make(function() {
            //!Special case for the Super Admin!//
            if ($this->id === 1) {
                return pow(10, 10);
            } else {
                $highest = null;
                foreach ($this->roles as $role) {
                    $roleOrder = $role->order;
                    if ($role->id != 1 && !$role->is_vanity && ($roleOrder !== null && ($highest === null || $roleOrder > $highest))) {
                        $highest = $roleOrder;
                    }
                }

                return $highest;
            }

        });
    }

    // Returns last (eager loaded game) game ban. Use only for display!
    public function getLastGameBanAttribute()
    {
        if ($this->eagerLoadedGameId) {
            return $this->bans->where('game_id', $this->eagerLoadedGameId)->first();
        }

        return null;
    }

    // Returns last ban. This is fine to use anywhere
    public function getLastBanAttribute()
    {
        return $this->bans->whereNull('game_id')->first();
    }

    public function getHasSupporterPerksAttribute() {
        // \Log::info($this->permissionList);
        return $this->activeSupporter || $this->hasPermission('has-supporter-perks');
    }

    public function getPageUrlAttribute() {
        $siteUrl = env('FRONTEND_URL');

        return "{$siteUrl}/user/{$this->id}";
    }

    #endregion

    #region Methods
    public function isBanned(int $gameId=null) {
        return isset($this->last_ban) || (isset($gameId) && $this->getLastGameban($gameId) !== NULL);
    }

    public function currentGameChanged(): void
    {
        $currentGame = APIService::currentGame();
        $this->eagerLoadedGameId = $currentGame?->id ?? 0;

        if ($currentGame) {
            if ($this->relationLoaded('roles')) {
                $this->load(['gameRoles']);
            } else {
                $this->with[] = 'gameRoles';
            }
        } else {
            $this->unsetRelation('gameRoles');
        }
    }

    public function sendEmailVerification()
    {
        if ($this->hasVerifiedEmail()) { // We have email verified
            $this->notify(new PendingEmailVerificationNotification);
        } else {
            $this->sendEmailVerificationNotification();
        }
    }

    public function routeNotificationForMail(NotificationsNotification $notification = null)
    {
        if ($notification instanceof PendingEmailVerificationNotification || $notification instanceof VerifyEmail) {
            return $this->pending_email ?? $this->email;
        } else {
            return $this->email;
        }
    }

    /**
     * Sets an email smartly. If the user has already a verified email. The email will be pending.
     */
    public function setEmail(string $email) {
        if (Str::lower($this->email) == Str::lower($email)) {
            return;
        }

        if (User::where('id', '!=', $this->id)->where(fn($q) => $q->whereEmail($email)->orWhere('pending_email', $email))->exists()) {
            abort(422);
        }

        if (app()->isLocal() && empty(env('MAIL_FROM_ADDRESS'))) {
            $this->forceFill([ // Only for local
                'email' => $email,
                'pending_email' => null,
                'pending_email_set_at' => null,
                'email_verified_at' => $this->freshTimestamp(),
            ]);
        } else {
            $this->forceFill([
                'pending_email' => $email,
                'pending_email_set_at' => Carbon::now()
            ]);

            $this->sendEmailVerification();
        }

        $this->save();
    }

    public function getEmailForVerification()
    {
        return $this->pending_email ?? $this->email;
    }

    public function verifyPendingEmail()
    {
        return $this->forceFill([
            'email' => $this->pending_email ?? $this->email,
            'pending_email' => null,
            'pending_email_set_at' => null,
            'email_verified_at' => $this->freshTimestamp(),
        ])->save();
    }

    /**
     * Returns specific game's roles
     */
    public function getGameRoles(int $gameId, bool $withPerms=false)
    {
        if (isset($this->gameRolesCache[$gameId])) {
            return $this->gameRolesCache[$gameId];
        }

        $gameRoles = $this->withSecureConstraints(fn() => $this->allGameRoles()->where('game_id', $gameId)->get());

        if ($withPerms) {
            $gameRoles->load('permissions');
        }

        $this->gameRolesCache[$gameId] = $gameRoles;
        return $gameRoles;
    }

    /**
     * Safely check if a user is banned in game
     */
    public function getLastGameban(int $gameId) {
        return $this->bans->where('game_id', $gameId)->first();
    }

    public function getGamePerms(int $gameId): array
    {
        if (isset($this->gamePermissions[$gameId])) {
            return $this->gamePermissions[$gameId];
        }

        $this->gamePermissions[$gameId] = Utils::collectPermissions($this->getGameRoles($gameId, true));

        return $this->gamePermissions[$gameId];
    }

    public function hasGameRole(int $gameId, int $id): bool
    {
        $gameRoles = $this->getGameRoles($gameId);

        foreach ($gameRoles as $role) {
            if ($role->id === $id) {
                return true;
            }
        }

        return false;
    }

    public function hasRole(int $id): bool
    {
        //Everyone has the member role, always.
        if ($id === 1) {
            return true;
        }

        foreach ($this->roles as $role) {
            if ($role->id === $id) {
                return true;
            }
        }

        return false;
    }

    /**
     * Returns an array of game roles that have a specified permission
     * NOTE: This does not handle global roles, if a user has a global permission, you should handle it separately
     * Many times it's much easier to check glboal permissions due to not needing to depend on the game
     * Therefore you could skip on expensive queries by using a simple check of hasPermission
     *
     * @param string $toWhat
     * @return GameRoles having that permissions
     */
    public function getAllGamesRolesHavingPermission(string $toWhat) {
        $gameRoles = [];

        $allGameRoles = $this->allGameRoles;
        foreach ($allGameRoles as $gameRole) {
            foreach ($gameRole->cachedPermissions as $perm) {
                if ($perm->name === $toWhat || $perm->name === 'manage-game') {
                    $gameRoles[] = $gameRole;
                }
            }
        }

        return $gameRoles;
    }

    /**
     * Checks whether the user has a certain permission.
     * First it checks if the user has admin permission, admin bypasses all permissions at the moment.
     * Guests are permission-less meaning that if we want to let them see something, that thing must have no needed permissions.
     * A banned user always returns false and makes the user act like a guest, sort of. The frontend should make it clearer.
     */
    public function hasPermission(string $toWhat, Game $game=null, bool $byPassBanCheck=false): bool {
        $perms = $this->permissionList;

        //Admin bypasses all
        if ($this->existsAndTrue($perms, 'admin')) {
            return true;
        }

        if (!$this->activated) {
            return false;
        }

        //Users who moderate users cannot be banned.
        if (!$byPassBanCheck && !$this->existsAndTrue($perms, 'moderate-users') && isset($this->last_ban)) {
            return false;
        }

        //Check game first
        if (isset($game)) {
            $gamePerms = $this->getGamePerms($game->id);
            //Game version of the admin permission

            if ($this->existsAndTrue($gamePerms, 'manage-game') || $this->existsAndTrue($perms, 'manage-games')) {
                return true;
            }

            $lastGameBan = $this->getLastGameban($game->id);
            if (!$byPassBanCheck && !$this->existsAndTrue($gamePerms, 'moderate-users') && isset($lastGameBan)) {
                return false;
            }
            if ($this->existsAndTrue($gamePerms, $toWhat)) {
                return true;
            }
        }

        return $this->existsAndTrue($perms, $toWhat);
    }

    private function existsAndTrue(array $perms, string $toWhat)
    {
        return isset($perms[$toWhat]) && $perms[$toWhat] === true;
    }

    public function getGameHighestOrder(int $gameId, bool $useEagerLoaded=false)
    {
        //!Special case for the Super Admin!//
        if ($this->id === 1) {
            return pow(10, 10);
        } else {
            $highest = null;
            $gameRoles = $useEagerLoaded ? $this->gameRoles : $this->getGameRoles($gameId);
            foreach ($gameRoles as $role) {
                if (!$role->is_vanity && ($highest === null || $role->order > $highest)) {
                    $highest = $role->order;
                }
            }

            return $highest;
        }

    }

    public function getAuthPassword()
    {
        return $this->{$this->getAuthPasswordName()} ?? '';
    }

    /**
     * Returns whether or not the user can be banned by the "other" user.
     * The other user defaults to the currently authenticated user
     */
    public function canBeBanned(?Game $game=null)
    {
        $me = Auth::user();

        // Not signed in? BTFU
        // If we try to ban ourselves then return false!
        if (!isset($me) || $me->id === $this->id) {
            return false;
        }

        $myHighestOrder = $me->highestRoleOrder;
        $highestOrder = $this->highestRoleOrder;

        if (isset($game)) { // In case this is for a game
            $myHighestOrder = $me->getGameHighestOrder($game->id);
            $highestOrder = $this->getGameHighestOrder($game->id);
        }

        // We can't ban other users without permission and order
        // We may also not ban moderators with 'manage-users' perm
        // A role without an order is invalid, the only one that's allowed to not have one is Member.
        if (!$me->hasPermission('manage-users', $game) || $this->hasPermission('manage-users', $game) || !isset($myHighestOrder)) {
            return false;
        }

        // We have permission to manage user and now let's make sure our order is higher.
        return !$highestOrder || $myHighestOrder > $highestOrder;
    }


    /**
     * Returns whether or not the user can be edited by the "other" user.
     * The other user defaults to the currently authenticated user
     */
    public function canBeEdited()
    {
        $me = Auth::user();

        //Not signed in? BTFU
        if (!isset($me)) {
            return false;
        }

        //If we try to edit ourselves then return true
        if ($me->id === $this->id) {
            return true;
        }

        $myHighestOrder = $me->highestRoleOrder;
        $highestOrder = $this->highestRoleOrder;

        //We can't edit other users without permission and order
        //A role without an order is invalid, the only one that's allowed to not have one is Member.
        if (!$me->hasPermission('manage-users') || !isset($myHighestOrder)) {
            return false;
        }

        //We have permission to manage user and now let's make sure our order is higher.
        return !$highestOrder || $myHighestOrder > $highestOrder;
    }

    /**
     * A safe way of setting and saving roles
     * The function makes sure that whoever gives the role (the runner) has permissions to do so!
     * !The only roles users are able to give to themselves are vanity roles!
     *
     * !See syncGameRoles if you update this function!
     */
    public function syncRoles(array $newRoles)
    {
        $detach = [];
        $attach = [];
        $detachFull = [];
        $attachFull = [];

        $me = Auth::user();
        $canManageRoles = $me->hasPermission('manage-roles');
        $myHighestOrder = $me->highestRoleOrder;

        if ($me->id !== $this->id && !$canManageRoles) {
            abort(403, "You cannot edit roles of other users.");
        }

        //Make sure the roles we try to fetch match the roles we are trying to set!
        $roles = Role::whereIn('id', $newRoles)->get();
        if (count($roles) !== count($newRoles)) {
            abort(403, "One or more of the roles given are invalid! " . count($roles) . ' != ' . count($newRoles) );
        }

        //Handles removal of roles that aren't present in $newRoles. Makes sure we can remove them.
        foreach ($this->roles as $role) {
            if (!in_array($role->id, $newRoles) && $role->id !== 1) {
                if ($role->is_vanity || ($canManageRoles && $myHighestOrder > $role->order)) {
                    $detach[] = $role->id;
                    $detachFull[] = $role;
                } else {
                    abort(403, "You don't have the right permissions to remove this role from any user.");
                }
            }
        }

        //Handles addition of roles that are present in $newRoles. Makes sure we can add them.
        foreach ($roles as $role) {
            if (!$this->hasRole($role->id)) {
                // Make sure that the role we are adding isn't Members (which every member has duh) and is lower than ours.
                if ($role->id !== 1 && (($canManageRoles && $myHighestOrder > $role->order) || ($role->is_vanity && $role->self_assignable))) {
                    $attach[] = $role->id;
                    $attachFull[] = $role;
                } else {
                    abort(403, "You don't have the right permissions to add this role to any user.");
                }
            }
        }

        //Finally, let's detach and attach the roles we collected. All should be checked properly.
        $rolesRelation = $this->roles();
        $rolesRelation->detach($detach);
        $rolesRelation->attach($attach);

        $this->load('roles');

        return [$attachFull, $detachFull];
    }

    /**
     * Sets the game roles of a user while making sure the auth user can do so.
     * Makes sure not to remove other game's roles.
     * $newRoles must be valid with all roles being from said game.
     *
     * It is very similar to the regular syncRoles function, but to keep proper separation, I decided to not use the same code.
     * It makes sure things don't just mixed up.
     *
     * !See syncRoles if you update this function!
     */
    public function syncGameRoles(Game $game, array $newRoles)
    {
        $detach = [];
        $attach = [];

        $detachFull = [];
        $attachFull = [];

        $me = Auth::user();
        $canManageRolesGlobally = $me->hasPermission('manage-roles');
        $canManageRoles = $me->hasPermission('manage-roles', $game);
        $myHighestOrder = $me->getGameHighestOrder($game->id);

        if ($me->id !== $this->id && !$canManageRoles) {
            abort(403, "You cannot edit roles of other users.");
        }

        //Make sure the roles we try to fetch are the game's roles and nothing else. The count must match!
        $roles = GameRole::where('game_id', $game->id)->whereIn('id', $newRoles)->get();
        if (count($roles) !== count($newRoles)) {
            abort(403, "One or more of the roles given are invalid!");
        }

        //Handles removal of roles that aren't present in $newRoles. Makes sure we can remove them.
        foreach ($this->getGameRoles($game->id) as $role) {
            if (!in_array($role->id, $newRoles)) {
                if ($role->is_vanity || $canManageRolesGlobally || ($canManageRoles && $myHighestOrder > $role->order)) {
                    $detach[] = $role->id;
                    $detachFull[] = $role;
                } else {
                    abort(403, "You don't have the right permissions to remove this role from any user.");
                }
            }
        }

        //Handles addition of roles that are present in $newRoles. Makes sure we can add them.
        foreach ($roles as $role) {
            if (!$this->hasGameRole($game->id, $role->id)) {
                if (($role->is_vanity && $role->self_assignable) || $canManageRolesGlobally || ($canManageRoles && $myHighestOrder > $role->order)) {
                    $attach[] = $role->id;
                    $attachFull[] = $role;

                } else {
                    abort(403, "You don't have the right permissions to add this role to any user.");
                }
            }
        }

        //Finally, let's detach and attach the roles we collected. All should be checked properly.
        $gameRolesRelation = $this->allGameRoles();
        $gameRolesRelation->detach($detach);
        $gameRolesRelation->attach($attach);

        return [$attachFull, $detachFull];
    }


    /**
     * Returns the trust level of the user
     *
     * Trust is a system primarily used to combat bots, bots are usually new users and have no mods
     * Low trust prevents you from doing certain things such as posting too many links in a post.
     *
     * Trust level of 0 is essentially untrusted and prevents you from setting bio and such
     *
     * @return float|int|null
     */
    public function getTrustLevel() {
        if (!$this->activated) {
            return 0;
        }

        $this->loadCount(['mods', 'threads', 'comments']);

        return 1
            + $this->mod_count * 3
            + $this->threads_count
            + $this->comments_count * 2
            + $this->created_at->diffInDays(Carbon::now()) / 2;
    }

    /**
     * Returns how long the account existed in hours.
     * Useful to prevent very recent accounts from doing certain things
     * @return float
     */
    public function getAccountAgeInHours() {
        return $this->created_at->diffInHours(Carbon::now());
    }

    #endregion
}
