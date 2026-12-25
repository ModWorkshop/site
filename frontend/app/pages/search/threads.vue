<template>
	<div>
		<Title>{{ $t('search_threads') }}</Title>
		<thread-list no-pins/>
	</div>
</template>

<script setup lang="ts">
useSeoMeta({
	title: $t('search_threads'),
	ogSiteName: 'Search a variety of threads on ModWorkshop discussing modding and the sort'
});
</script>
