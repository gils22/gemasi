<script setup lang="ts">
import { ref, watch } from "vue";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from "@/components/ui/tooltip";
import { Users, RotateCcw, Eye, Trash2 } from "lucide-vue-next";
import {
    Card,
    CardHeader,
    CardTitle,
    CardContent,
    CardFooter,
} from "@/components/ui/card";
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
    DialogDescription,
} from "@/components/ui/dialog";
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

type KaryaItem = any;

const props = defineProps<{
    open: boolean;
    arsipPendaftaran: KaryaItem[];
}>();

const emit = defineEmits<{
    (e: "update:open", value: boolean): void;
    (e: "pulihkan", item: KaryaItem): void;
    (e: "bukaFormEdit", id: number): void;
    (e: "hapusPermanen", item: KaryaItem): void;
    (e: "hapusSemua"): void;
}>();

const internalOpen = ref<boolean>(props.open ?? false);
const confirmHapusSemuaOpen = ref(false);
watch(
    () => props.open,
    (v) => (internalOpen.value = !!v),
);
watch(internalOpen, (v) => emit("update:open", v));

const formatDateTime = (value: string | null) => {
    if (!value) return "-";
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return value;
    return new Intl.DateTimeFormat("id-ID", {
        dateStyle: "medium",
        timeStyle: "short",
    }).format(date);
};

const handlePulihkan = (item: KaryaItem) => emit("pulihkan", item);
const handleBukaFormEdit = (id: number) => emit("bukaFormEdit", id);
const handleHapusPermanen = (item: KaryaItem) => emit("hapusPermanen", item);
const handleHapusSemua = () => emit("hapusSemua");
</script>

<template>
    <Dialog v-model:open="internalOpen">
        <DialogContent
            class="max-h-[88vh] w-[calc(100%-2rem)] overflow-y-auto p-4 sm:max-w-3xl sm:p-6"
        >
            <DialogHeader>
                <div class="flex w-full flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0 pr-8 sm:pr-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <DialogTitle>Arsip Pendaftaran</DialogTitle>
                            <Badge
                                variant="secondary"
                                class="rounded-full px-2.5 py-0.5 text-xs"
                            >
                                {{ arsipPendaftaran.length }} karya
                            </Badge>
                        </div>
                        <DialogDescription class="mt-2 max-w-2xl leading-relaxed">
                            Karya yang Anda hapus selama proses pendaftaran.
                            Karya dapat dipulihkan selama pendaftaran pada
                            edisi tersebut masih dibuka.
                        </DialogDescription>
                    </div>
                    <div class="w-full shrink-0 sm:mr-8 sm:w-auto">
                        <Button
                            v-if="arsipPendaftaran.length"
                            type="button"
                            variant="destructive"
                            size="sm"
                            class="w-full sm:w-auto"
                            @click="confirmHapusSemuaOpen = true"
                        >
                            Hapus Semua
                        </Button>
                    </div>
                </div>
            </DialogHeader>

            <div
                v-if="!arsipPendaftaran.length"
                class="rounded-xl border border-dashed border-slate-300 bg-slate-50/70 p-6 text-center text-sm text-slate-500"
            >
                Belum ada karya yang diarsipkan.
            </div>

            <div
                v-else
                class="grid grid-cols-1 gap-3 sm:grid-cols-2"
            >
                <Card
                    v-for="item in arsipPendaftaran"
                    :key="`arsip-${item.id}`"
                    class="border-slate-200 p-4 shadow-sm"
                >
                    <CardHeader class="p-0">
                        <div
                            class="flex w-full items-start justify-between gap-3"
                        >
                            <div class="min-w-0">
                                <CardTitle class="line-clamp-2 text-base leading-5">
                                    {{ item.nama_karya }}
                                </CardTitle>
                                <p class="mt-1 line-clamp-2 text-sm leading-5 text-slate-600">
                                    {{ item.nama_kategori }} -
                                    {{ item.edisi ?? "-" }}
                                </p>
                            </div>
                            <Badge class="bg-slate-100 text-slate-700"
                                >Diarsipkan</Badge
                            >
                        </div>
                    </CardHeader>

                    <CardContent class="mt-3 space-y-2 p-0 text-sm text-slate-600">
                        <div class="flex items-center gap-2">
                            <Users class="h-4 w-4 shrink-0 text-slate-500" />
                            <span
                                >{{ item.jumlah_anggota_tim }} anggota tim</span
                            >
                        </div>
                        <div class="truncate">
                            <span class="text-slate-500">Ketua:</span>
                            {{ item.nama_ketua ?? "-" }}
                        </div>
                        <div>
                            <span class="text-slate-500">Diarsipkan:</span>
                            {{ formatDateTime(item.updated_at) }}
                        </div>
                    </CardContent>

                    <CardFooter class="mt-4 border-t border-slate-100 p-0 pt-3">
                        <div class="flex flex-wrap gap-2">
                            <TooltipProvider>
                                <Tooltip v-if="item.dapat_dikelola">
                                    <TooltipTrigger as-child>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="icon-sm"
                                            @click="handlePulihkan(item)"
                                        >
                                            <RotateCcw class="h-4 w-4" />
                                        </Button>
                                    </TooltipTrigger>
                                    <TooltipContent>Pulihkan</TooltipContent>
                                </Tooltip>

                                <Tooltip v-else>
                                    <TooltipTrigger as-child>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="icon-sm"
                                            @click="handleBukaFormEdit(item.id)"
                                        >
                                            <Eye class="h-4 w-4" />
                                        </Button>
                                    </TooltipTrigger>
                                    <TooltipContent>Lihat</TooltipContent>
                                </Tooltip>

                                <Tooltip v-if="item.dapat_dikelola">
                                    <TooltipTrigger as-child>
                                        <Button
                                            type="button"
                                            variant="destructive"
                                            size="icon-sm"
                                            class="text-rose-600"
                                            @click="handleHapusPermanen(item)"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </Button>
                                    </TooltipTrigger>
                                    <TooltipContent
                                        >Hapus Permanen</TooltipContent
                                    >
                                </Tooltip>
                            </TooltipProvider>
                        </div>
                    </CardFooter>
                </Card>
            </div>
        </DialogContent>
    </Dialog>

    <AlertDialog v-model:open="confirmHapusSemuaOpen">
        <AlertDialogContent class="w-[calc(100%-2rem)] sm:max-w-md">
            <AlertDialogHeader>
                <AlertDialogTitle>Hapus Semua Arsip?</AlertDialogTitle>
                <AlertDialogDescription>
                    Semua karya dalam arsip pendaftaran akan dihapus permanen
                    dan tidak dapat dipulihkan.
                </AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter class="flex-col-reverse gap-2 sm:flex-row">
                <AlertDialogCancel class="mt-0 sm:mt-0">Batal</AlertDialogCancel>
                <AlertDialogAction
                    class="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                    @click="handleHapusSemua"
                >
                    Hapus Semua
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>

<style scoped></style>
