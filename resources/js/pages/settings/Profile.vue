<script setup lang="ts">
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/DeleteUser.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/profile';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Configurações de perfil',
                href: edit(),
            },
        ],
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
</script>

<template>
    <Head title="Configurações de perfil" />

    <h1 class="sr-only">Configurações de perfil</h1>

    <article
        class="flex flex-col gap-4 rounded-md border border-border bg-card p-5"
    >
        <header class="flex flex-col gap-1">
            <h2 class="font-display text-base font-semibold text-foreground">
                Dados pessoais
            </h2>
            <p class="text-[13px] text-muted-foreground">
                Atualize seu nome de exibição e endereço de e-mail.
            </p>
        </header>

        <Form
            v-bind="ProfileController.update.form()"
            class="flex max-w-md flex-col gap-4"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-1.5">
                <Label for="name" class="text-xs">Nome</Label>
                <Input
                    id="name"
                    class="rounded"
                    name="name"
                    :default-value="user.name"
                    required
                    autocomplete="name"
                    placeholder="Nome completo"
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-1.5">
                <Label for="email" class="text-xs">E-mail</Label>
                <Input
                    id="email"
                    type="email"
                    class="rounded"
                    name="email"
                    :default-value="user.email"
                    required
                    autocomplete="username"
                    placeholder="voce@empresa.com.br"
                />
                <InputError :message="errors.email" />
            </div>

            <div v-if="page.props.mustVerifyEmail && !user.email_verified_at">
                <p class="text-sm text-muted-foreground">
                    Seu endereço de e-mail não foi verificado.
                    <Link
                        :href="send()"
                        as="button"
                        class="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors hover:decoration-current! dark:decoration-neutral-500"
                    >
                        Clique aqui para reenviar o e-mail de verificação.
                    </Link>
                </p>

                <div
                    v-if="page.props.status === 'verification-link-sent'"
                    class="mt-2 text-sm font-medium text-[#006A61] dark:text-[#6BD8CB]"
                >
                    Um novo link de verificação foi enviado para o seu e-mail.
                </div>
            </div>

            <div class="pt-1">
                <Button
                    :disabled="processing"
                    data-test="update-profile-button"
                    class="rounded font-semibold"
                >
                    Salvar alterações
                </Button>
            </div>
        </Form>
    </article>

    <DeleteUser />
</template>
