<template>
	<div>
		<Title>{{ $t('search_mods') }}</Title>
		<mod-list side-filters query default-sort-by="best_match"/>
	</div>
</template>

<script setup lang="ts">
useSeoMeta({
	title: $t('search_mods'),
	ogSiteName: 'Search mods on ModWorkshop to find a large variety of mods to customize games'
});
</script>
