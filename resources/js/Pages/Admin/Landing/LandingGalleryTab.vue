<script setup lang="ts">
import { onBeforeUnmount, ref } from "vue";
import { router } from "@inertiajs/vue3";
import { GripVertical, Trash2 } from "lucide-vue-next";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from "@/components/ui/alert-dialog";
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";

type GalleryImage = {
    id?: number;
    name: string | null;
    url?: string;
    preview_url?: string;
    path?: string;
};

type LandingSettingForm = {
    gallery_items: GalleryImage[];
    gallery_files?: File[];
    gallery_remove_paths?: string[];
};

const props = defineProps<{
    form: LandingSettingForm;
}>();

const inputRef = ref<HTMLInputElement | null>(null);
const stagedFiles = ref<File[]>([]);
const stagedPreviews = ref<string[]>([]);
const draggingExistingIndex = ref<number | null>(null);
const imageToDelete = ref<GalleryImage | null>(null);
const deleteDialogOpen = ref(false);
const previewImage = ref<GalleryImage | null>(null);
const previewOpen = ref(false);

const revokeIfBlob = (value?: string | null) => {
    if (value && value.startsWith("blob:")) {
        URL.revokeObjectURL(value);
    }
};

const addFiles = (event: Event) => {
    const input = event.target as HTMLInputElement;
    const files = Array.from(input.files ?? []);
    if (!files.length) return;

    stagedPreviews.value.forEach((url) => revokeIfBlob(url));
    stagedFiles.value = files;
    stagedPreviews.value = files.map((file) => URL.createObjectURL(file));
    input.value = "";
};

const addStagedFiles = () => {
    if (!stagedFiles.value.length) return;

    props.form.gallery_files = [
        ...(props.form.gallery_files ?? []),
        ...stagedFiles.value,
    ];
    props.form.gallery_items = [
        ...props.form.gallery_items,
        ...stagedFiles.value.map((file, index) => ({
            name: file.name,
            url: stagedPreviews.value[index],
            preview_url: stagedPreviews.value[index],
        })),
    ];
    stagedFiles.value = [];
    stagedPreviews.value = [];
};

const removeStagedFile = (index: number) => {
    const preview = stagedPreviews.value[index];
    revokeIfBlob(preview);
    stagedFiles.value.splice(index, 1);
    stagedPreviews.value.splice(index, 1);
};

const removeExistingImage = (image: GalleryImage) => {
    if (!image.path) {
        const itemIndex = props.form.gallery_items.indexOf(image);
        const fileIndex = props.form.gallery_items
            .slice(0, itemIndex)
            .filter((item) => !item.path).length;

        revokeIfBlob(image.preview_url || image.url);
        props.form.gallery_items = props.form.gallery_items.filter(
            (item) => item !== image,
        );
        if (fileIndex >= 0) {
            props.form.gallery_files?.splice(fileIndex, 1);
        }
        return;
    }

    if (!image.id) return;

    imageToDelete.value = image;
    deleteDialogOpen.value = true;
};

const confirmDeleteImage = () => {
    if (!imageToDelete.value?.id) return;

    router.delete(`/admin/landing/gallery/${imageToDelete.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleteDialogOpen.value = false;
            imageToDelete.value = null;
        },
    });
};

const openPreview = (image: GalleryImage) => {
    previewImage.value = image;
    previewOpen.value = true;
};

const moveExistingImage = (fromIndex: number, toIndex: number) => {
    const items = props.form.gallery_items;
    if (toIndex < 0 || toIndex >= items.length || fromIndex === toIndex) return;

    const [moved] = items.splice(fromIndex, 1);
    items.splice(toIndex, 0, moved);
};

const onExistingDrop = (index: number) => {
    if (draggingExistingIndex.value === null) return;

    moveExistingImage(draggingExistingIndex.value, index);
    draggingExistingIndex.value = null;
};

onBeforeUnmount(() => {
    stagedPreviews.value.forEach((url) => revokeIfBlob(url));
    props.form.gallery_items.forEach((item) =>
        revokeIfBlob(item.preview_url || item.url),
    );
});
</script>

<template>
    <Card class="rounded-2xl border-slate-200">
        <CardHeader>
            <CardTitle>Gallery Landing</CardTitle>
        </CardHeader>
        <CardContent class="space-y-5">
            <p class="text-xs text-slate-500">
                Upload gambar dokumentasi dan karya terbaik untuk ditampilkan
                pada Gallery landing page.
            </p>
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-sm font-semibold text-slate-900">
                            Upload gambar gallery
                        </p>
                        <p class="mt-1 text-xs text-slate-600">
                            Gambar ini akan tampil pada menu gallery di landing
                            page.
                        </p>
                    </div>
                    <Button
                        type="button"
                        variant="outline"
                        @click="inputRef?.click()"
                    >
                        Upload Gambar
                    </Button>
                </div>

                <input
                    ref="inputRef"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    multiple
                    class="hidden"
                    @change="addFiles"
                />

                <div v-if="stagedFiles.length" class="mt-5 space-y-3">
                    <div class="flex items-center justify-between gap-3">
                        <p
                            class="text-xs font-semibold uppercase tracking-wide text-slate-400"
                        >
                            Preview gambar baru
                        </p>
                        <Button type="button" size="sm" @click="addStagedFiles">
                            Tambahkan
                        </Button>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        <div
                            v-for="(file, index) in stagedFiles"
                            :key="`${file.name}-${index}`"
                            class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50"
                        >
                            <img
                                :src="stagedPreviews[index]"
                                :alt="file.name"
                                class="h-40 w-full object-cover"
                            />
                            <div
                                class="flex items-center justify-between gap-2 p-3"
                            >
                                <p
                                    class="truncate text-xs font-medium text-slate-700"
                                >
                                    {{ file.name }}
                                </p>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    class="h-8 w-8 text-slate-500 hover:text-rose-600"
                                    @click="removeStagedFile(index)"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </Button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div>
                <p class="text-sm font-semibold text-slate-900">
                    Gambar tersimpan
                </p>

                <div
                    v-if="props.form.gallery_items.length"
                    class="mt-4 overflow-x-auto rounded-xl border border-slate-200"
                >
                    <table class="w-full min-w-[620px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="w-24 px-4 py-3">Preview</th>
                                <th class="px-4 py-3">Nama File</th>
                                <th class="w-32 px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            <tr
                                v-for="(image, index) in props.form.gallery_items"
                                :key="image.path || image.url"
                                class="hover:bg-slate-50"
                            >
                                <td class="px-4 py-3">
                                    <button
                                        type="button"
                                        class="block h-14 w-20 overflow-hidden rounded-md border border-slate-200 bg-slate-100"
                                        title="Lihat preview"
                                        @click="openPreview(image)"
                                    >
                                        <img
                                            :src="image.preview_url || image.url"
                                            :alt="image.name || 'Gallery'"
                                            class="h-full w-full object-cover"
                                        />
                                    </button>
                                </td>
                                <td class="max-w-0 px-4 py-3 font-medium text-slate-700">
                                    <span class="block truncate">{{ image.name || "Gallery image" }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-end gap-1">
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            class="h-8 w-8 cursor-grab text-slate-500 active:cursor-grabbing"
                                            title="Seret untuk mengubah urutan"
                                            draggable="true"
                                            @dragstart="draggingExistingIndex = index"
                                            @dragover.prevent
                                            @drop.prevent="onExistingDrop(index)"
                                            @dragend="draggingExistingIndex = null"
                                        >
                                            <GripVertical class="h-4 w-4" />
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            class="h-8 w-8 text-slate-500 hover:text-rose-600"
                                            @click="removeExistingImage(image)"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div
                    v-else
                    class="mt-4 rounded-xl border border-dashed border-slate-200 bg-white p-8 text-center text-sm text-slate-500"
                >
                    Belum ada gambar gallery.
                </div>
            </div>
        </CardContent>
        <Dialog v-model:open="previewOpen">
            <DialogContent class="max-w-3xl">
                <DialogHeader>
                    <DialogTitle>{{ previewImage?.name || "Preview gambar" }}</DialogTitle>
                </DialogHeader>
                <div class="flex max-h-[70vh] justify-center overflow-hidden rounded-lg bg-slate-100">
                    <img
                        v-if="previewImage"
                        :src="previewImage.preview_url || previewImage.url"
                        :alt="previewImage.name || 'Gallery'"
                        class="max-h-[70vh] w-auto max-w-full object-contain"
                    />
                </div>
            </DialogContent>
        </Dialog>
        <AlertDialog v-model:open="deleteDialogOpen">
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>Hapus Gambar Gallery?</AlertDialogTitle>
                    <AlertDialogDescription>
                        Gambar
                        <strong>{{ imageToDelete?.name || "ini" }}</strong>
                        akan dihapus permanen dari gallery.
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel>Batal</AlertDialogCancel>
                    <AlertDialogAction @click="confirmDeleteImage">
                        Hapus
                    </AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    </Card>
</template>
