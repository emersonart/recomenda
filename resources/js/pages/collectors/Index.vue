<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    Check,
    Code2,
    Copy,
    Pencil,
    Plus,
    QrCode,
    RefreshCw,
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
            return 'Não pedir';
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
            return 'Widget';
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

    <div
        class="mx-auto flex w-full max-w-[1200px] flex-1 flex-col gap-6 p-4 md:p-6"
    >
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Coletores</h1>
                <p class="text-sm text-muted-foreground">
                    Pontos de coleta em totem, link/QR Code ou widget no site.
                </p>
            </div>

            <Button @click="openCreate">
                <Plus class="size-4" />
                Novo coletor
            </Button>
        </div>

        <div
            v-if="collectors.length > 0"
            class="overflow-hidden rounded-lg border border-border bg-card"
        >
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr
                            class="border-b border-border bg-muted/40 text-left text-xs text-muted-foreground"
                        >
                            <th class="px-4 py-3 font-medium">Coletor</th>
                            <th class="px-4 py-3 font-medium">Tipo</th>
                            <th class="px-4 py-3 font-medium">Pergunta</th>
                            <th class="px-4 py-3 font-medium">Atendente</th>
                            <th class="px-4 py-3 font-medium">Status</th>
                            <th class="px-4 py-3 text-right font-medium">
                                Respostas
                            </th>
                            <th class="px-4 py-3 text-right font-medium">
                                Ações
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/60">
                        <tr
                            v-for="collector in collectors"
                            :key="collector.id"
                            class="transition-colors hover:bg-muted/30"
                        >
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2.5">
                                    <span
                                        class="size-3 shrink-0 rounded-full border border-border"
                                        :style="{
                                            backgroundColor: collector.color,
                                        }"
                                    />
                                    <span class="font-medium">{{
                                        collector.name
                                    }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    class="inline-flex rounded-md bg-muted px-2 py-0.5 text-xs font-medium text-foreground"
                                >
                                    {{ typeLabel(collector.type) }}
                                </span>
                            </td>
                            <td
                                class="max-w-sm px-4 py-3 text-muted-foreground"
                            >
                                <p class="truncate">{{ collector.question }}</p>
                            </td>
                            <td class="px-4 py-3 text-muted-foreground">
                                {{ attendantModeLabel(collector) }}
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium"
                                    :class="
                                        collector.active
                                            ? 'bg-[#86F2E4]/60 text-[#006F66] dark:bg-[#29A195]/25 dark:text-[#6BD8CB]'
                                            : 'bg-muted text-muted-foreground'
                                    "
                                >
                                    {{ collector.active ? 'Ativo' : 'Inativo' }}
                                </span>
                            </td>
                            <td
                                class="px-4 py-3 text-right text-muted-foreground tabular-nums"
                            >
                                {{ collector.responses_count }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-1.5">
                                    <Button
                                        v-if="collector.type === 'widget'"
                                        variant="outline"
                                        size="sm"
                                        @click="openEmbedModal(collector)"
                                        title="Instalar widget no site"
                                    >
                                        <Code2 class="size-3.5" />
                                        Instalar
                                    </Button>

                                    <Button
                                        v-if="collector.type === 'link'"
                                        variant="outline"
                                        size="sm"
                                        @click="openQrModal(collector)"
                                        title="Gerar QR Code"
                                    >
                                        <QrCode class="size-3.5" />
                                        QR Code
                                    </Button>

                                    <Button
                                        v-if="collector.public_url"
                                        variant="outline"
                                        size="sm"
                                        @click="copyUrl(collector)"
                                        title="Copiar link"
                                    >
                                        <Check
                                            v-if="copiedId === collector.id"
                                            class="size-3.5 text-emerald-600"
                                        />
                                        <Copy v-else class="size-3.5" />
                                        {{
                                            copiedId === collector.id
                                                ? 'Copiado'
                                                : 'Copiar link'
                                        }}
                                    </Button>

                                    <Button
                                        variant="outline"
                                        size="sm"
                                        @click="regenerateToken(collector)"
                                        title="Gerar novo token"
                                    >
                                        <RefreshCw class="size-3.5" />
                                        Novo token
                                    </Button>

                                    <Button
                                        variant="outline"
                                        size="sm"
                                        @click="openEdit(collector)"
                                    >
                                        <Pencil class="size-3.5" />
                                        Editar
                                    </Button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div
            v-else
            class="rounded-xl border border-dashed border-border p-10 text-center text-sm text-muted-foreground"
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
