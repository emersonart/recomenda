<script setup lang="ts">
import { Check, Copy, Download } from '@lucide/vue';
import QRCode from 'qrcode';
import { computed, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';

type AttendantOption = {
    id: number;
    name: string;
    code: string | null;
};

type CollectorQrTarget = {
    id: number;
    name: string;
    public_url: string | null;
};

const props = defineProps<{
    open: boolean;
    collector: CollectorQrTarget | null;
    attendants: AttendantOption[];
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const selectedCode = ref('');
const svgContent = ref('');
const copied = ref(false);

const targetUrl = computed(() => {
    if (!props.collector?.public_url) {
        return '';
    }

    const url = new URL(props.collector.public_url);
    if (selectedCode.value) {
        url.searchParams.set('a', selectedCode.value);
    }

    return url.toString();
});

const svgDataUrl = computed(() => {
    if (!svgContent.value) {
        return '';
    }

    return `data:image/svg+xml;utf8,${encodeURIComponent(svgContent.value)}`;
});

watch(
    () => [props.open, targetUrl.value] as const,
    async ([isOpen, url]) => {
        if (!isOpen || !url) {
            return;
        }

        svgContent.value = await QRCode.toString(url, {
            type: 'svg',
            margin: 2,
            width: 240,
        });
    },
    { immediate: true },
);

watch(
    () => props.collector?.id,
    () => {
        selectedCode.value = '';
        copied.value = false;
    },
);

function handleAttendantChange(event: Event): void {
    const target = event.target as HTMLSelectElement;
    selectedCode.value = target.value;
}

async function copyLink(): Promise<void> {
    if (!targetUrl.value) {
        return;
    }

    await navigator.clipboard.writeText(targetUrl.value);
    copied.value = true;
    window.setTimeout(() => {
        copied.value = false;
    }, 2000);
}

function downloadSvg(): void {
    if (!svgContent.value || !props.collector) {
        return;
    }

    const slug = props.collector.name
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-|-$/g, '');

    const blob = new Blob([svgContent.value], {
        type: 'image/svg+xml;charset=utf-8',
    });
    const blobUrl = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = blobUrl;
    link.download = `qrcode-${slug || 'coletor'}.svg`;
    link.click();
    URL.revokeObjectURL(blobUrl);
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="rounded-md sm:max-w-md">
            <DialogHeader>
                <DialogTitle class="font-display text-[22px] leading-7"
                    >QR Code — {{ collector?.name }}</DialogTitle
                >
                <DialogDescription class="text-[13px]">
                    Compartilhe o link direto ou baixe o SVG para impressão em
                    balcão.
                </DialogDescription>
            </DialogHeader>

            <div class="space-y-4">
                <div v-if="attendants.length > 0" class="grid gap-1.5">
                    <Label for="qr-attendant" class="text-xs"
                        >Vincular atendente ao link</Label
                    >
                    <select
                        id="qr-attendant"
                        :value="selectedCode"
                        @change="handleAttendantChange"
                        class="h-9 w-full rounded border border-border bg-card px-3 text-sm text-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none"
                    >
                        <option value="">Sem atendente vinculado</option>
                        <option
                            v-for="attendant in attendants"
                            :key="attendant.id"
                            :value="attendant.code ?? ''"
                        >
                            {{ attendant.name }}
                            {{ attendant.code ? `(${attendant.code})` : '' }}
                        </option>
                    </select>
                </div>

                <div
                    class="flex justify-center rounded-md border border-border bg-white p-5"
                >
                    <img
                        v-if="svgDataUrl"
                        :src="svgDataUrl"
                        :alt="`QR Code de ${collector?.name ?? 'coletor'}`"
                        class="size-48"
                    />
                </div>

                <p
                    class="rounded border border-border/60 bg-muted px-3 py-2 font-mono text-xs break-all text-muted-foreground"
                >
                    {{ targetUrl }}
                </p>
            </div>

            <DialogFooter class="gap-2 sm:justify-between">
                <Button
                    variant="outline"
                    class="flex-1 rounded font-semibold"
                    @click="copyLink"
                >
                    <Check
                        v-if="copied"
                        class="size-4 text-[#006A61] dark:text-[#6BD8CB]"
                    />
                    <Copy v-else class="size-4" />
                    {{ copied ? 'Copiado' : 'Copiar link' }}
                </Button>

                <Button
                    class="flex-1 rounded font-semibold"
                    @click="downloadSvg"
                >
                    <Download class="size-4" />
                    Baixar SVG
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
