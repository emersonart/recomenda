<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Pencil, Plus } from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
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
    index as attendantsIndex,
    store as attendantsStore,
    update as attendantsUpdate,
} from '@/routes/attendants';

type AttendantItem = {
    id: number;
    name: string;
    email: string;
    code: string;
    active: boolean;
    created_at: string;
};

defineProps<{
    attendants: AttendantItem[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Atendentes',
                href: attendantsIndex(),
            },
        ],
    },
});

const dialogOpen = ref(false);
const editingAttendant = ref<AttendantItem | null>(null);

const form = useForm({
    name: '',
    email: '',
    code: '',
    password: '',
    active: true,
});

function openCreate(): void {
    editingAttendant.value = null;
    form.reset();
    form.clearErrors();
    dialogOpen.value = true;
}

function openEdit(attendant: AttendantItem): void {
    editingAttendant.value = attendant;
    form.name = attendant.name;
    form.email = attendant.email;
    form.code = attendant.code;
    form.password = '';
    form.active = attendant.active;
    form.clearErrors();
    dialogOpen.value = true;
}

function submit(): void {
    if (editingAttendant.value) {
        form.patch(attendantsUpdate(editingAttendant.value.id).url, {
            preserveScroll: true,
            onSuccess: () => {
                dialogOpen.value = false;
                form.password = '';
            },
        });
        return;
    }

    form.post(attendantsStore().url, {
        preserveScroll: true,
        onSuccess: () => {
            dialogOpen.value = false;
            form.reset();
        },
    });
}
</script>

<template>
    <Head title="Atendentes" />

    <div
        class="mx-auto flex w-full max-w-[1200px] flex-1 flex-col gap-6 p-4 md:p-6"
    >
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Atendentes</h1>
                <p class="text-sm text-muted-foreground">
                    Cadastre atendentes e códigos curtos para vincular
                    avaliações no totem.
                </p>
            </div>

            <Button @click="openCreate">
                <Plus class="size-4" />
                Novo atendente
            </Button>
        </div>

        <div
            v-if="attendants.length > 0"
            class="overflow-hidden rounded-lg border border-border bg-card"
        >
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr
                            class="border-b border-border bg-muted/40 text-left text-xs text-muted-foreground"
                        >
                            <th class="px-4 py-3 font-medium">Nome</th>
                            <th class="px-4 py-3 font-medium">Código</th>
                            <th class="px-4 py-3 font-medium">E-mail</th>
                            <th class="px-4 py-3 font-medium">Status</th>
                            <th class="px-4 py-3 text-right font-medium">
                                Ações
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/60">
                        <tr
                            v-for="attendant in attendants"
                            :key="attendant.id"
                            class="transition-colors hover:bg-muted/30"
                        >
                            <td class="px-4 py-3 font-medium">
                                {{ attendant.name }}
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    class="inline-flex rounded bg-muted px-2 py-0.5 font-mono text-xs text-foreground"
                                >
                                    {{ attendant.code }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-muted-foreground">
                                {{ attendant.email }}
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium"
                                    :class="
                                        attendant.active
                                            ? 'bg-[#86F2E4]/60 text-[#006F66] dark:bg-[#29A195]/25 dark:text-[#6BD8CB]'
                                            : 'bg-muted text-muted-foreground'
                                    "
                                >
                                    {{ attendant.active ? 'Ativo' : 'Inativo' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <Button
                                    variant="outline"
                                    size="sm"
                                    @click="openEdit(attendant)"
                                >
                                    <Pencil class="size-3.5" />
                                    Editar
                                </Button>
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
            Nenhum atendente cadastrado ainda.
        </div>

        <Dialog v-model:open="dialogOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {{
                            editingAttendant
                                ? 'Editar atendente'
                                : 'Novo atendente'
                        }}
                    </DialogTitle>
                    <DialogDescription>
                        O código identifica o atendente no totem e a senha dá
                        acesso ao próprio desempenho no painel.
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submit" class="space-y-4">
                    <div class="grid gap-2">
                        <Label for="attendant-name">Nome</Label>
                        <Input
                            id="attendant-name"
                            v-model="form.name"
                            placeholder="Ex.: Juliana Costa"
                            required
                        />
                        <InputError :message="form.errors.name" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="attendant-code">Código curto</Label>
                        <Input
                            id="attendant-code"
                            v-model="form.code"
                            placeholder="Ex.: JUL"
                            class="font-mono uppercase"
                            required
                        />
                        <InputError :message="form.errors.code" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="attendant-email">E-mail</Label>
                        <Input
                            id="attendant-email"
                            type="email"
                            v-model="form.email"
                            placeholder="juliana@empresa.com.br"
                            required
                        />
                        <InputError :message="form.errors.email" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="attendant-password">
                            {{
                                editingAttendant
                                    ? 'Nova senha (opcional)'
                                    : 'Senha'
                            }}
                        </Label>
                        <PasswordInput
                            id="attendant-password"
                            v-model="form.password"
                            :required="!editingAttendant"
                            autocomplete="new-password"
                        />
                        <InputError :message="form.errors.password" />
                    </div>

                    <label
                        v-if="editingAttendant"
                        class="flex cursor-pointer items-center gap-2 text-sm"
                    >
                        <input
                            type="checkbox"
                            v-model="form.active"
                            class="size-4 rounded border-border accent-primary"
                        />
                        Atendente ativo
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
                            {{
                                editingAttendant
                                    ? 'Salvar'
                                    : 'Cadastrar atendente'
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
