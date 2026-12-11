<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { toUrl } from '@/lib/utils';
import { edit as editAppearance } from '@/routes/appearance';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import type { NavItem } from '@/types';

const navItems: NavItem[] = [
    {
        title: 'Perfil',
        href: editProfile(),
    },
    {
        title: 'Segurança',
        href: editSecurity(),
    },
    {
        title: 'Aparência & .env',
        href: editAppearance(),
    },
];

const { isCurrentOrParentUrl } = useCurrentUrl();
</script>

<template>
    <div class="mx-auto flex w-full max-w-4xl flex-col gap-6">
        <section class="flex flex-col gap-1">
            <h1
                class="font-display text-[22px] leading-7 font-bold tracking-tight text-foreground md:text-[28px] md:leading-[34px]"
            >
                Configurações
            </h1>
            <p class="text-[13px] text-muted-foreground">
                Gerencie seu perfil, segurança e preferências visuais da conta.
            </p>
        </section>

        <nav
            aria-label="Seções de configuração"
            class="flex items-center gap-2 overflow-x-auto border-b border-border pb-2"
        >
            <Link
                v-for="item in navItems"
                :key="toUrl(item.href)"
                :href="item.href"
                :aria-current="
                    isCurrentOrParentUrl(item.href) ? 'page' : undefined
                "
                :class="[
                    'rounded px-3 py-2 text-sm font-semibold whitespace-nowrap transition-colors duration-150',
                    isCurrentOrParentUrl(item.href)
                        ? 'bg-primary text-primary-foreground'
                        : 'text-muted-foreground hover:bg-muted hover:text-foreground',
                ]"
            >
                {{ item.title }}
            </Link>
        </nav>

        <div class="flex flex-col gap-6">
            <slot />
        </div>
    </div>
</template>
