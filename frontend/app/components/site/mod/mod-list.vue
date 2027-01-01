<template>
	<m-flex column gap="3">
		<m-flex>
			<NuxtLink v-if="title" class="h2 text-body self-start" :to="titleLink">{{ title }}</NuxtLink>
			<slot name="title"/>
		</m-flex>
		<slot name="buttons"/>
		<m-flex class="max-md:flex-col">
			<m-flex class="overflow-auto">
				<m-flex class="shrink-0">
					<m-button :color="sortBy == 'hot_score' ? 'primary' : 'secondary'" @click="setSortBy('hot_score')">
						<i-mdi-flame/> {{ $t('sort_hot') }}
					</m-button>
					<m-button :color="sortBy == 'published_at' ? 'primary' : 'secondary'" @click="setSortBy('published_at')">
						<i-mdi-upload/> {{ $t('sort_new') }}
					</m-button>
					<m-dropdown>
						<m-button :color="sortByPopularity ? 'primary' : 'secondary'"><i-mdi-star/> {{ $t('popularity') }} <i-mdi-chevron-down/></m-button>
						<template #content>
							<m-toggle-group v-model:selected="sortBy" column button-style="dropdown" @update:selected="value => sortByQuery = value">
								<m-toggle-group-item value="daily_score"><i-mdi-calendar/> {{ $t('popular_today') }}</m-toggle-group-item>
								<m-toggle-group-item value="weekly_score"><i-mdi-calendar-week/> {{ $t('popular_weekly') }}</m-toggle-group-item>
								<m-toggle-group-item value="score"><i-mdi-calendar-month/> {{ $t('popular_monthly') }}</m-toggle-group-item>
							</m-toggle-group>
						</template>
					</m-dropdown>
					<slot name="sort-buttons" :sort-by="sortBy" :set-sort-by="setSortBy"/>
					<m-dropdown>
						<m-button :title="$t('sort_by')" :color="sortByOther ? 'primary' : 'secondary'">
							<i-mdi-dots-vertical/>
						</m-button>
						<template #content>
							<m-flex column>
								<m-toggle-group v-model:selected="sortBy" column button-style="dropdown" @update:selected="value => sortByQuery = value">
									<m-toggle-group-item value="bumped_at"><i-mdi-clock/> {{ $t('sort_last_updated') }} </m-toggle-group-item>
									<m-toggle-group-item value="best_match"><i-mdi-magnify/> {{ $t('best_match') }} </m-toggle-group-item>
									<m-toggle-group-item value="random" @click="sortBy == 'random' && refresh()"><i-mdi-dice/> {{ $t('random') }}</m-toggle-group-item>
									<m-toggle-group-item value="likes"><i-mdi-heart/> {{ $t('likes') }}</m-toggle-group-item>
									<m-toggle-group-item value="downloads"><i-mdi-download/> {{ $t('downloads') }}</m-toggle-group-item>
									<m-toggle-group-item value="views"><i-mdi-eye/>{{ $t('views') }}</m-toggle-group-item>
									<m-toggle-group-item value="name"><i-mdi-pencil/> {{ $t('name') }}</m-toggle-group-item>
								</m-toggle-group>
							</m-flex>
						</template>
					</m-dropdown>
					<m-button v-if="!props.sideFilters" :color="sideFilters ? 'primary' : 'secondary'" @click="sideFilters = !sideFilters"><i-mdi-filter/></m-button>
				</m-flex>
			</m-flex>

			<m-flex class="md:ml-auto" gap="2">
				<m-pagination v-if="fetchedMods" v-model="page" v-model:pages="pages" :total="fetchedMods.meta.total" :per-page="fetchedMods.meta.per_page" no-hiding/>
				<m-dropdown>
					<m-button :title="$t('settings')"><i-mdi-cog/></m-button>
					<template #content>
						<m-flex column class="p-3" gap="3">
							<m-input :label="$t('display_mode')">
								<m-toggle-group v-model:selected="displayMode" class="ml-auto mr-1" gap="1" button-style="button">
									<m-toggle-group-item :value="0"><i-mdi-view-grid/></m-toggle-group-item>
									<m-toggle-group-item :value="1"><i-mdi-view-list/></m-toggle-group-item>
									<m-toggle-group-item :value="2"><i-mdi-view-headline/></m-toggle-group-item>
								</m-toggle-group>
							</m-input>
							<m-button v-if="user" to="/user-settings/content">{{ $t('content_settings') }}</m-button>
						</m-flex>
					</template>
				</m-dropdown>
			</m-flex>
		</m-flex>

		<m-flex gap="3" class="md:flex-row flex-col">
			<m-flex v-if="sideFilters" class="max-md:!w-full items-center" column style="width: 300px;">
				<div id="mws-ads-filters" ref="filtersAd"/>
				<m-content-block class="mod-filters w-full">
					<mod-filters
						v-model:query="query"
						v-model:game-id="selectedGame"
						v-model:category-id="selectedCategory"
						v-model:tags="selectedTags"
						v-model:block-tags="selectedBlockTags"
						:categories="currCategories"
						:refresh-categories="refetchCats"
						:refresh="refresh"
						:game="game"
					/>
				</m-content-block>
			</m-flex>
			<m-flex column class="flex-1">
				<div v-if="game && currentDisplayCats.length" class="categories-grid mb-3 gap-2">
					<grid-category v-for="cat of currentDisplayCats" :key="cat.id" :game="game" :category="cat"/>
				</div>
				<m-flex column grow gap="4" class="mods" style="flex:1; min-height: 150px;">
					<m-loading v-if="loading" class="my-auto"/>
					<template v-else>
						<mod-list-skeleton
							:display-mode="(displayMode as number)"
							:sort-by="sortBy"
							:no-game="!!game"
							:error="error"
							:game="game"
							:mods="currentMods"
						/>
						<m-button v-if="hasMore" :loading="loadingButton" color="subtle" @click="loadMore">{{ $t('load_more') }} <i-mdi-chevron-down/></m-button>
						<h3 v-else-if="currentMods.length == 0" class="mx-auto">{{ $t('no_mods_found') }}</h3>
					</template>
				</m-flex>
			</m-flex>
		</m-flex>
	</m-flex>
</template>
<script setup lang="ts">
import { useStore } from '~/store';
import type { Category, Game, Mod } from '~/types/models';
import type { EventHook } from '@vueuse/core';
import { Paginator } from '~/types/paginator';

const searchBus = useEventBus<string>('search');

const props = withDefaults(defineProps<{
	title?: string;
	titleLink?: string;
	game?: Game;
	userId?: number;
	collab?: boolean;
	sideFilters?: boolean;
	triggerRefresh?: EventHook<void>;
	limit?: number;
	query?: boolean;
	url?: string;
	defaultSortBy?: string;
	params?: object;
	categories?: Category[];
	initialMods?: Paginator<Mod>;
	setMeta?: boolean;
}>(), {
	limit: 20,
	url: 'mods',
	query: false
});

const { user } = useStore();

const query = props.query ? useRouteQuery('query', '') : ref('');

if (props.query) {
	searchBus.on(search => query.value = search);
}

const sideFilters = ref(props.sideFilters);

const page = useRouteQuery('page', 1, 'number');
const loadMorePageOverride = ref<number>();
const displayMode = useConsentedCookie('mods-displaymode', { default: () => 0, expires: longExpiration() });
const selectedTags = useRouteQuery('selected-tags', []);
const selectedBlockTags = useRouteQuery('filtered-tags', []);
const loading = ref(false);
const loadingButton = ref(false);
const selectedGame = useRouteQuery('game', props.game?.id, 'number');
const selectedCategories = ref([]);
const selectedCategory = useRouteQuery('category');
const mod_types = useRouteQuery('mod-types', []);

const sortByQuery = useRouteQuery('sort');
const sortBy = computed(() => sortByQuery.value ?? props.defaultSortBy ?? user?.extra?.default_mods_sort ?? 'hot_score');
const sortByPopularity = computed(() => sortBy.value === 'daily_score' || sortBy.value === 'weekly_score' || sortBy.value === 'score');
const sortByOtherOptions = { best_match: true, random: true, likes: true, downloads: true, views: true, name: true };
const sortByOther = computed(() => sortByOtherOptions[sortBy.value] === true);

const currentCategory = computed(() => props.categories?.find(cat => cat.id === parseInt(selectedCategory.value)));

const pages = ref(0);

if (props.setMeta && props.game) {
	const title = computed(() => {
		if (!props.game) return '';
		if (currentCategory.value) {
			return $t('game_category_mods', { game: props.game.name, category: currentCategory.value.name });
		} else {
			return $t('game_mods', { game: props.game.name });
		}
	});

	const desc = computed(() => {
		if (!props.game) return '';

		if (currentCategory.value) {
			return `Browse ${selectedGame.value.name} ${currentCategory.value.name} mods. Find a big variety of mods to customize ${selectedGame.value.name} on ModWorkshop!`;
		} else {
			return `Browse ${shortStat(selectedGame.value.mods_count!)} ${selectedGame.value.name} mods. Find a big variety of mods to customize ${selectedGame.value.name} on ModWorkshop!`;
		}
	});

	useSeoMeta({
		ogSiteName: `ModWorkshop - ${selectedGame.value.name}`,
		title,
		ogTitle: `${selectedGame.value.name}`,
		description: desc,
		ogDescription: desc,
		ogImage: selectedGame.value ? `games/images/${selectedGame.value.thumbnail}` : undefined,
		twitterCard: 'summary'
	});
}

const fetchPage = computed({ // Ensure that any change to this computed value is reflected in the page ref
	get() {
		return loadMorePageOverride.value ?? page.value;
	},
	set(val) {
		page.value = val;
	}
});

const collabComp = computed(() => props.collab ? 1 : 0);

const searchParams = {
	'user_id': props.userId,
	'page': fetchPage,
	'query': refDebounced(query),
	'fields[mods]': listModFields.join(','),
	'game_id': selectedGame,
	'category_id': selectedCategory,
	'tags': selectedTags,
	'collab': collabComp,
	// categories: selectedCategories,
	'block_tags': selectedBlockTags,
	'mod_types': mod_types,
	'sort': sortBy,
	'limit': computed(() => props.limit),
	...props.params
};

const gameId = computed(() => props.game?.id ?? selectedGame.value);

const { data: fetchCategories, refresh: refetchCats } = await useFetchMany<Category>(() => `games/${gameId.value}/categories`, {
	immediate: !!searchParams.game_id.value && !props.categories,
	lazy: true
});

const { data: fetchedMods, refresh, error } = await useFetchMany<Mod>(() => props.url, {
	query: searchParams,
	immediate: !props.initialMods
});

const currCategories = computed(() => fetchCategories.value?.data ?? props.categories);

const currentDisplayCats = computed(() => {
	if (!currCategories.value) {
		return [];
	}

	const cats: Category[] = [];

	for (const cat of currCategories.value) {
		// TODO: fix this equality check
		// null (cat.parent_id) == undefined (selectedCategory.value) is true, so it may break if simply replacing with ===
		// eslint-disable-next-line eqeqeq
		if (cat.parent_id == selectedCategory.value) {
			cats.push(cat);
		}
	}

	return cats;
});

if (props.initialMods) {
	fetchedMods.value = props.initialMods;
}

if (props.triggerRefresh) {
	props.triggerRefresh.on(() => {
		refresh();
	});
}

const { start: planLoad } = useTimeoutFn(async () => {
	await refresh();
	loading.value = false;
	loadingButton.value = false;
}, 250, { immediate: false });

watch(() => props.url, async () => {
	loading.value = true;
	await refresh();
	loading.value = false;
});

watch(loadMorePageOverride, newVal => {
	if (newVal) {
		loadingButton.value = true;
		savedMods.value = currentMods.value;
		fetchedMods.value = undefined;

		loading.value = savedMods.value.length === 0;
		planLoad();
	}
});

watch([
	page,
	query,
	selectedGame,
	selectedCategory,
	selectedTags,
	selectedCategories,
	selectedBlockTags,
	sortBy,
	collabComp
], () => {
	loadMorePageOverride.value = undefined;
	savedMods.value = [];
	loading.value = true;

	planLoad();
});

function setSortBy(sort) {
	sortByQuery.value = sort;
	refresh();
}

const savedMods = ref<Mod[]>([]);

const hasMore = computed(() => fetchedMods.value ? fetchPage.value < fetchedMods.value.meta.last_page : true);
const currentMods = computed<Mod[]>(() => {
	return fetchedMods.value ? [...savedMods.value, ...fetchedMods.value.data] : [...savedMods.value];
});

function loadMore() {
	loadMorePageOverride.value = fetchPage.value + 1;
}
</script>

<style scoped>
.categories-grid {
	display: grid;
	grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
}
</style>
