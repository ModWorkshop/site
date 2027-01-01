<template>
	<m-flex column gap="1" class="w-full" @dragover.prevent="" @drop.prevent="onDragDrop">
		<m-flex class="items-center">
			<label>{{ $t('files') }}</label>
			<m-button v-if="vm" class="ml-auto" @click="createNewFile">
				<i-mdi-plus-thick/> {{ $t('new_file') }}
			</m-button>
		</m-flex>

		<m-progress :percent="usedSizePercent" :text="usedSizeText" :color="fileSizeColor"/>
		<m-pagination v-model="page" :per-page="asyncFiles?.meta.per_page" :total="asyncFiles?.meta.total"/>

		<label class="upload-area" for="edit-mod-file-browser-open">
			<m-flex class="text-xl text-secondary items-center" column>
				<i-mdi-upload class="upload-icon"/>
				{{ $t('file_uploader_drop_single') }}
			</m-flex>
		</label>
		<input
			id="edit-mod-file-browser-open"
			ref="input"
			type="file"
			hidden
			@change="e => uploadFileIntoModal((e.target as HTMLInputElement).files)"
		>

		<m-table alt-background>
			<template #head>
				<th/>
				<th/>
				<th>{{ $t('version') }}</th>
				<th>{{ $t('name') }}</th>
				<th>{{ $t('file_size') }}</th>
				<th>{{ $t('date') }}</th>
				<th/>
			</template>
			<template #body>
				<mod-edit-download
					v-for="file of combinedFiles"
					:key="file.id"
					:download="file"
					:mod="mod"
					:paused="paused"
					type="file"
					@remove="removeFileDialog"
					@cancel="cancelFileUpload"
					@edit="openEditFile(file as MWSFile)"
					@set-primary-download="$emit('setPrimaryDownload', 'file', file as MWSFile)"
				/>
			</template>
		</m-table>

		<m-form-modal
			v-if="currentFile"
			v-model="showEditFile"
			:title="!currentFile.id ? $t('new_file') : $t('edit_file')"
			size="lg"
			:can-submit="canSubmitFile"
			:close-on-click-outside="false"
			@submit="saveEditFile"
		>
			<m-file-uploader
				v-model="changeFile"
				:label="$t('upload_file')"
				clear-button
				:required="!currentFile?.id && !currentFile.actualFile"
				:storage="storageLeft + currentFile.size"
				type="file"
			/>
			<m-input v-model="currentFile.name" required :label="$t('name')"/>
			<m-flex>
				<m-select v-model="currentFile.version_type" :label="$t('version_type')" :options="versionTypes" :text-by="t => $t('version_' + t)"/>
				<m-input v-model="currentFile.version" :label="$t('version')"/>
			</m-flex>
			<md-editor v-model="currentFile.desc" rows="8" :label="$t('description')"/>
			<m-flex>
				<m-input v-model="currentFile.label" :label="$t('label')" maxlength="30"/>
				<m-input v-model="currentFile.display_order" :label="$t('order')"/>
			</m-flex>
			<m-select v-model="currentFile.image_id" :label="$t('thumbnail')" :options="mod.images" :filterable="false" clearable null-clear>
				<template #any-option="{ option }">
					<m-img style="width: 150px; height: 150px; object-fit: contain" loading="lazy" url-prefix="mods/images" :src="option.file" />
				</template>
			</m-select>
		</m-form-modal>
	</m-flex>
</template>

<script setup lang="ts">
import type { Mod, File as MWSFile, PendingFileResponse } from '~/types/models';
import axios, { AxiosError, CanceledError } from 'axios';
import { useI18n } from 'vue-i18n';
import { remove } from '@antfu/utils';
import type { UploadFile, UploadSimpleFile } from '~/types/core';
import { useStore } from '~/store';

const emit = defineEmits<{
	(e: 'setPrimaryDownload', type?: 'file' | 'link', download?: MWSFile): void;
	(e: 'updateHasDownload'): void;
}>();

const { public: config } = useRuntimeConfig();

const { t } = useI18n();
const showErrorToast = useQuickErrorToast();
const yesNoModal = useYesNoModal();
const { settings, user } = useStore();
const router = useRouter();

const vm = defineModel<UploadSimpleFile[]>({ default: () => [] });
const mod = defineModel<Mod>('mod', { required: true });
const uploadingFiles = ref<UploadFile[]>([]);
const routeChangeUploadingFiles = useState<UploadFile[]>('uploadingFilesRouteChange', () => ([]));
const currentStorage = computed(() => mod.value.used_storage ?? 0);
const allowedStorage = computed(() => mod.value.allowed_storage ? (mod.value.allowed_storage * Math.pow(1024, 2)) : null);
const queryTab = useRouteQuery('tab');

const maxStorage = computed(() => {
	if (mod.value.user?.has_supporter_perks) {
		return Math.max(allowedStorage.value || 0, settings?.supporter_mod_storage_size || 0);
	} else {
		return allowedStorage.value || settings?.mod_storage_size || 0;
	}
});

const usedSizePercent = computed(() => 100 * (currentStorage.value / maxStorage.value));
const usedSizeText = computed(() => {
	const current = friendlySize(currentStorage.value), total = friendlySize(maxStorage.value);
	const percent = usedSizePercent.value.toFixed(1);
	return `${current}/${total} (${percent}%)`;
});
const storageLeft = computed(() => maxStorage.value - currentStorage.value);
const fileSizeColor = computed(() => usedSizePercent.value > 80 ? 'danger' : 'primary');
const paused = computed(() => mod.value.id === 0);

const showEditFile = ref(false);
const currentFile = ref<UploadFile>();
const currentFileIndex = ref<number>(-1);
const changeFile = ref<File>();
const canSubmitFile = ref(false);
const forcedOut = ref(false);

const versionTypes = ['release', 'beta', 'alpha'];

const page = ref(1);

onBeforeRouteLeave(async (to, from) => {
	if (from.name === 'upload' && to.name === 'mod-mod-edit') {
		routeChangeUploadingFiles.value = uploadingFiles.value;
	} else if (uploadingFiles.value.length && !forcedOut.value) {
		yesNoModal({
			title: t('are_you_sure'),
			desc: t('uploading_files_warning'),
			async yes() {
				forcedOut.value = true;
				router.push(to);
			}
		});

		return false;
	}
});

watch(mod, () => {
	if (routeChangeUploadingFiles.value.length && mod.value.id) {
		uploadingFiles.value = routeChangeUploadingFiles.value;
		routeChangeUploadingFiles.value = [];
		uploadWaitingFiles();
		queryTab.value = 'downloads';
	}
}, { immediate: true });

const { data: asyncFiles, refresh } = await useFetchMany<MWSFile>(`mods/${mod.value.id}/files`, {
	query: {
		limit: 20,
		include_incomplete: true,
		page: page
	},
	immediate: uploadingFiles.value.length === 0 && !!mod.value.id
});

const combinedFiles = computed(() => ([...uploadingFiles.value, ...vm.value]));

watch(asyncFiles, () => {
	if (asyncFiles.value) {
		vm.value = asyncFiles.value.data;
	}
}, { immediate: true });

const input = ref();

watch(changeFile, () => {
	if (changeFile.value && currentFile.value && !currentFile.value.name) {
		const fullName = changeFile.value.name;
		const splt = fullName.split('.');

		if (splt.length === 1 && splt[0]) {
			currentFile.value.name = splt[0];
		} else if (splt.length > 1) {
			splt.splice(splt.length - 1, 1);
			currentFile.value.name = splt.join('.');
		} else {
			currentFile.value.name = ''; // Force the user set it
		}
	}
});

function uploadFileIntoModal(files: FileList | null) {
	if (!files || showEditFile.value) return;

	createNewFile();

	changeFile.value = files[0];
}

function onDragDrop(e: DragEvent) {
	if (e.dataTransfer) {
		uploadFileIntoModal(e.dataTransfer.files);
	}
}

function removeFile(file: UploadSimpleFile) {
	remove(vm.value, file);
	remove(uploadingFiles.value, file);
}

async function uploadWaitingFiles() {
	if (paused.value) {
		return;
	}

	for (const uploadFile of uploadingFiles.value) {
		if (uploadFile.waiting) {
			uploadFile.waiting = false;

			function successFunc(file: MWSFile) {
				if (mod.value.used_storage !== undefined) {
					mod.value.used_storage -= uploadFile.size;
					mod.value.used_storage += file.size;
				}

				Object.assign(uploadFile, file);
				uploadFile.progress = undefined;
				uploadFile.cancel = undefined;
				uploadFile.actualFile = undefined;

				remove(uploadingFiles.value, uploadFile);
				vm.value.unshift(uploadFile);

				emit('updateHasDownload');
			}

			if (config.presignedUpload) {
				startThreeStageUpload(uploadFile, successFunc);
			} else {
				startUpload(uploadFile, successFunc);
			}
		}
	}
}

async function startUpload(uploadFile: UploadSimpleFile, successFunc: (file: MWSFile) => void) {
	if (!uploadFile.actualFile) {
		return;
	}

	const formData = new FormData();
	formData.append('actual_file', uploadFile.actualFile);

	await editOrCreateFile(uploadFile);

	try {
		const data = await patchRequest<MWSFile>(`files/${uploadFile.id}`, formData, {
			headers: { 'Content-Type': 'multipart/form-data' },
			onUploadProgress: function (progressEvent) {
				if (progressEvent.progress) {
					uploadFile.progress = progressEvent;
				}
			},
			cancelToken: new axios.CancelToken(c => uploadFile.cancel = c)
		});

		successFunc(data);
	} catch (e) {
		if (e instanceof AxiosError && !(e instanceof CanceledError)) {
			input.value.value = null;
			removeFile(uploadFile);
			showErrorToast(e, {}, t('failed_upload'));
		}
	}
}

async function startThreeStageUpload(uploadFile: UploadSimpleFile, successFunc: (file: MWSFile) => void) {
	if (!uploadFile.actualFile) {
		return;
	}

	try {
		const actualFile = uploadFile.actualFile;

		await editOrCreateFile(uploadFile);

		const data = await postRequest<PendingFileResponse>(`files/${uploadFile.id}/begin-pending`, {
			name: actualFile.name, // TODO: check
			size: actualFile.size,
			type: actualFile.name.split('.').slice(1).join('.')
		});

		await axios.put(data.url, actualFile, {
			headers: data.headers,
			onUploadProgress: function (progressEvent) {
				if (progressEvent.progress) {
					uploadFile.progress = progressEvent;
				}
			},
			cancelToken: new axios.CancelToken(c => uploadFile.cancel = c)
		});

		const fileData = await postRequest<MWSFile>(`pending-files/${data.id}/complete`);

		successFunc(fileData);
	} catch (e) {
		if (e instanceof AxiosError && !(e instanceof CanceledError)) {
			removeFile(uploadFile);
			showErrorToast(e, {}, t('failed_upload'));
		}
	}
}

function cancelFileUpload(file: UploadSimpleFile) {
	if (file.cancel) {
		file.cancel();
	}

	const f = uploadingFiles.value.find(f => f.id === file!.id);
	if (f) {
		remove(uploadingFiles.value, f);

		f.cancel = undefined;
		f.progress = undefined;
		f.actualFile = undefined;

		vm.value.unshift({ ...f });
	}
}

/**
 * Handles removing files
 */
async function removeFileDialog(file: UploadSimpleFile) {
	yesNoModal({
		title: t('are_you_sure'),
		desc: t('delete_file_desc'),
		yes: async () => await handleRemove(file)
	});
}

async function handleRemove(file: UploadSimpleFile) {
	if (file.cancel) {
		file.cancel('cancelled');
	} else if (file.id) {
		await deleteRequest(`files/${file.id}`);
	}

	removeFile(file);

	if (mod.value.download_id === file.id) {
		emit('setPrimaryDownload');
	}

	emit('updateHasDownload');

	if (mod.value.used_storage && file.id) {
		mod.value.used_storage -= file.size;
	}

	if (vm.value.length === 0) {
		page.value = 1;
		refresh();
	}
}

function openEditFile(file: UploadFile) {
	showEditFile.value = true;
	currentFileIndex.value = uploadingFiles.value.findIndex(f => f === file);
	currentFile.value = { ...file };

	canSubmitFile.value = true;

	changeFile.value = undefined;
}

async function editOrCreateFile(file: UploadSimpleFile) {
	let newFile: UploadSimpleFile;
	if (file.id) {
		newFile = await patchRequest(`files/${file.id}`, file);
	} else {
		file.name ??= file.actualFile?.name ?? 'Unknown File';
		newFile = await postRequest<MWSFile>(`mods/${mod.value.id}/files`, file);
	}

	for (const f of combinedFiles.value) {
		if (f === file || f.id === file?.id) {
			Object.assign(f, newFile);
		}
	}
}

async function saveEditFile() {
	canSubmitFile.value = false;
	const file: UploadFile | undefined = currentFile.value;
	if (!file) {
		return;
	}

	if (!changeFile.value) { // File wasn't changed, but let's allow changing some values
		if (paused.value) { // Mod wasn't uploaded yet
			Object.assign(uploadingFiles.value[currentFileIndex.value]!, file);
		} else {
			await editOrCreateFile(file);
		}
	} else {
		file.actualFile = changeFile.value;
		file.waiting = true;

		if (file.cancel) {
			file.cancel();
		}

		// Since the file is now uploading, we need to remove it from the files for 0 interfering
		const f = vm.value.find(f => f.id === file!.id);
		if (f) {
			remove(vm.value, f);
		}
		if (currentFileIndex.value !== -1) { // Change in-progress file
			Object.assign(uploadingFiles.value[currentFileIndex.value]!, f);
		} else {
			uploadingFiles.value.unshift(file);
		}

		uploadWaitingFiles();
	}

	showEditFile.value = false;
}

function createNewFile() {
	openEditFile({
		id: 0,
		user_id: user!.id,
		mod_id: mod.value.id,
		version_type: 'release',
		size: 0,
		name: '',
		desc: '',
		label: '',
		version: '',
		downloads: 0,
		file: '',
		type: '',
		display_order: 0,
		download_url: '',
		image_id: null,
		approved: true
	});
}
</script>
