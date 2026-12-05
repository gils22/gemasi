<script setup lang="ts">
import { computed, onMounted, ref, watch } from "vue";
import { router, usePage } from "@inertiajs/vue3";
import { toast } from "vue-sonner";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import { Button } from "@/components/ui/button";
import { Badge } from "@/components/ui/badge";
import { Avatar, AvatarFallback, AvatarImage } from "@/components/ui/avatar";
import { Input } from "@/components/ui/input";
import { Spinner } from "@/components/ui/spinner";
import {
    ArrowLeft,
    CheckCircle2,
    Plus,
    RotateCcw,
    SquarePen,
    Trash2,
} from "lucide-vue-next";
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";
import type { PageProps } from "@/types/inertia";

type Submission = {
    id: number;
    nama_karya: string;
    nama_kategori: string;
    status: "draft" | "submitted";
    is_lolos_nominasi: boolean;
    submitted_at: string | null;
    updated_at: string | null;
    wa_ketua: string | null;
    dosen_pembimbing: {
        nik?: string;
        nama?: string;
        email?: string;
        bidang?: string;
    };
    proposal_path: string | null;
    link_tambahan: Array<{ label?: string; url?: string }>;
    nilai_tahap_1: number | null;
    catatan_tahap_1: string | null;
    anggota_tim: Array<{
        nama?: string;
        nim?: string;
        email?: string;
        peran?: string;
    }>;
    peserta: {
        id: number | null;
        name: string | null;
        email: string | null;
        avatar: string | null;
    };
};

const page = usePage<
    PageProps & {
        submission: Submission;
        juriTahap1?: string[];
        gemasiAktifLabel: string;
        bolehKelola: boolean;
        bolehNilaiTahap1?: boolean;
        bolehLoloskanNominasi?: boolean;
        penjurianTerkunci?: boolean;
        penjurianLockMessage?: string | null;
        stageOptions?: Array<{ value: "tahap_1" | "tahap_2"; label: string }>;
    }
>();
const submission = computed(() => page.props.submission);
const juriTahap1 = computed(() => page.props.juriTahap1 ?? []);
const bolehKelola = computed(() => page.props.bolehKelola === true);
const bolehNilaiTahap1 = computed(
    () => page.props.bolehNilaiTahap1 === true || bolehKelola.value,
);
const bolehLoloskanNominasi = computed(
    () => page.props.bolehLoloskanNominasi === true || bolehKelola.value,
);
const tabAktif = ref<"ringkasan" | "tim">("ringkasan");
const daftarTab = ["ringkasan", "tim"] as const;
const tabStorageKey = computed(
    () => `submission-detail-tab:${submission.value.id}`,
);

const role = computed(() => page.props.auth?.role ?? "admin");
const isPrivileged = computed(() => role.value === "admin");
const routePrefix = computed(() =>
    role.value === "juri" ? "/juri" : "/admin",
);
const stageOptions = computed(() => page.props.stageOptions ?? []);
const nilaiTahap1 = ref<number | null>(null);
const catatanTahap1 = ref("");
const isSavingNilai = ref(false);
const openEditTim = ref(false);
const isSavingTim = ref(false);
const draftAnggota = ref<
    Array<{ nim: string; nama: string; email: string; peran: string }>
>([]);

const resetDraftAnggota = () => {
    const current = submission.value?.anggota_tim ?? [];
    draftAnggota.value = current.map((item) => ({
        nim: item.nim ?? "",
        nama: item.nama ?? "",
        email: item.email ?? "",
        peran: item.peran ?? "anggota",
    }));
};
const backToList = () => {
    const params = new URLSearchParams(window.location.search);
    const from = params.get("from");
    if (role.value === "juri" && stageOptions.value.length > 1) {
        router.get(`${routePrefix.value}/penjurian/nominasi`, {
            stage: "tahap_1",
        });
        return;
    }
    if (from === "nominasi") {
        router.get(`${routePrefix.value}/submission/nominasi`);
        return;
    }

    router.get(`${routePrefix.value}/submission/karya`);
};

const nominasiButtonLabel = computed(() =>
    submission.value.is_lolos_nominasi
        ? "Batalkan Nominasi"
        : "Loloskan Nominasi",
);

const nominasiButtonIcon = computed(() =>
    submission.value.is_lolos_nominasi ? RotateCcw : CheckCircle2,
);

const toggleNominasi = () => {
    if (!bolehLoloskanNominasi.value) return;
    const akanDibatalkan = submission.value.is_lolos_nominasi;
    if (!akanDibatalkan && submission.value.status !== "submitted") {
        toast.error("Hanya submission lengkap yang bisa diloloskan.");
        return;
    }
    if (!akanDibatalkan && submission.value.nilai_tahap_1 === null) {
        toast.error("Nilai tahap 1 belum diisi.");
        return;
    }

    const endpoint = akanDibatalkan
        ? `${routePrefix.value}/submission/${submission.value.id}/batalkan-nominasi`
        : `${routePrefix.value}/submission/${submission.value.id}/lolos-nominasi`;

    router.patch(
        endpoint,
        {},
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                toast.success(
                    akanDibatalkan
                        ? "Nominasi dibatalkan."
                        : "Karya berhasil diloloskan ke nominasi.",
                );
            },
            onError: () => {
                toast.error("Gagal memperbarui status nominasi.");
            },
        },
    );
};

onMounted(() => {
    const params = new URLSearchParams(window.location.search);
    const tab = params.get("tab");
    const savedTab = window.localStorage.getItem(tabStorageKey.value);
    if (savedTab && (daftarTab as readonly string[]).includes(savedTab)) {
        tabAktif.value = savedTab as typeof tabAktif.value;
        return;
    }
    if (tab && (daftarTab as readonly string[]).includes(tab)) {
        tabAktif.value = tab as typeof tabAktif.value;
    }
});

watch(tabAktif, (val) => {
    const url = new URL(window.location.href);
    url.searchParams.set("tab", val);
    window.history.replaceState({}, "", url.toString());
    window.localStorage.setItem(tabStorageKey.value, val);
});

watch(
    submission,
    (val) => {
        nilaiTahap1.value = val?.nilai_tahap_1 ?? null;
        catatanTahap1.value = val?.catatan_tahap_1 ?? "";
    },
    { immediate: true },
);

watch(openEditTim, (val) => {
    if (val) {
        resetDraftAnggota();
    }
});

const simpanNilaiTahap1 = () => {
    if (!bolehNilaiTahap1.value) return;
    if (
        nilaiTahap1.value === null ||
        nilaiTahap1.value === undefined ||
        nilaiTahap1.value === "" ||
        Number.isNaN(Number(nilaiTahap1.value))
    ) {
        toast.error("Nilai tahap 1 wajib diisi.");
        return;
    }
    if (Number(nilaiTahap1.value) < 0 || Number(nilaiTahap1.value) > 100) {
        toast.error("Nilai tahap 1 harus di antara 0 sampai 100.");
        return;
    }
    isSavingNilai.value = true;
    router.patch(
        `${routePrefix.value}/submission/${submission.value.id}/nilai-tahap-1`,
        {
            nilai_tahap_1: nilaiTahap1.value,
            catatan_tahap_1: catatanTahap1.value?.trim() || null,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                toast.success("Nilai tahap 1 tersimpan.");
                backToList();
            },
            onError: () => {
                toast.error("Gagal menyimpan nilai tahap 1.");
            },
            onFinish: () => {
                isSavingNilai.value = false;
            },
        },
    );
};

const tambahAnggota = () => {
    if (draftAnggota.value.length >= 6) return;
    draftAnggota.value.push({
        nim: "",
        nama: "",
        email: "",
        peran: "anggota",
    });
};

const hapusAnggota = (index: number) => {
    if (draftAnggota.value.length <= 1) return;
    draftAnggota.value.splice(index, 1);
};

const simpanAnggota = () => {
    if (!bolehKelola.value) return;
    isSavingTim.value = true;
    router.patch(
        `${routePrefix.value}/submission/${submission.value.id}/anggota-tim`,
        {
            anggota_tim: draftAnggota.value,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                toast.success("Anggota tim berhasil diperbarui.");
                openEditTim.value = false;
            },
            onError: () => {
                toast.error("Gagal memperbarui anggota tim.");
            },
            onFinish: () => {
                isSavingTim.value = false;
            },
        },
    );
};

defineOptions({
    layout: (h, page) =>
        h(DashboardLayout, { title: "Detail Submission" }, () => page),
});
</script>

<template>
    <div class="space-y-4">
        <div class="rounded-xl border bg-white p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-2">
                    <Button variant="outline" size="sm" @click="backToList">
                        <ArrowLeft class="h-4 w-4" />
                    </Button>
                    <Badge variant="secondary">{{
                        page.props.gemasiAktifLabel
                    }}</Badge>
                </div>
                <Button
                    v-if="bolehLoloskanNominasi"
                    variant="outline"
                    size="sm"
                    :class="
                        submission.is_lolos_nominasi
                            ? 'border-amber-200 bg-amber-50 text-amber-700 hover:bg-amber-100'
                            : 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100'
                    "
                    :disabled="
                        !submission.is_lolos_nominasi &&
                        (submission.status !== 'submitted' ||
                            submission.nilai_tahap_1 === null)
                    "
                    @click="toggleNominasi"
                >
                    <component :is="nominasiButtonIcon" class="h-4 w-4" />
                    {{ nominasiButtonLabel }}
                </Button>
            </div>
            <div class="mt-3 flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <h1 class="text-xl font-semibold text-slate-900">
                        {{ submission.nama_karya }}
                    </h1>
                    <p class="text-sm text-slate-500">
                        {{ submission.nama_kategori }}
                    </p>
                </div>
                <div class="flex shrink-0 flex-wrap justify-end gap-1.5">
                    <Badge
                        v-for="(nama, index) in juriTahap1"
                        :key="`${nama}-${index}`"
                        class="gap-1.5 border border-indigo-200 bg-indigo-50 text-indigo-700 hover:bg-indigo-100"
                    >
                        <span class="h-1.5 w-1.5 rounded-full bg-amber-400" />
                        {{ nama }}
                    </Badge>
                    <Badge
                        v-if="!juriTahap1.length"
                        class="border border-slate-200 bg-slate-50 text-slate-500"
                    >
                        Juri belum ditugaskan
                    </Badge>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap gap-2">
            <button
                type="button"
                class="rounded-lg border px-3 py-2 text-sm font-medium transition-all duration-200"
                :class="
                    tabAktif === 'ringkasan'
                        ? 'border-indigo-200 bg-indigo-50 text-indigo-700 shadow-sm'
                        : 'border-slate-200 bg-white text-slate-600'
                "
                @click="tabAktif = 'ringkasan'"
            >
                Ringkasan
            </button>
            <button
                type="button"
                class="rounded-lg border px-3 py-2 text-sm font-medium transition-all duration-200"
                :class="
                    tabAktif === 'tim'
                        ? 'border-indigo-200 bg-indigo-50 text-indigo-700 shadow-sm'
                        : 'border-slate-200 bg-white text-slate-600'
                "
                @click="tabAktif = 'tim'"
            >
                Tim
            </button>
        </div>

        <div v-if="tabAktif === 'ringkasan'" class="grid gap-3 md:grid-cols-2">
            <div class="rounded-lg border bg-white p-4">
                <p class="text-xs text-slate-500">Peserta</p>
                <div class="mt-2 flex items-center gap-3">
                    <Avatar class="h-9 w-9">
                        <AvatarImage
                            :src="
                                submission.peserta.avatar ??
                                `https://ui-avatars.com/api/?name=${encodeURIComponent(submission.peserta.name ?? 'P')}&background=2563eb&color=fff`
                            "
                        />
                        <AvatarFallback>{{
                            (submission.peserta.name ?? "P")
                                .charAt(0)
                                .toUpperCase()
                        }}</AvatarFallback>
                    </Avatar>
                    <div>
                        <p class="text-sm font-semibold text-slate-900">
                            {{ submission.peserta.name ?? "-" }}
                        </p>
                        <p class="text-xs text-slate-500">
                            {{ submission.peserta.email ?? "-" }}
                        </p>
                    </div>
                </div>
            </div>
            <div class="rounded-lg border bg-white p-4 space-y-1">
                <p class="text-xs text-slate-500">Info Pengiriman</p>
                <p class="text-sm text-slate-800">
                    WA Ketua: {{ submission.wa_ketua ?? "-" }}
                </p>
                <p class="text-sm text-slate-800">
                    Dikirim: {{ submission.submitted_at ?? "-" }}
                </p>
                <p class="text-sm text-slate-800">
                    Update: {{ submission.updated_at ?? "-" }}
                </p>
            </div>
            <div class="rounded-lg border bg-white p-4 md:col-span-2 space-y-3">
                <p class="text-xs text-slate-500">Link Karya</p>
                <div class="grid gap-3 md:grid-cols-2">
                    <div
                        class="rounded-md border border-slate-100 bg-slate-50 p-3"
                    >
                        <p class="text-xs text-slate-500">Proposal</p>
                        <a
                            v-if="submission.proposal_path"
                            :href="submission.proposal_path"
                            target="_blank"
                            class="break-all text-sm font-medium text-blue-600 hover:underline"
                        >
                            {{ submission.proposal_path }}
                        </a>
                        <p v-else class="text-sm text-slate-500">-</p>
                    </div>
                    <div
                        class="rounded-md border border-slate-100 bg-slate-50 p-3"
                    >
                        <p class="text-xs text-slate-500">Link Lampiran</p>
                        <div
                            v-if="submission.link_tambahan?.length"
                            class="space-y-2"
                        >
                            <template
                                v-for="(item, idx) in submission.link_tambahan"
                                :key="idx"
                            >
                                <a
                                    v-if="item.url"
                                    :href="item.url"
                                    target="_blank"
                                    class="block break-all text-sm font-medium text-blue-600 hover:underline"
                                >
                                    {{ item.label || item.url }}
                                </a>
                            </template>
                        </div>
                        <p v-else class="text-sm text-slate-500">-</p>
                    </div>
                </div>
            </div>

            <div
                v-if="bolehNilaiTahap1"
                class="rounded-lg border bg-white p-4 md:col-span-2 space-y-3"
            >
                <div class="flex items-center justify-between">
                    <p class="text-sm font-semibold text-slate-800">
                        Penilaian Tahap 1
                    </p>
                    <Badge variant="secondary"> 0 - 100 </Badge>
                </div>
                <div class="grid gap-3 md:grid-cols-3">
                    <div class="md:col-span-1">
                        <label class="text-xs text-slate-500"> Nilai </label>
                        <Input
                            v-model.number="nilaiTahap1"
                            type="number"
                            min="0"
                            max="100"
                            placeholder="0 - 100"
                            required
                        />
                    </div>
                    <div class="md:col-span-2">
                        <label class="text-xs text-slate-500">
                            Catatan (opsional)
                        </label>
                        <textarea
                            v-model="catatanTahap1"
                            rows="3"
                            class="w-full rounded-md border border-input bg-white px-3 py-2 text-sm"
                            placeholder="Catatan penilaian tahap 1"
                        />
                    </div>
                </div>
                <div class="flex justify-end">
                    <Button
                        type="button"
                        :disabled="isSavingNilai"
                        @click="simpanNilaiTahap1"
                    >
                        <Spinner v-if="isSavingNilai" class="h-4 w-4" />
                        <span v-else>Simpan Nilai</span>
                    </Button>
                </div>
            </div>
        </div>

        <div v-else-if="tabAktif === 'tim'" class="space-y-3">
            <div class="rounded-lg border bg-white p-4 space-y-2">
                <p class="text-xs">Dosen Pembimbing</p>
                <div
                    class="grid grid-cols-1 md:grid-cols-[1.2fr_1.5fr_2fr_1fr] gap-2"
                >
                    <div class="space-y-1">
                        <label class="text-[11px]">NIK</label>
                        <Input
                            :model-value="
                                submission.dosen_pembimbing?.nik || '-'
                            "
                            disabled
                            class="text-black w-full"
                        />
                    </div>
                    <div class="space-y-1">
                        <label class="text-[11px]">Nama</label>
                        <Input
                            :model-value="
                                submission.dosen_pembimbing?.nama || '-'
                            "
                            disabled
                            class="text-black w-full"
                        />
                    </div>
                    <div class="space-y-1">
                        <label class="text-[11px]">Email</label>
                        <Input
                            :model-value="
                                submission.dosen_pembimbing?.email || '-'
                            "
                            disabled
                            class="text-black w-full"
                        />
                    </div>
                    <div class="space-y-1">
                        <label class="text-[11px]">Bidang</label>
                        <Input
                            :model-value="
                                submission.dosen_pembimbing?.bidang || '-'
                            "
                            disabled
                            class="text-black w-full"
                        />
                    </div>
                </div>
            </div>
            <div class="rounded-lg border bg-white p-4">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs">Anggota Tim</p>
                    <Button
                        v-if="bolehKelola"
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="openEditTim = true"
                        title="Edit anggota tim"
                    >
                        <SquarePen class="h-4 w-4" />
                    </Button>
                </div>
                <div class="space-y-2">
                    <div
                        class="grid grid-cols-1 md:grid-cols-[1.2fr_1.5fr_2fr_1fr] gap-2 text-[11px]"
                    >
                        <span>NIM</span>
                        <span>Nama</span>
                        <span>Email</span>
                        <span>Peran</span>
                    </div>
                    <div
                        v-for="(anggota, idx) in submission.anggota_tim"
                        :key="idx"
                        class="grid grid-cols-1 md:grid-cols-[1.2fr_1.5fr_2fr_1fr] gap-2"
                    >
                        <Input
                            :model-value="anggota.nim ?? '-'"
                            disabled
                            class="text-black w-full"
                        />
                        <Input
                            :model-value="anggota.nama ?? '-'"
                            disabled
                            class="text-black w-full"
                        />
                        <Input
                            :model-value="anggota.email ?? '-'"
                            disabled
                            class="text-black w-full"
                        />
                        <Input
                            :model-value="anggota.peran ?? 'anggota'"
                            disabled
                            class="text-black w-full"
                        />
                    </div>
                </div>
            </div>
        </div>

        <Dialog v-model:open="openEditTim">
            <DialogContent class="sm:max-w-3xl">
                <DialogHeader>
                    <DialogTitle>Edit Anggota Tim</DialogTitle>
                    <DialogDescription>
                        Perbaiki data anggota tim jika ada kesalahan input.
                        Maksimal 6 anggota.
                    </DialogDescription>
                </DialogHeader>
                <div class="space-y-3">
                    <div
                        class="grid grid-cols-1 md:grid-cols-[1.2fr_1.5fr_2fr_1fr_auto] gap-2 text-[11px] text-slate-500"
                    >
                        <span>NIM</span>
                        <span>Nama</span>
                        <span>Email</span>
                        <span>Peran</span>
                        <span class="text-right">Aksi</span>
                    </div>
                    <div
                        v-for="(anggota, idx) in draftAnggota"
                        :key="idx"
                        class="grid grid-cols-1 md:grid-cols-[1.2fr_1.5fr_2fr_1fr_auto] gap-2"
                    >
                        <Input v-model="anggota.nim" placeholder="NIM" />
                        <Input v-model="anggota.nama" placeholder="Nama" />
                        <Input v-model="anggota.email" placeholder="Email" />
                        <Input v-model="anggota.peran" placeholder="Peran" />
                        <Button
                            type="button"
                            variant="outline"
                            size="icon"
                            class="md:ml-auto"
                            :disabled="draftAnggota.length <= 1"
                            @click="hapusAnggota(idx)"
                        >
                            <Trash2 class="h-4 w-4 text-rose-600" />
                        </Button>
                    </div>
                    <div>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            :disabled="draftAnggota.length >= 6"
                            @click="tambahAnggota"
                        >
                            <Plus class="h-4 w-4" />
                            Tambah Anggota
                        </Button>
                    </div>
                </div>
                <DialogFooter class="gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        @click="openEditTim = false"
                    >
                        Batal
                    </Button>
                    <Button
                        type="button"
                        :disabled="isSavingTim"
                        @click="simpanAnggota"
                    >
                        <Spinner v-if="isSavingTim" class="h-4 w-4" />
                        <span v-else>Simpan Perubahan</span>
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
