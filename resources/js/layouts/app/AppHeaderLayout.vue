<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { LayoutGrid, Moon, QrCode, Sun, Users, Webhook } from '@lucide/vue';
import { computed } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import UserMenuContent from '@/components/UserMenuContent.vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Toaster } from '@/components/ui/sonner';
import { useAppearance } from '@/composables/useAppearance';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { useInitials } from '@/composables/useInitials';
import { dashboard } from '@/routes';
import { index as attendantsIndex } from '@/routes/attendants';
import { index as collectorsIndex } from '@/routes/collectors';
import { edit as webhooksEdit } from '@/routes/webhooks';
import type { BreadcrumbItem, NavItem } from '@/types';

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);

const page = usePage();
const user = computed(() => page.props.auth.user);
const organizationName = computed(
    () => page.props.auth.organization_name ?? null,
);
const isAdmin = computed(() => user.value?.role === 'admin');

const { isCurrentOrParentUrl } = useCurrentUrl();
const { resolvedAppearance, updateAppearance } = useAppearance();
const { getInitials } = useInitials();

function toggleTheme(): void {
    updateAppearance(resolvedAppearance.value === 'dark' ? 'light' : 'dark');
}

const navItems = computed<NavItem[]>(() => {
    if (!isAdmin.value) {
        return [
            {
                title: 'Meu Painel',
                href: dashboard(),
                icon: LayoutGrid,
            },
        ];
    }

    return [
        {
            title: 'Painel',
            href: dashboard(),
            icon: LayoutGrid,
        },
        {
            title: 'Coletores',
            href: collectorsIndex(),
            icon: QrCode,
        },
        {
            title: 'Atendentes',
            href: attendantsIndex(),
            icon: Users,
        },
        {
            title: 'Webhooks',
            href: webhooksEdit(),
            icon: Webhook,
        },
    ];
});
</script>

<template>
    <div class="flex min-h-screen flex-col bg-background text-foreground">
        <header class="sticky top-0 z-30 border-b border-border bg-card">
            <div
                class="mx-auto flex h-14 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6 md:h-16"
            >
                <div class="flex min-w-0 items-center gap-4">
                    <Link
                        :href="dashboard()"
                        class="inline-flex min-w-0 items-center gap-2"
                    >
                        <span
                            class="flex size-8 shrink-0 items-center justify-center rounded bg-primary text-primary-foreground"
                            aria-hidden="true"
                        >
                            <AppLogoIcon class="size-[18px]" />
                        </span>
                        <div class="flex min-w-0 flex-col">
                            <span
                                class="font-display text-base leading-none font-semibold text-foreground"
                            >
                                Recomenda
                            </span>
                            <span
                                v-if="organizationName"
                                class="truncate text-xs font-medium text-muted-foreground sm:hidden"
                            >
                                {{ organizationName }}
                            </span>
                        </div>
                    </Link>

                    <span
                        v-if="organizationName"
                        class="hidden items-center gap-1.5 rounded-full border border-border bg-muted px-2.5 py-1 sm:inline-flex"
                    >
                        <span
                            class="size-2 rounded-full"
                            style="background-color: var(--brand-secondary)"
                            aria-hidden="true"
                        />
                        <span class="text-xs font-medium text-muted-foreground">
                            {{ organizationName }}
                        </span>
                    </span>
                </div>

                <nav
                    aria-label="Navegação principal"
                    class="hidden items-center gap-1 md:flex"
                >
                    <Link
                        v-for="item in navItems"
                        :key="item.title"
                        :href="item.href"
                        :aria-current="
                            isCurrentOrParentUrl(item.href) ? 'page' : undefined
                        "
                        :class="[
                            'inline-flex items-center gap-1.5 rounded px-3 py-2 text-sm font-semibold transition-colors duration-150',
                            isCurrentOrParentUrl(item.href)
                                ? 'bg-primary/10 text-primary dark:bg-primary/15'
                                : 'text-muted-foreground hover:bg-muted hover:text-foreground',
                        ]"
                    >
                        <component
                            :is="item.icon"
                            class="size-4 shrink-0"
                            aria-hidden="true"
                        />
                        <span>{{ item.title }}</span>
                    </Link>
                </nav>

                <div class="flex shrink-0 items-center gap-2">
                    <button
                        type="button"
                        @click="toggleTheme"
                        aria-label="Alternar tema claro e escuro"
                        class="inline-flex items-center justify-center rounded border border-border p-2 text-muted-foreground transition-colors duration-150 hover:bg-muted hover:text-foreground"
                    >
                        <Sun
                            v-if="resolvedAppearance === 'dark'"
                            class="size-4"
                        />
                        <Moon v-else class="size-4" />
                    </button>

                    <DropdownMenu v-if="user">
                        <DropdownMenuTrigger as-child>
                            <button
                                type="button"
                                class="inline-flex items-center gap-2 rounded-full border border-border bg-muted p-1 transition-colors duration-150 hover:border-primary md:pr-3"
                            >
                                <span
                                    :class="[
                                        'inline-flex size-7 items-center justify-center rounded-full text-xs font-semibold',
                                        isAdmin
                                            ? 'bg-primary/15 text-primary'
                                            : 'bg-[#86F2E4]/60 text-[#006A61] dark:bg-[#29A195]/25 dark:text-[#6BD8CB]',
                                    ]"
                                >
                                    {{ getInitials(user.name) }}
                                </span>
                                <span
                                    class="hidden text-xs font-medium text-foreground md:inline"
                                >
                                    {{ user.name }}
                                </span>
                            </button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" class="w-56">
                            <UserMenuContent :user="user" />
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </div>

            <nav
                aria-label="Navegação principal"
                class="flex items-center gap-1 overflow-x-auto px-4 pb-2 md:hidden"
            >
                <Link
                    v-for="item in navItems"
                    :key="`mobile-${item.title}`"
                    :href="item.href"
                    :aria-current="
                        isCurrentOrParentUrl(item.href) ? 'page' : undefined
                    "
                    :class="[
                        'inline-flex shrink-0 items-center gap-1.5 rounded px-3 py-1.5 text-xs font-semibold whitespace-nowrap transition-colors duration-150',
                        isCurrentOrParentUrl(item.href)
                            ? 'bg-primary/10 text-primary dark:bg-primary/15'
                            : 'text-muted-foreground hover:bg-muted hover:text-foreground',
                    ]"
                >
                    <component
                        :is="item.icon"
                        class="size-3.5 shrink-0"
                        aria-hidden="true"
                    />
                    <span>{{ item.title }}</span>
                </Link>
            </nav>
        </header>

        <main
            class="mx-auto flex w-full max-w-6xl flex-1 flex-col gap-6 px-4 py-5 sm:px-6 sm:py-6"
        >
            <slot />
        </main>

        <Toaster />
    </div>
</template>
