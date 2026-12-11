<script setup lang="ts">
import { Check, Copy } from '@lucide/vue';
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

type CollectorWidgetTarget = {
    id: number;
    name: string;
    token: string;
    script_url: string;
};

const props = defineProps<{
    open: boolean;
    collector: CollectorWidgetTarget | null;
    attendants: AttendantOption[];
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const selectedCode = ref('');
const position = ref<'right' | 'left'>('right');
const copied = ref(false);

const snippet = computed(() => {
    if (!props.collector) {
        return '';
    }

    const attrs = [
        `src="${props.collector.script_url}"`,
        `data-token="${props.collector.token}"`,
    ];

    if (selectedCode.value) {
        attrs.push(`data-attendant="${selectedCode.value}"`);
    }

    if (position.value === 'left') {
        attrs.push('data-position="left"');
    }

    return `<script ${attrs.join(' ')} defer></` + 'script>';
});

watch(
    () => props.collector?.id,
    () => {
        selectedCode.value = '';
        position.value = 'right';
        copied.value = false;
    },
);

function handleAttendantChange(event: Event): void {
    const target = event.target as HTMLSelectElement;
    selectedCode.value = target.value;
}

function handlePositionChange(event: Event): void {
    const target = event.target as HTMLSelectElement;
    position.value = target.value === 'left' ? 'left' : 'right';
}

async function copySnippet(): Promise<void> {
    if (!snippet.value) {
        return;
    }

    await navigator.clipboard.writeText(snippet.value);
    copied.value = true;
    window.setTimeout(() => {
        copied.value = false;
    }, 2000);
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="rounded-md sm:max-w-lg">
            <DialogHeader>
                <DialogTitle class="font-display text-[22px] leading-7"
                    >Instalar widget — {{ collector?.name }}</DialogTitle
                >
                <DialogDescription class="text-[13px]">
                    Cole este script antes de fechar a tag
                    <code class="font-mono text-xs">&lt;/body&gt;</code> no seu
                    site.
                </DialogDescription>
            </DialogHeader>

            <div class="space-y-4">
                <div class="grid gap-3 sm:grid-cols-2">
                    <div v-if="attendants.length > 0" class="grid gap-1.5">
                        <Label for="embed-attendant" class="text-xs"
                            >Atendente (opcional)</Label
                        >
                        <select
                            id="embed-attendant"
                            :value="selectedCode"
                            @change="handleAttendantChange"
                            class="h-9 w-full rounded border border-border bg-card px-3 text-sm text-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none"
                        >
                            <option value="">Sem atendente fixo</option>
                            <option
                                v-for="attendant in attendants"
                                :key="attendant.id"
                                :value="attendant.code ?? ''"
                            >
                                {{ attendant.name }}
                                {{
                                    attendant.code ? `(${attendant.code})` : ''
                                }}
                            </option>
                        </select>
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="embed-position" class="text-xs"
                            >Posição do botão</Label
                        >
                        <select
                            id="embed-position"
                            :value="position"
                            @change="handlePositionChange"
                            class="h-9 w-full rounded border border-border bg-card px-3 text-sm text-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none"
                        >
                            <option value="right">Inferior direito</option>
                            <option value="left">Inferior esquerdo</option>
                        </select>
                    </div>
                </div>

                <pre
                    class="overflow-x-auto rounded border border-border/60 bg-muted p-4 font-mono text-xs leading-relaxed break-all whitespace-pre-wrap text-foreground"
                ><code>{{ snippet }}</code></pre>
            </div>

            <DialogFooter class="gap-2">
                <Button
                    type="button"
                    variant="outline"
                    class="rounded font-semibold"
                    @click="emit('update:open', false)"
                >
                    Fechar
                </Button>
                <Button class="rounded font-semibold" @click="copySnippet">
                    <Check
                        v-if="copied"
                        class="size-4 text-[#006A61] dark:text-[#6BD8CB]"
                    />
                    <Copy v-else class="size-4" />
                    {{ copied ? 'Código copiado' : 'Copiar código' }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
