<template>
	<m-select
		v-if="mod.game_id"
		v-model="mod.instructs_template_id"
		:label="$t('instructions_template')"
		:url="`games/${mod.game_id}/instructs-templates`"
		clearable
		null-clear
	/>
	<md-editor v-model="mod.custom_instructions" :label="$t('instructions')" rows="12"/>
	<edit-mod-edit-dependencies v-model="initialMod" :dependencies="deps" :paused="!mod.id" url="mods"/>
</template>

<script setup lang="ts">
import type { Dependency, Mod } from '~/types/models';
const mod = defineModel<Mod>({ required: true });
const initialMod = defineModel<Mod>('initial-mod', { required: true });
const { data: deps } = await useFetchData<Dependency[]>(`mods/${mod.value.id}/dependencies`, {
	query: {
		custom_only: true
	}
});
</script>
