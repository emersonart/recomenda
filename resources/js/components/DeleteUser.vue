<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { useTemplateRef } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';

const passwordInput = useTemplateRef('passwordInput');
</script>

<template>
    <article
        class="flex flex-col gap-4 rounded-md border border-[#BA1A1A]/30 bg-[#FFDAD6]/50 p-5 sm:flex-row sm:items-center sm:justify-between dark:border-[#FFB4AB]/30 dark:bg-[#93000A]/30"
    >
        <div class="flex flex-col gap-1">
            <h2
                class="font-display text-base font-semibold text-[#93000A] dark:text-[#FFDAD6]"
            >
                Excluir conta
            </h2>
            <p class="text-[13px] text-[#93000A] dark:text-[#FFDAD6]">
                Esta ação é permanente e remove todos os dados associados à sua
                conta.
            </p>
        </div>

        <Dialog>
            <DialogTrigger as-child>
                <Button
                    variant="destructive"
                    data-test="delete-user-button"
                    class="shrink-0 rounded font-semibold"
                >
                    Excluir conta
                </Button>
            </DialogTrigger>
            <DialogContent>
                <Form
                    v-bind="ProfileController.destroy.form()"
                    reset-on-success
                    @error="() => passwordInput?.focus()"
                    :options="{
                        preserveScroll: true,
                    }"
                    class="space-y-6"
                    v-slot="{ errors, processing, reset, clearErrors }"
                >
                    <DialogHeader class="space-y-3">
                        <DialogTitle>
                            Tem certeza de que deseja excluir sua conta?
                        </DialogTitle>
                        <DialogDescription>
                            Ao excluir sua conta, todos os dados associados
                            serão removidos permanentemente. Informe sua senha
                            para confirmar a exclusão.
                        </DialogDescription>
                    </DialogHeader>

                    <div class="grid gap-2">
                        <Label for="password" class="sr-only">Senha</Label>
                        <PasswordInput
                            id="password"
                            name="password"
                            ref="passwordInput"
                            placeholder="Senha"
                        />
                        <InputError :message="errors.password" />
                    </div>

                    <DialogFooter class="gap-2">
                        <DialogClose as-child>
                            <Button
                                variant="secondary"
                                @click="
                                    () => {
                                        clearErrors();
                                        reset();
                                    }
                                "
                            >
                                Cancelar
                            </Button>
                        </DialogClose>

                        <Button
                            type="submit"
                            variant="destructive"
                            :disabled="processing"
                            data-test="confirm-delete-user-button"
                        >
                            Excluir conta
                        </Button>
                    </DialogFooter>
                </Form>
            </DialogContent>
        </Dialog>
    </article>
</template>
