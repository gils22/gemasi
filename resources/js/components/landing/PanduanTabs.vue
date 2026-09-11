<script setup lang="ts">
import { ref, computed, watch } from "vue";
import CategorySideTabs from "@/components/landing/CategorySideTabs.vue";
import Skeleton from "@/components/ui/skeleton/Skeleton.vue";
import {
    Accordion,
    AccordionContent,
    AccordionItem,
    AccordionTrigger,
} from "@/components/ui/accordion";
import { ArrowRight } from "lucide-vue-next";

type LandingKategori = {
    id: number;
    nama: string;
    slug?: string | null;
    deskripsi?: string | null;
    icon_url?: string | null;
    weights?: Array<{ label: string; point: number; description?: string }>;
};

type TemplateProposal = {
    nama?: string | null;
    url?: string | null;
} | null;

const props = defineProps<{
    categories?: LandingKategori[];
    ketentuan?: string[];
    panduanTahap2?: string | null;
    templateProposal?: TemplateProposal;
}>();

const topTabs = [
    { id: "persyaratan", label: "Ketentuan Umum" },
    { id: "kategori", label: "Kategori Lomba" },
    { id: "template", label: "Template Proposal" },
    { id: "penjurian", label: "Panduan Penjurian Tahap 2" },
];

const mappedCategories = computed(() => {
    const raw = props.categories ?? [];
    return raw.map((item) => {
        return {
            id: item.slug || String(item.id),
            name: item.nama,
            description: item.deskripsi ?? "",
            weights: item.weights ?? [],
            icon: item.icon_url ?? null,
            accent: "bg-slate-100 text-slate-600",
        };
    });
});

const buildPanduanPreviewUrl = (raw?: string | null) => {
    const trimmed = raw?.trim() ?? "";
    if (!trimmed) return "";

    try {
        const url = new URL(trimmed);
        const fileMatch = url.pathname.match(/\/file\/d\/([^/]+)/);
        const fileId = fileMatch?.[1] ?? url.searchParams.get("id");

        if (url.hostname === "drive.google.com" && fileId) {
            return `https://drive.google.com/file/d/${fileId}/preview`;
        }
    } catch {
        return trimmed;
    }

    return trimmed;
};

const panduanPreviewUrl = computed(() =>
    buildPanduanPreviewUrl(props.panduanTahap2),
);

const buildTemplatePreviewUrl = (raw?: string | null) => {
    const trimmed = raw?.trim() ?? "";
    if (!trimmed) return "";

    try {
        const url = new URL(trimmed);
        const fileMatch = url.pathname.match(/\/file\/d\/([^/]+)/);
        const fileId = fileMatch?.[1] ?? url.searchParams.get("id");

        if (url.hostname === "drive.google.com" && fileId) {
            return `https://drive.google.com/file/d/${fileId}/preview`;
        }

        if (url.hostname === "docs.google.com") {
            return trimmed.replace(/\/edit(?:\?.*)?$/, "/preview");
        }
    } catch {
        return trimmed;
    }

    return trimmed;
};

const templatePreviewUrl = computed(() =>
    buildTemplatePreviewUrl(props.templateProposal?.url),
);

const activeTab = ref(topTabs[0].id);
const isTabLoading = ref(false);
let tabLoadingTimer: ReturnType<typeof setTimeout> | null = null;
const activeIndex = ref(0);
const activeId = ref("");
const activeCategory = computed(
    () => mappedCategories.value[activeIndex.value],
);
const ketentuanUmum = computed(() => props.ketentuan ?? []);

const selectTab = (tabId: string) => {
    if (tabId === activeTab.value) return;

    if (tabLoadingTimer) clearTimeout(tabLoadingTimer);
    activeTab.value = tabId;
    isTabLoading.value = true;
    tabLoadingTimer = setTimeout(() => {
        isTabLoading.value = false;
        tabLoadingTimer = null;
    }, 280);
};

watch(
    mappedCategories,
    (items) => {
        if (!items.length) return;
        if (!activeId.value) {
            activeId.value = String(items[0].id);
            activeIndex.value = 0;
            return;
        }
        const idx = items.findIndex(
            (item) => String(item.id) === activeId.value,
        );
        activeIndex.value = idx >= 0 ? idx : 0;
    },
    { immediate: true },
);

watch(activeId, (val) => {
    const idx = mappedCategories.value.findIndex(
        (item) => String(item.id) === val,
    );
    if (idx >= 0) activeIndex.value = idx;
});

watch(activeIndex, (val) => {
    const item = mappedCategories.value[val];
    if (item) activeId.value = String(item.id);
});
</script>

<template>
    <div class="mt-6">
        <div
            class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center"
        >
            <button
                v-for="tab in topTabs"
                :key="tab.id"
                type="button"
                @click="selectTab(tab.id)"
                class="w-full rounded-full border px-4 py-2 text-sm font-semibold transition sm:w-auto"
                :class="
                    activeTab === tab.id
                        ? 'border-indigo-200 bg-indigo-50 text-indigo-700'
                        : 'border-slate-200 bg-white/70 text-slate-600 hover:border-slate-300'
                "
            >
                {{ tab.label }}
            </button>
        </div>

        <div v-if="isTabLoading" class="mt-6 space-y-4">
            <Skeleton class="h-24 w-full rounded-2xl shadow-none" />
            <Skeleton class="h-48 w-full rounded-2xl shadow-none" />
        </div>

        <div
            v-else-if="activeTab === 'kategori'"
            class="mt-6 grid gap-6 lg:grid-cols-[260px_1fr] lg:items-start"
        >
            <CategorySideTabs v-model="activeId" :items="mappedCategories" />

            <Transition name="fade-slide" mode="out-in">
                <div :key="activeCategory?.id" class="space-y-4">
                    <div
                        class="rounded-lg border border-slate-200 bg-white/80 p-4 sm:p-5"
                    >
                        <h3 class="text-base font-semibold text-slate-900">
                            Deskripsi
                        </h3>
                        <p class="mt-2 text-sm text-slate-600">
                            {{ activeCategory?.description || "-" }}
                        </p>
                    </div>

                    <div
                        class="rounded-lg border border-slate-200 bg-white/80 p-4 sm:p-5"
                    >
                        <div class="flex items-center justify-between">
                            <h3 class="text-base font-semibold text-slate-900">
                                Bobot Penilaian
                            </h3>
                            <span class="text-xs font-semibold text-slate-500">
                                Poin
                            </span>
                        </div>
                        <div class="mt-4 space-y-2 text-sm text-slate-700">
                            <Accordion type="multiple" class="space-y-2">
                                <AccordionItem
                                    v-for="(
                                        row, idx
                                    ) in activeCategory?.weights ?? []"
                                    :key="`${activeCategory?.id}-weight-${idx}`"
                                    :value="`${activeCategory?.id}-weight-${idx}`"
                                    class="rounded-lg border border-slate-200 bg-white/70 px-3 sm:px-4 last:border-b"
                                >
                                    <AccordionTrigger
                                        class="py-3 no-underline hover:no-underline"
                                    >
                                        <div
                                            class="flex w-full items-center justify-between gap-3 text-left"
                                        >
                                            <span class="capitalize">
                                                {{ row.label }}
                                            </span>
                                            <span
                                                class="font-semibold text-slate-900"
                                            >
                                                {{ row.point }}
                                            </span>
                                        </div>
                                    </AccordionTrigger>
                                    <AccordionContent class="pb-3">
                                        <p
                                            class="text-xs leading-relaxed text-slate-500"
                                        >
                                            {{ row.description }}
                                        </p>
                                    </AccordionContent>
                                </AccordionItem>
                            </Accordion>
                            <p
                                v-if="!(activeCategory?.weights ?? []).length"
                                class="text-xs text-slate-500"
                            >
                                Bobot penilaian belum tersedia.
                            </p>
                        </div>
                    </div>
                </div>
            </Transition>
        </div>

        <div v-else-if="activeTab === 'persyaratan'" class="mt-6">
            <div
                class="rounded-lg border border-slate-200 bg-white/80 p-5 sm:p-6"
            >
                <h3 class="text-base font-semibold text-slate-900">
                    Ketentuan Umum
                </h3>
                <ul class="mt-3 space-y-2 text-sm text-slate-600">
                    <li
                        v-for="(item, idx) in ketentuanUmum"
                        :key="`syarat-${idx}`"
                        class="flex items-start gap-3"
                    >
                        <span class="mt-1 h-2 w-2 rounded-full bg-primary" />
                        <span>{{ item }}</span>
                    </li>
                </ul>
                <p
                    v-if="ketentuanUmum.length === 0"
                    class="mt-3 text-sm text-slate-500"
                >
                    Ketentuan umum belum tersedia.
                </p>
            </div>
        </div>

        <div v-else-if="activeTab === 'penjurian'" class="mt-6">
            <div
                class="rounded-lg border border-slate-200 bg-white/80 p-5 sm:p-6"
            >
                <div
                    class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between"
                >
                    <div>
                        <h3 class="text-base font-semibold text-slate-900">
                            Panduan Penjurian Tahap 2
                        </h3>
                        <p class="mt-2 text-sm text-slate-600">
                            Lihat panduan penjurian langsung dari halaman ini.
                        </p>
                    </div>
                    <a
                        v-if="panduanTahap2"
                        :href="panduanTahap2"
                        class="group inline-flex shrink-0 items-center gap-2 rounded-full border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:border-slate-300 hover:text-slate-900"
                    >
                        Buka Panduan Penjurian Tahap 2
                        <ArrowRight
                            class="h-4 w-4 text-slate-700 -rotate-45 transition-transform duration-200 group-hover:rotate-0 group-hover:text-slate-900"
                        />
                    </a>
                </div>

                <div
                    v-if="panduanTahap2"
                    class="mt-5 overflow-hidden rounded-lg border border-slate-200 bg-slate-100"
                >
                    <iframe
                        :src="panduanPreviewUrl"
                        title="Preview Panduan Penjurian Tahap 2"
                        class="h-[70vh] min-h-[520px] w-full"
                        loading="lazy"
                    />
                </div>
                <p
                    v-else
                    class="mt-5 rounded-lg bg-slate-50 p-4 text-sm text-slate-500"
                >
                    Panduan penjurian tahap 2 belum tersedia.
                </p>
            </div>
        </div>

        <div v-else-if="activeTab === 'template'" class="mt-6">
            <div
                class="rounded-lg border border-slate-200 bg-white/80 p-5 sm:p-6"
            >
                <div class="flex items-center justify-between gap-3">
                    <h3 class="text-base font-semibold text-slate-900">
                        Template Proposal
                    </h3>
                    <a
                        v-if="templateProposal?.url"
                            :href="templateProposal.url"
                            class="group inline-flex shrink-0 items-center gap-2 rounded-full border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:border-slate-300 hover:text-slate-900"
                    >
                        Buka Template
                        <ArrowRight
                            class="h-4 w-4 text-slate-700 -rotate-45 transition-transform duration-200 group-hover:rotate-0 group-hover:text-slate-900"
                        />
                    </a>
                </div>
                <p class="mt-2 text-sm text-slate-600">
                    Unduh template proposal untuk mengirimkan karya.
                </p>
                <div v-if="templateProposal?.url" class="mt-5">
                    <p class="mb-3 text-sm text-slate-600">
                        <span class="font-semibold text-slate-900"
                            >Nama File:</span
                        >
                        {{ templateProposal?.nama || "Template Proposal" }}
                    </p>
                    <div
                        class="overflow-hidden rounded-lg border border-slate-200 bg-slate-100"
                    >
                        <iframe
                            :src="templatePreviewUrl"
                            title="Preview Template Proposal"
                            class="h-[70vh] min-h-[520px] w-full"
                            loading="lazy"
                        />
                    </div>
                </div>
                <p v-else class="mt-4 text-sm text-slate-500">
                    Template proposal belum tersedia.
                </p>
            </div>
        </div>

        <div v-else class="mt-6" />
    </div>
</template>

<style scoped>
.fade-slide-enter-active,
.fade-slide-leave-active {
    transition:
        opacity 220ms ease,
        transform 220ms ease;
}
.fade-slide-enter-from,
.fade-slide-leave-to {
    opacity: 0;
    transform: translateY(6px);
}
</style>
