<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Copy, Check, Plus, RefreshCw, Pencil } from '@lucide/vue';
import { ref } from 'vue';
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

type CollectorItem = {
    id: number;
    name: string;
    type: string;
    question: string;
    color: string;
    token: string;
    kiosk_url: string;
    active: boolean;
    responses_count: number;
};

defineProps<{
    collectors: CollectorItem[];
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

const form = useForm({
    name: '',
    question: 'De 0 a 10, o quanto você recomendaria nosso atendimento?',
    color: '#18181b',
    active: true,
});

function openCreate(): void {
    editingCollector.value = null;
    form.reset();
    form.clearErrors();
    dialogOpen.value = true;
}

function openEdit(collector: CollectorItem): void {
    editingCollector.value = collector;
    form.name = collector.name;
    form.question = collector.question;
    form.color = collector.color;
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

async function copyUrl(collector: CollectorItem): Promise<void> {
    await navigator.clipboard.writeText(collector.kiosk_url);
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

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold tracking-tight">Coletores</h1>
                <p class="text-sm text-muted-foreground">
                    Pontos de coleta em modo totem vinculados à sua organização.
                </p>
            </div>

            <Button @click="openCreate">
                <Plus class="size-4" />
                Novo coletor
            </Button>
        </div>

        <div
            v-if="collectors.length > 0"
            class="overflow-hidden rounded-xl border border-border bg-card"
        >
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr
                            class="border-b border-border bg-muted/40 text-left text-xs text-muted-foreground"
                        >
                            <th class="px-4 py-3 font-medium">Coletor</th>
                            <th class="px-4 py-3 font-medium">Pergunta</th>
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
                        <tr v-for="collector in collectors" :key="collector.id">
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
                            <td
                                class="max-w-md px-4 py-3 text-muted-foreground"
                            >
                                <p class="truncate">{{ collector.question }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    class="inline-flex rounded-md px-2 py-0.5 text-xs font-medium"
                                    :class="
                                        collector.active
                                            ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300'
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
                                        variant="outline"
                                        size="sm"
                                        @click="copyUrl(collector)"
                                        title="Copiar link do totem"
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
                        Configure o nome, a pergunta e a cor exibida no totem.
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
                        <Label for="collector-question">Pergunta</Label>
                        <Input
                            id="collector-question"
                            v-model="form.question"
                            required
                        />
                        <InputError :message="form.errors.question" />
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
    </div>
</template>
