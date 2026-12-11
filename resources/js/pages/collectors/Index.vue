<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    Check,
    Code2,
    Copy,
    Plus,
    QrCode,
    RefreshCw,
    SlidersHorizontal,
    Tablet,
    Terminal,
} from '@lucide/vue';
import { ref } from 'vue';
import CollectorEmbedModal from '@/components/CollectorEmbedModal.vue';
import CollectorQrModal from '@/components/CollectorQrModal.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    index as collectorsIndex,
    store as collectorsStore,
    token as collectorsToken,
    update as collectorsUpdate,
} from '@/routes/collectors';

type AttendantMode = 'none' | 'ask' | 'code' | 'fixed';
type CollectorType = 'kiosk' | 'link' | 'widget';

type CollectorItem = {
    id: number;
    name: string;
    type: CollectorType;
    question: string;
    color: string;
    attendant_mode: AttendantMode;
    fixed_attendant_id: number | null;
    fixed_attendant_name: string | null;
    token: string;
    public_url: string | null;
    script_url: string;
    active: boolean;
    responses_count: number;
};

type AttendantOption = {
    id: number;
    name: string;
    code: string | null;
};

defineProps<{
    collectors: CollectorItem[];
    attendants: AttendantOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Coletores',
                href: collectorsIndex(),
            },
        ],
    },
});

const dialogOpen = ref(false);
const editingCollector = ref<CollectorItem | null>(null);
const copiedId = ref<number | null>(null);
const qrModalOpen = ref(false);
const qrCollector = ref<CollectorItem | null>(null);
const embedModalOpen = ref(false);
const embedCollector = ref<CollectorItem | null>(null);

const form = useForm<{
    name: string;
    type: CollectorType;
    question: string;
    color: string;
    attendant_mode: AttendantMode;
    fixed_attendant_id: number | null;
    active: boolean;
}>({
    name: '',
    type: 'kiosk',
    question: 'De 0 a 10, o quanto você recomendaria nosso atendimento?',
    color: '#18181b',
    attendant_mode: 'ask',
    fixed_attendant_id: null,
    active: true,
});

const typeOptions: Array<{ value: CollectorType; label: string }> = [
    { value: 'kiosk', label: 'Totem (balcão)' },
    { value: 'link', label: 'Link / QR Code' },
    { value: 'widget', label: 'Widget (site)' },
];

const modeOptions: Array<{ value: AttendantMode; label: string }> = [
    { value: 'ask', label: 'Perguntar ao cliente no totem' },
    { value: 'code', label: 'Atendente informa código no totem' },
    { value: 'fixed', label: 'Atendente fixo neste coletor' },
    { value: 'none', label: 'Não vincular atendente' },
];

function attendantModeLabel(collector: CollectorItem): string {
    switch (collector.attendant_mode) {
        case 'none':
            return 'Não pedir atendente';
        case 'ask':
            return 'Perguntar no totem';
        case 'code':
            return 'Código no totem';
        case 'fixed':
            return `Fixo: ${collector.fixed_attendant_name ?? '—'}`;
    }
}

function handleModeChange(): void {
    if (form.attendant_mode !== 'fixed') {
        form.fixed_attendant_id = null;
    }
}

function handleFixedAttendantChange(event: Event): void {
    const target = event.target as HTMLSelectElement;
    form.fixed_attendant_id = target.value ? Number(target.value) : null;
}

function openCreate(): void {
    editingCollector.value = null;
    form.reset();
    form.clearErrors();
    dialogOpen.value = true;
}

function openEdit(collector: CollectorItem): void {
    editingCollector.value = collector;
    form.name = collector.name;
    form.type = collector.type;
    form.question = collector.question;
    form.color = collector.color;
    form.attendant_mode = collector.attendant_mode;
    form.fixed_attendant_id = collector.fixed_attendant_id;
    form.active = collector.active;
    form.clearErrors();
    dialogOpen.value = true;
}

function submit(): void {
    if (editingCollector.value) {
        form.patch(collectorsUpdate(editingCollector.value.id).url, {
            preserveScroll: true,
            onSuccess: () => {
                dialogOpen.value = false;
            },
        });
        return;
    }

    form.post(collectorsStore().url, {
        preserveScroll: true,
        onSuccess: () => {
            dialogOpen.value = false;
            form.reset();
        },
    });
}

function regenerateToken(collector: CollectorItem): void {
    router.post(
        collectorsToken(collector.id).url,
        {},
        {
            preserveScroll: true,
        },
    );
}

function openQrModal(collector: CollectorItem): void {
    qrCollector.value = collector;
    qrModalOpen.value = true;
}

function openEmbedModal(collector: CollectorItem): void {
    embedCollector.value = collector;
    embedModalOpen.value = true;
}

function typeLabel(type: CollectorType): string {
    switch (type) {
        case 'link':
            return 'Link / QR Code';
        case 'widget':
            return 'Widget JS';
        default:
            return 'Totem';
    }
}

async function copyUrl(collector: CollectorItem): Promise<void> {
    if (!collector.public_url) {
        return;
    }

    await navigator.clipboard.writeText(collector.public_url);
    copiedId.value = collector.id;
    window.setTimeout(() => {
        if (copiedId.value === collector.id) {
            copiedId.value = null;
        }
    }, 2000);
}
</script>

<template>
    <Head title="Coletores" />

    <div class="flex flex-col gap-6">
        <section
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex flex-col gap-1">
                <h1
                    class="font-display text-[22px] leading-7 font-bold tracking-tight text-foreground md:text-[28px] md:leading-[34px]"
                >
                    Coletores
                </h1>
                <p class="text-[13px] text-muted-foreground">
                    Pontos de coleta em totem, link/QR Code ou widget embutido
                    no site.
                </p>
            </div>

            <Button @click="openCreate" class="w-fit rounded font-semibold">
                <Plus class="size-4" />
                Novo coletor
            </Button>
        </section>

        <section
            v-if="collectors.length > 0"
            class="grid grid-cols-1 items-stretch gap-4 md:grid-cols-2"
        >
            <article
                v-for="collector in collectors"
                :key="collector.id"
                class="flex h-full flex-col justify-between gap-4 rounded-md border border-border bg-card p-5"
            >
                <div class="flex flex-col gap-3">
                    <header class="flex items-start justify-between gap-2">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <span
                                :class="[
                                    'inline-flex size-9 shrink-0 items-center justify-center rounded',
                                    collector.type === 'link'
                                        ? 'bg-[#86F2E4]/60 text-[#006A61] dark:bg-[#29A195]/25 dark:text-[#6BD8CB]'
                                        : 'bg-primary/10 text-primary dark:bg-primary/15',
                                ]"
                                aria-hidden="true"
                            >
                                <QrCode
                                    v-if="collector.type === 'link'"
                                    class="size-4"
                                />
                                <Code2
                                    v-else-if="collector.type === 'widget'"
                                    class="size-4"
                                />
                                <Tablet v-else class="size-4" />
                            </span>
                            <div class="min-w-0">
                                <h2
                                    class="truncate font-display text-base font-semibold text-foreground"
                                >
                                    {{ collector.name }}
                                </h2>
                                <span
                                    class="block truncate text-xs font-medium text-muted-foreground"
                                >
                                    {{ typeLabel(collector.type) }} ·
                                    {{ attendantModeLabel(collector) }}
                                </span>
                            </div>
                        </div>

                        <span
                            class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-medium"
                            :class="
                                collector.active
                                    ? 'bg-[#86F2E4]/60 text-[#006A61] dark:bg-[#29A195]/25 dark:text-[#6BD8CB]'
                                    : 'bg-muted text-muted-foreground'
                            "
                        >
                            {{ collector.active ? 'Ativo' : 'Inativo' }}
                        </span>
                    </header>

                    <p class="text-sm text-muted-foreground">
                        “{{ collector.question }}”
                    </p>
                </div>

                <footer
                    class="flex flex-wrap items-center justify-between gap-2 border-t border-border/60 pt-3"
                >
                    <span
                        class="text-[13px] text-muted-foreground tabular-nums"
                    >
                        {{ collector.responses_count }}
                        {{
                            collector.responses_count === 1
                                ? 'resposta'
                                : 'respostas'
                        }}
                    </span>

                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            v-if="collector.type === 'widget'"
                            type="button"
                            @click="openEmbedModal(collector)"
                            class="inline-flex items-center gap-1.5 rounded border border-border px-2.5 py-1 text-xs font-medium text-foreground transition-colors hover:bg-muted"
                        >
                            <Terminal class="size-3.5" aria-hidden="true" />
                            Instalar
                        </button>

                        <button
                            v-if="collector.type === 'link'"
                            type="button"
                            @click="openQrModal(collector)"
                            class="inline-flex items-center gap-1.5 rounded border border-border px-2.5 py-1 text-xs font-medium text-foreground transition-colors hover:bg-muted"
                        >
                            <QrCode class="size-3.5" aria-hidden="true" />
                            QR Code
                        </button>

                        <button
                            v-if="collector.public_url"
                            type="button"
                            @click="copyUrl(collector)"
                            class="inline-flex items-center gap-1.5 rounded border border-border px-2.5 py-1 text-xs font-medium text-foreground transition-colors hover:bg-muted"
                        >
                            <Check
                                v-if="copiedId === collector.id"
                                class="size-3.5 text-[#006A61] dark:text-[#6BD8CB]"
                                aria-hidden="true"
                            />
                            <Copy v-else class="size-3.5" aria-hidden="true" />
                            {{
                                copiedId === collector.id
                                    ? 'Copiado'
                                    : 'Copiar link'
                            }}
                        </button>

                        <button
                            type="button"
                            @click="regenerateToken(collector)"
                            title="Gerar novo token"
                            :aria-label="`Gerar novo token de ${collector.name}`"
                            class="inline-flex items-center justify-center rounded border border-border p-1.5 text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                        >
                            <RefreshCw class="size-3.5" aria-hidden="true" />
                        </button>

                        <button
                            type="button"
                            @click="openEdit(collector)"
                            title="Editar coletor"
                            :aria-label="`Editar coletor ${collector.name}`"
                            class="inline-flex items-center justify-center rounded border border-border p-1.5 text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                        >
                            <SlidersHorizontal
                                class="size-3.5"
                                aria-hidden="true"
                            />
                        </button>
                    </div>
                </footer>
            </article>
        </section>

        <div
            v-else
            class="rounded-md border border-dashed border-border p-10 text-center text-sm text-muted-foreground"
        >
            Nenhum coletor cadastrado ainda. Crie o primeiro para abrir no
            tablet do balcão.
        </div>

        <Dialog v-model:open="dialogOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {{
                            editingCollector ? 'Editar coletor' : 'Novo coletor'
                        }}
                    </DialogTitle>
                    <DialogDescription>
                        Configure o nome, a pergunta, a cor e como o atendente é
                        vinculado no totem.
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submit" class="space-y-4">
                    <div class="grid gap-2">
                        <Label for="collector-name">Nome</Label>
                        <Input
                            id="collector-name"
                            v-model="form.name"
                            placeholder="Ex.: Balcão Principal"
                            required
                        />
                        <InputError :message="form.errors.name" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="collector-type">Tipo</Label>
                        <select
                            id="collector-type"
                            v-model="form.type"
                            class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm text-foreground focus:ring-2 focus:ring-ring focus:outline-none"
                        >
                            <option
                                v-for="option in typeOptions"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </option>
                        </select>
                        <InputError :message="form.errors.type" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="collector-question">Pergunta</Label>
                        <Input
                            id="collector-question"
                            v-model="form.question"
                            required
                        />
                        <InputError :message="form.errors.question" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="collector-attendant-mode">
                            Vinculação de atendente
                        </Label>
                        <select
                            id="collector-attendant-mode"
                            v-model="form.attendant_mode"
                            @change="handleModeChange"
                            class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm text-foreground focus:ring-2 focus:ring-ring focus:outline-none"
                        >
                            <option
                                v-for="option in modeOptions"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </option>
                        </select>
                        <InputError :message="form.errors.attendant_mode" />
                    </div>

                    <div
                        v-if="form.attendant_mode === 'fixed'"
                        class="grid gap-2"
                    >
                        <Label for="collector-fixed-attendant">
                            Atendente fixo
                        </Label>
                        <select
                            id="collector-fixed-attendant"
                            :value="form.fixed_attendant_id ?? ''"
                            @change="handleFixedAttendantChange"
                            required
                            class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm text-foreground focus:ring-2 focus:ring-ring focus:outline-none"
                        >
                            <option value="">Selecione um atendente</option>
                            <option
                                v-for="attendant in attendants"
                                :key="attendant.id"
                                :value="attendant.id"
                            >
                                {{ attendant.name }}
                                {{
                                    attendant.code ? `(${attendant.code})` : ''
                                }}
                            </option>
                        </select>
                        <InputError :message="form.errors.fixed_attendant_id" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="collector-color">Cor do tema</Label>
                        <div class="flex items-center gap-3">
                            <input
                                id="collector-color"
                                type="color"
                                v-model="form.color"
                                class="h-9 w-12 cursor-pointer rounded border border-border bg-background p-0.5"
                            />
                            <Input v-model="form.color" class="font-mono" />
                        </div>
                        <InputError :message="form.errors.color" />
                    </div>

                    <label
                        v-if="editingCollector"
                        class="flex cursor-pointer items-center gap-2 text-sm"
                    >
                        <input
                            type="checkbox"
                            v-model="form.active"
                            class="size-4 rounded border-border accent-primary"
                        />
                        Coletor ativo
                    </label>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="dialogOpen = false"
                        >
                            Cancelar
                        </Button>
                        <Button type="submit" :disabled="form.processing">
                            {{ editingCollector ? 'Salvar' : 'Criar coletor' }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <CollectorQrModal
            v-model:open="qrModalOpen"
            :collector="qrCollector"
            :attendants="attendants"
        />

        <CollectorEmbedModal
            v-model:open="embedModalOpen"
            :collector="embedCollector"
            :attendants="attendants"
        />
    </div>
</template>
