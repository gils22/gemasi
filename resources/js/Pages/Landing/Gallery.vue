<script setup lang="ts">
import { computed } from "vue";
import { usePage } from "@inertiajs/vue3";
import LandingLayout from "@/Layouts/LandingLayout.vue";
import DomeGallery from "@/components/landing/DomeGallery.vue";

type GalleryItem = {
    id: number;
    name: string;
    preview_url: string;
};

const page = usePage<{
    galleryItems: GalleryItem[];
}>();

const galleryItems = computed(() => page.props.galleryItems ?? []);

const domeImages = computed(() =>
    galleryItems.value.map((item) => ({
        src: item.preview_url,
        alt: item.name,
    })),
);
</script>

<template>
    <LandingLayout>
        <section
            class="min-h-screen bg-gradient-to-b from-slate-50 via-white to-slate-100"
        >
            <div class="mx-auto w-full max-w-6xl px-6 py-16 mt-6">
                <div class="space-y-2 text-center">
                    <h1 class="text-3xl font-semibold text-slate-900">
                        Gallery GEMASI
                    </h1>

                    <p class="mx-auto max-w-2xl text-sm text-slate-600">
                        Dokumentasi kegiatan dan karya terbaik peserta GEMASI.
                    </p>
                </div>

                <div
                    v-if="!galleryItems.length"
                    class="mt-6 rounded-lg border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500"
                >
                    Belum ada dokumentasi yang tersedia.
                </div>

                <div v-else class="mt-6">
                    <div
                        class="h-[580px] w-full rounded-lg border border-slate-200"
                    >
                        <DomeGallery
                            :images="domeImages"
                            :grayscale="false"
                            overlay-blur-color="transparent"
                            image-border-radius="16px"
                            opened-image-border-radius="16px"
                        />
                    </div>
                </div>
            </div>
        </section>
    </LandingLayout>
</template>
