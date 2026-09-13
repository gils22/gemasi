<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from "vue";
import { ArrowRight, Layers } from "lucide-vue-next";
import GlareHover from "@/components/GlareHover/GlareHover.vue";
import InteractiveGridPattern from "@/components/ui/interactive-grid-pattern/InteractiveGridPattern.vue";

type LandingPayload = {
    hero_badge: string | null;
    hero_title: string | null;
    hero_subtitle: string | null;
    about_text: string | null;
    cta_badge: string | null;
    cta_label: string | null;
    cta_url: string | null;
};

type LandingCategory = {
    id: number;
    nama: string;
    icon_url?: string | null;
};

const props = defineProps<{
    landing?: LandingPayload | null;
    categories?: LandingCategory[];
}>();

let typingTimer: number | undefined;
let typingPauseTimer: number | undefined;
let hasDispatched = false;

const fallbackDescription =
    "Gelar Karya Mahasiswa Sistem Informasi (GEMASI) adalah ajang kompetisi yang mewadahi karya inovatif mahasiswa dari hasil final project mata kuliah. GEMASI membangun atmosfer kompetisi yang mendorong kreativitas, inovasi, serta membuka peluang jejaring untuk berkembang ke tingkat nasional dan internasional.";
const fullDescription = computed(
    () => props.landing?.about_text ?? fallbackDescription,
);
const categoryItems = computed(() => props.categories ?? []);
const typedDescription = ref("");
const categoryPositions = ref([
    { left: "3%", top: "24%" },
    { left: "10%", top: "62%" },
    { left: "21%", top: "8%" },
    { left: "18%", top: "78%" },
    { left: "79%", top: "8%" },
    { left: "89%", top: "27%" },
    { left: "84%", top: "67%" },
    { left: "70%", top: "78%" },
]);
const categoryCloudRef = ref<HTMLElement | null>(null);
const draggingCategory = ref<number | null>(null);

const categoryStyle = (index: number) => {
    const position =
        categoryPositions.value[index % categoryPositions.value.length];

    return {
        left: position.left,
        top: position.top,
        animationDelay: `${(index % categoryPositions.value.length) * 180}ms`,
        animationPlayState:
            draggingCategory.value === index ? "paused" : "running",
    };
};

const updateCategoryPosition = (event: PointerEvent) => {
    if (draggingCategory.value === null || !categoryCloudRef.value) return;

    const bounds = categoryCloudRef.value.getBoundingClientRect();
    const left = Math.min(
        96,
        Math.max(2, ((event.clientX - bounds.left) / bounds.width) * 100),
    );
    const top = Math.min(
        88,
        Math.max(4, ((event.clientY - bounds.top) / bounds.height) * 100),
    );

    categoryPositions.value[draggingCategory.value] = {
        left: `${left}%`,
        top: `${top}%`,
    };
};

const startCategoryDrag = (index: number, event: PointerEvent) => {
    if (event.pointerType === "mouse" && event.button !== 0) return;

    draggingCategory.value = index;
    (event.currentTarget as HTMLElement).setPointerCapture?.(event.pointerId);
    event.preventDefault();
};

const stopCategoryDrag = () => {
    draggingCategory.value = null;
};

const startTyping = () => {
    let index = 0;
    typedDescription.value = "";
    typingTimer = window.setInterval(() => {
        typedDescription.value = fullDescription.value.slice(0, index + 1);
        index += 1;
        if (index >= fullDescription.value.length) {
            window.clearInterval(typingTimer);
            if (!hasDispatched) {
                hasDispatched = true;
                window.dispatchEvent(new Event("gemasi:hero-typing-done"));
            }
            typingPauseTimer = window.setTimeout(() => {
                startTyping();
            }, 5000);
        }
    }, 18);
};

onMounted(() => {
    startTyping();
});

onUnmounted(() => {
    if (typingTimer) {
        window.clearInterval(typingTimer);
    }
    if (typingPauseTimer) {
        window.clearTimeout(typingPauseTimer);
    }
});
</script>

<template>
    <section
        id="tentang"
        data-reveal
        class="reveal--hero relative overflow-hidden bg-gradient-to-b from-[#DFF1FF] via-[#F7FCFF] to-white"
    >
        <InteractiveGridPattern
            :squares="[26, 18]"
            :width="48"
            :height="48"
            class-name="absolute inset-0 z-0 opacity-70 [mask-image:radial-gradient(ellipse_at_center,rgba(0,0,0,0.65),transparent_70%)]"
            squares-class-name="stroke-[#DCCBFA]/70"
        />
        <div
            class="relative z-10 mx-auto w-full max-w-5xl px-6 pt-28 pb-8 text-center sm:pb-12"
        >
            <div
                class="hero-blur delay-1 mx-auto inline-flex items-center gap-2 rounded-full border border-white/40 bg-white/50 px-4 py-1 text-[11px] sm:text-xs font-semibold uppercase tracking-widest text-slate-600 backdrop-blur"
            >
                {{ props.landing?.hero_badge ?? "GEMASI 2026" }}
            </div>

            <h1
                class="hero-blur delay-2 mt-4 text-3xl sm:text-4xl md:text-5xl font-semibold leading-tight text-slate-900"
            >
                {{ props.landing?.hero_title ?? "Beyond Innovation" }}
            </h1>
            <p
                class="hero-blur delay-3 font-semibold mt-3 text-base sm:text-lg text-slate-600"
            >
                {{
                    props.landing?.hero_subtitle ??
                    "Gelar Karya Mahasiswa Sistem Informasi Universitas Amikom Yogyakarta"
                }}
            </p>

            <div
                class="mx-auto mt-6 max-w-3xl rounded-3xl bg-white/70 p-3 sm:p-4 shadow-[inset_0_12px_30px_rgba(148,163,184,0.22)]"
            >
                <div
                    class="h-[240px] sm:min-h-[200px] rounded-2xl border border-white/60 bg-white/70 p-4 sm:p-6 text-left text-sm sm:text-base text-slate-500 shadow-sm backdrop-blur"
                >
                    <p class="leading-relaxed">
                        {{ typedDescription }}
                        <span class="inline-block w-2 animate-pulse">|</span>
                    </p>
                </div>
            </div>

            <div class="mt-8 flex flex-wrap justify-center gap-3">
                <GlareHover
                    width="auto"
                    height="auto"
                    background="transparent"
                    borderColor="transparent"
                    borderRadius="9999px"
                    className="border-transparent"
                >
                    <a
                        :href="props.landing?.cta_url ?? '/login'"
                        class="group inline-flex items-center gap-3 rounded-xl border border-slate-950 bg-slate-950 px-4 py-2 text-sm font-semibold !text-white shadow-sm transition duration-200 hover:bg-slate-800 active:bg-slate-900 sm:px-5 sm:py-2.5"
                    >
                        <span class="hidden text-white sm:inline">{{
                            props.landing?.cta_badge ??
                            "GEMASI 2026 • Beyond Innovation"
                        }}</span>
                        <span class="hidden h-4 w-px bg-white/25 sm:inline" />
                        <span
                            class="inline-flex items-center gap-1 !text-white group"
                        >
                            {{ props.landing?.cta_label ?? "Daftar Sekarang" }}
                            <ArrowRight
                                class="h-5 w-5 -rotate-45 transition-transform duration-200 group-hover:rotate-0 mt-1"
                            />
                        </span>
                    </a>
                </GlareHover>
            </div>

            <div
                v-if="categoryItems.length"
                class="mx-auto mt-12 max-w-4xl"
                aria-label="Kategori GEMASI"
            >
                <div
                    ref="categoryCloudRef"
                    class="category-cloud pointer-events-none absolute left-1/2 top-[175px] z-20 hidden h-[360px] w-[min(100vw-2rem,1440px)] -translate-x-1/2 sm:block"
                    @pointermove="updateCategoryPosition"
                    @pointerup="stopCategoryDrag"
                    @pointercancel="stopCategoryDrag"
                >
                    <div
                        v-for="(category, index) in categoryItems"
                        :key="category.id"
                        :style="categoryStyle(index)"
                        class="category-float pointer-events-auto group absolute z-20 cursor-grab touch-none active:cursor-grabbing"
                        :class="{
                            'is-dragging z-30 cursor-grabbing':
                                draggingCategory === index,
                        }"
                        @pointerdown="startCategoryDrag(index, $event)"
                    >
                        <div
                            tabindex="0"
                            :aria-label="category.nama"
                            class="relative flex h-12 w-12 items-center justify-center rounded-lg bg-white/75 p-3 shadow-[0_12px_30px_rgba(0,0,0,0.08)] backdrop-blur transition duration-300 ease-out hover:scale-110 hover:border-gray/40 hover:bg-white hover:shadow-[0_12px_30px_rgba(0,0,0,0.08)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 sm:h-16 sm:w-16"
                        >
                            <img
                                v-if="category.icon_url"
                                :src="category.icon_url"
                                :alt="category.nama"
                                class="h-full w-full object-contain transition duration-300 group-hover:scale-110"
                            />
                            <Layers
                                v-else
                                class="h-8 w-8 text-primary transition duration-300 group-hover:scale-110"
                                aria-hidden="true"
                            />
                        </div>
                        <span
                            class="pointer-events-none absolute inset-x-1/2 top-full z-20 mt-2 w-max max-w-[calc(100%+3rem)] -translate-x-1/2 rounded-full bg-slate-900 px-3 py-1.5 text-[11px] font-semibold text-white opacity-0 shadow-lg transition duration-200 group-hover:opacity-100 group-focus-within:opacity-100"
                        >
                            {{ category.nama }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
.category-float {
    animation: category-float 4.8s ease-in-out infinite;
}

@keyframes category-float {
    0%,
    100% {
        transform: translate3d(0, 0, 0) rotate(-2deg);
    }
    50% {
        transform: translate3d(0, -10px, 0) rotate(2deg);
    }
}

@media (max-width: 640px) {
    .category-cloud {
        transform: scale(0.9);
    }
}

@media (prefers-reduced-motion: reduce) {
    .category-float {
        animation: none;
    }
}
</style>
