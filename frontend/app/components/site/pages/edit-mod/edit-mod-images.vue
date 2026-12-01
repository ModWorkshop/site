<template>
	<m-alert v-if="mod.legacy_banner_url" color="warning" class="mb-4">
		<i18n-t keypath="banner_url_warning" tag="span" scope="global">
			<template #url>
				<NuxtLink :href="mod.legacy_banner_url">{{ mod.legacy_banner_url }}</NuxtLink>
			</template>
		</i18n-t>
	</m-alert>

	<m-alert :desc="$t('images_help')"/>

	<m-flex v-if="mod.id" class="md:items-center max-md:flex-col">
		<m-select v-model="mod.thumbnail_id" :options="images" :label="$t('thumbnail')" :filterable="false" clearable null-clear height="64px" @update:model-value="updatePreviews">
			<template #any-option="{ option }">
				<a-thumbnail url-prefix="mods/images" :src="option.file" style="height: 64px;"/>
			</template>
		</m-select>
		<m-select v-model="mod.banner_id" :options="images" :label="$t('banner')" :filterable="false" clearable null-clear height="64px" @update:model-value="updatePreviews">
			<template #any-option="{ option }">
				<a-thumbnail url-prefix="mods/images" :src="option.file" style="height: 64px;"/>
			</template>
		</m-select>
		<m-select v-model="mod.background_id" :disabled="!mod.user?.has_supporter_perks" :options="images" :label="true" :filterable="false" clearable null-clear height="64px" @update:model-value="updatePreviews">
			<template #any-option="{ option }">
				<a-thumbnail url-prefix="mods/images" :src="option.file" style="height: 64px;"/>
			</template>
			<template #label>
				{{ $t('supporter_background') }} {{ $t('supporters_only') }}
			</template>
		</m-select>
	</m-flex>
	<m-input
		v-if="mod.user?.has_supporter_perks"
		v-model="mod.background_opacity"
		:label="true"
		type="range"
		step="0.01"
		min="0"
		max="1"
	>
		<template #label>
			{{ $t('supporter_background_opacity') }} {{ $t('supporters_only') }}
		</template>
	</m-input>

	<m-uploader
		v-model="images"
		name="images"
		:upload-url="uploadLink"
		url="images"
		url-prefix="mods/images"
		:max-files="settings?.mod_max_image_count"
		:max-file-size="settings?.image_max_file_size"
		:paused="!mod.id"
		:paused-reason="$t('file_waiting')"
		:max-size="50 * 1024e3"
		use-file-as-thumb
		@file-deleted="fileDeleted"
		@update:model-value="fileUploaded"
	>
		<template #buttons="{ file }">
			<m-dropdown :disabled="!file.id" :close-on-click="false">
				<m-button class="w-full">{{ $t('options') }}</m-button>
				<template #content>
					<m-dropdown-item :disabled="file.id == mod.thumbnail_id" @click="setThumbnail(file as Image)">
						<i-mdi-file-image-box/> {{ $t('set_as_thumbnail') }}
					</m-dropdown-item>
					<m-dropdown-item :disabled="file.id == mod.banner_id" @click="setBanner(file as Image)">
						<i-mdi-image-area/> {{ $t('set_as_banner') }}
					</m-dropdown-item>
					<m-dropdown-item :disabled="!mod.user?.has_supporter_perks || file.id == mod.background_id" @click="setBackground(file as Image)">
						<i-mdi-image-size-select-actual/> {{ $t('set_as_background') }}
					</m-dropdown-item>
					<m-dropdown-item>
						<m-input v-model="(file as Image).visible" class="w-full h-full" :label="$t('image_is_visible')" type="checkbox" @update:model-value="setImageVisible(file as Image)"/>
					</m-dropdown-item>
				</template>
			</m-dropdown>
			<m-flex>
				<m-button class="grow" :disabled="!file.id" @click.prevent="setImageOrder(file as Image, -1)">
					<i-mdi-arrow-left-drop-circle/>
				</m-button>
				<m-button class="grow" :disabled="!file.id" @click.prevent="setImageOrder(file as Image, 1)">
					<i-mdi-arrow-right-drop-circle/>
				</m-button>
			</m-flex>
		</template>
	</m-uploader>
	<label>{{ $t('thumbnail_preview') }}</label>
	<div class="alt-content-bg p-4">
		<div style="max-width: 300px;">
			<grid-mod :mod="mod" static/>
		</div>
	</div>

	<label>{{ $t('banner_preview') }}</label>
	<mod-banner class="w-full" :mod="mod" static/>
</template>

<script setup lang="ts">
import type { Mod, Image } from '~/types/models';
import { useStore } from '~/store';
import { remove } from '@antfu/utils';

const { settings } = useStore();
const showError = useQuickErrorToast();

const mod = defineModel<Mod>({ required: true });
const initialMod = defineModel<Mod>('initial-mod', { required: true });

const uploadLink = computed(() => mod.value ? `mods/${mod.value.id}/images` : '');

const images = computed(() => initialMod.value.images ?? []);

function setBanner(banner?: Image) {
	mod.value.banner_id = banner?.id;
	mod.value.banner = banner;
}

function setThumbnail(thumb?: Image) {
	mod.value.thumbnail_id = thumb?.id;
	mod.value.thumbnail = thumb;
}

function setBackground(thumb?: Image) {
	mod.value.background_id = thumb?.id;
	mod.value.background = thumb;
}

function updatePreviews() {
	for (const img of images.value) {
		if (img.id === mod.value.thumbnail_id) {
			mod.value.thumbnail = img;
		}

		if (img.id === mod.value.banner_id) {
			mod.value.banner = img;
		}

		if (img.id === mod.value.background_id) {
			mod.value.background = img;
		}
	}
}

async function setImageOrder(img: Image, order: number) {
	try {
		await patchRequest(`images/${img.id}`, { display_order: img.display_order + order });
		img.display_order = img.display_order + order;

		remove(images.value, img);
		images.value.splice(img.display_order, 0, img);

		for (let i = 0; i < images.value.length; i++) {
			images.value[i]!.display_order = i;
		}
	} catch (error) {
		showError(error);
	}
}

async function setImageVisible(img: Image) {
	try {
		await patchRequest(`images/${img.id}`, { visible: img.visible });
	} catch (error) {
		showError(error);
	}
}

function fileDeleted(image: Image) {
	if (mod.value.thumbnail_id === image.id) {
		setThumbnail();
	}

	if (mod.value.banner_id === image.id) {
		setBanner();
	}

	for (let i = 0; i < images.value.length; i++) {
		images.value[i]!.display_order = i;
	}
}

function fileUploaded() {
	for (let i = 0; i < images.value.length; i++) {
		images.value[i]!.display_order = i;
	}
}
</script>
