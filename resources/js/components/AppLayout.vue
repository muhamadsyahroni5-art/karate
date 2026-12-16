<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import ConfirmDialog from '@/components/Ui/ConfirmDialog.vue';
import {
    Activity,
    AlertTriangle,
    Award,
    BarChart3,
    Bell,
    Building2,
    CheckCircle2,
    ClipboardList,
    Dumbbell,
    Info,
    LayoutDashboard,
    LogOut,
    Menu,
    Moon,
    Settings,
    SlidersHorizontal,
    Sun,
    Target,
    UserCog,
    Users,
    X,
} from 'lucide-vue-next';

const page = usePage();
const user = computed(() => page.props.auth?.user);
const role = computed(() => user.value?.role);
const isAdmin = computed(() => role.value === 'admin');
const isStaff = computed(() => ['admin', 'coach'].includes(role.value));

const sidebarOpen = ref(false);
const userMenuOpen = ref(false);
const dark = ref(false);

const navItems = computed(() => {
    if (!user.value) {
        return [];
    }

    const items = [{ label: 'Dasbor', routeName: 'dashboard', icon: LayoutDashboard }];

    if (isStaff.value) {
        items.push(
            { label: 'Atlet', routeName: 'athletes.index', icon: Users },
            { label: 'Input Massal', routeName: 'bulk-assessments.index', icon: ClipboardList },
            { label: 'Sesi Latihan', routeName: 'training-sessions.index', icon: Dumbbell },
            { label: 'Peringatan', routeName: 'alerts.index', icon: Bell, badge: 'alerts' },
        );
    }

    if (isAdmin.value) {
        items.push(
            { label: 'Indikator & Norma', routeName: 'indicators.index', icon: SlidersHorizontal },
            { label: 'Profil Radar', routeName: 'radar-profiles.index', icon: Target },
            { label: 'Pengguna', routeName: 'users.index', icon: UserCog },
            { label: 'Dojo', routeName: 'dojos.index', icon: Building2 },
        );
    }

    items.push({ label: 'Profil Saya', routeName: 'profile.edit', icon: Settings });

    return items;
});

const currentRouteName = computed(() => {
    try {
        return route().current();
    } catch {
        return '';
    }
});

function isActive(routeName) {
    const current = currentRouteName.value ?? '';
    const base = routeName.split('.')[0];

    return current === routeName || current.startsWith(base + '.');
}

const unreadAlerts = computed(() => page.props.unreadAlertsCount ?? 0);

const toasts = ref([]);
let toastId = 0;

function pushToast(type, message, downloadUrl = null) {
    const id = ++toastId;
    toasts.value.push({ id, type, message, downloadUrl });
    setTimeout(() => {
        toasts.value = toasts.value.filter((toast) => toast.id !== id);
    }, 6000);
}

watch(
    () => page.props.flash,
    (flash) => {
        if (!flash) {
            return;
        }

        if (flash.success) {
            pushToast('success', flash.success, flash.download_url ?? null);
        }

        if (flash.error) {
            pushToast('error', flash.error);
        }
    },
    { deep: true, immediate: true },
);

function applyTheme(value) {
    dark.value = value;
    document.documentElement.classList.toggle('dark', value);
    localStorage.setItem('karate-theme', value ? 'dark' : 'light');
}

function toggleTheme() {
    applyTheme(!dark.value);
}

onMounted(() => {
    dark.value = document.documentElement.classList.contains('dark');
});

function logout() {
    router.post(route('logout'));
}

function closeSidebar() {
    sidebarOpen.value = false;
}
</script>

<template>
    <div class="min-h-screen bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
        <!-- Overlay sidebar mobile -->
        <div
            v-if="sidebarOpen"
            class="fixed inset-0 z-30 bg-slate-950/50 backdrop-blur-sm lg:hidden"
            @click="closeSidebar"
        />

        <!-- Sidebar -->
        <aside
            class="fixed inset-y-0 left-0 z-40 flex w-72 flex-col border-r border-slate-200/80 bg-white transition-transform duration-200 dark:border-slate-800 dark:bg-slate-900 lg:translate-x-0"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        >
            <div class="flex h-16 items-center justify-between gap-2 border-b border-slate-100 px-5 dark:border-slate-800">
                <Link :href="route('dashboard')" class="flex items-center gap-3" @click="closeSidebar">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-teal-700 text-white shadow-sm dark:bg-teal-600">
                        <Award class="h-5 w-5" />
                    </span>
                    <span>
                        <span class="block text-sm font-extrabold tracking-tight text-slate-900 dark:text-white">Karate Statistik</span>
                        <span class="block text-[11px] font-medium text-slate-500 dark:text-slate-400">Pemantauan Atlet</span>
                    </span>
                </Link>
                <button
                    type="button"
                    class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 lg:hidden dark:hover:bg-slate-800"
                    @click="closeSidebar"
                >
                    <X class="h-5 w-5" />
                </button>
            </div>

            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
                <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Menu</p>
                <Link
                    v-for="item in navItems"
                    :key="item.routeName"
                    :href="route(item.routeName)"
                    class="group flex items-center justify-between gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition"
                    :class="
                        isActive(item.routeName)
                            ? 'bg-teal-50 text-teal-800 dark:bg-teal-950/60 dark:text-teal-300'
                            : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white'
                    "
                    @click="closeSidebar"
                >
                    <span class="flex items-center gap-3">
                        <component :is="item.icon" class="h-[18px] w-[18px]" />
                        {{ item.label }}
                    </span>
                    <span
                        v-if="item.badge === 'alerts' && unreadAlerts > 0"
                        class="rounded-full bg-rose-600 px-2 py-0.5 text-[11px] font-bold text-white"
                    >
                        {{ unreadAlerts }}
                    </span>
                </Link>
            </nav>

            <div class="border-t border-slate-100 p-4 dark:border-slate-800">
                <div class="rounded-xl bg-slate-50 p-3 text-xs text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                    <p class="font-semibold text-slate-700 dark:text-slate-200">{{ user?.name }}</p>
                    <p class="mt-0.5">{{ user?.role_label }}<span v-if="user?.dojo_name"> · {{ user?.dojo_name }}</span></p>
                </div>
            </div>
        </aside>

        <!-- Konten utama -->
        <div class="lg:pl-72">
            <header class="sticky top-0 z-20 flex h-16 items-center justify-between gap-3 border-b border-slate-200/80 bg-white/85 px-4 backdrop-blur dark:border-slate-800 dark:bg-slate-900/85 sm:px-6">
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        class="rounded-xl p-2 text-slate-600 hover:bg-slate-100 lg:hidden dark:text-slate-300 dark:hover:bg-slate-800"
                        aria-label="Buka menu"
                        @click="sidebarOpen = true"
                    >
                        <Menu class="h-5 w-5" />
                    </button>
                    <div class="hidden text-sm text-slate-500 dark:text-slate-400 sm:block">
                        Selamat datang, <span class="font-semibold text-slate-800 dark:text-slate-100">{{ user?.name }}</span>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <Link
                        v-if="isStaff"
                        :href="route('alerts.index')"
                        class="relative rounded-xl p-2 text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                        aria-label="Peringatan"
                    >
                        <Bell class="h-5 w-5" />
                        <span
                            v-if="unreadAlerts > 0"
                            class="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white"
                        >
                            {{ unreadAlerts }}
                        </span>
                    </Link>

                    <button
                        type="button"
                        class="rounded-xl p-2 text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                        :aria-label="dark ? 'Gunakan mode terang' : 'Gunakan mode gelap'"
                        @click="toggleTheme"
                    >
                        <Sun v-if="dark" class="h-5 w-5" />
                        <Moon v-else class="h-5 w-5" />
                    </button>

                    <div class="relative">
                        <button
                            type="button"
                            class="flex items-center gap-2 rounded-xl p-1.5 pr-2.5 transition hover:bg-slate-100 dark:hover:bg-slate-800"
                            @click="userMenuOpen = !userMenuOpen"
                        >
                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-teal-700 text-xs font-bold text-white dark:bg-teal-600">
                                {{ user?.name?.charAt(0)?.toUpperCase() }}
                            </span>
                            <span class="hidden text-left sm:block">
                                <span class="block max-w-32 truncate text-xs font-bold text-slate-800 dark:text-slate-100">{{ user?.name }}</span>
                                <span class="block text-[11px] text-slate-500 dark:text-slate-400">{{ user?.role_label }}</span>
                            </span>
                        </button>

                        <div
                            v-if="userMenuOpen"
                            class="absolute right-0 mt-2 w-56 overflow-hidden rounded-xl bg-white py-1 shadow-lg ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-slate-700"
                            @mouseleave="userMenuOpen = false"
                        >
                            <div class="border-b border-slate-100 px-4 py-2.5 dark:border-slate-800">
                                <p class="truncate text-sm font-semibold text-slate-800 dark:text-slate-100">{{ user?.name }}</p>
                                <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ user?.email }}</p>
                            </div>
                            <Link
                                :href="route('profile.edit')"
                                class="flex items-center gap-2 px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-slate-800"
                                @click="userMenuOpen = false"
                            >
                                <Settings class="h-4 w-4" /> Profil Saya
                            </Link>
                            <button
                                type="button"
                                class="flex w-full items-center gap-2 px-4 py-2.5 text-left text-sm text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-950/40"
                                @click="userMenuOpen = false; logout()"
                            >
                                <LogOut class="h-4 w-4" /> Keluar
                            </button>
                        </div>
                    </div>
                </div>
            </header>

            <main class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <slot />
            </main>
        </div>

        <!-- Toast flash -->
        <div class="pointer-events-none fixed right-4 top-20 z-[60] flex w-full max-w-sm flex-col gap-2">
            <TransitionGroup
                enter-active-class="transition duration-200 ease-out"
                enter-from-class="translate-y-2 opacity-0"
                leave-active-class="transition duration-150 ease-in"
                leave-to-class="translate-y-2 opacity-0"
            >
                <div
                    v-for="toast in toasts"
                    :key="toast.id"
                    class="pointer-events-auto flex items-start gap-3 rounded-xl p-4 shadow-lg ring-1"
                    :class="
                        toast.type === 'success'
                            ? 'bg-white text-emerald-800 ring-emerald-200 dark:bg-slate-900 dark:text-emerald-300 dark:ring-emerald-800'
                            : 'bg-white text-rose-800 ring-rose-200 dark:bg-slate-900 dark:text-rose-300 dark:ring-rose-800'
                    "
                >
                    <CheckCircle2 v-if="toast.type === 'success'" class="mt-0.5 h-5 w-5 shrink-0" />
                    <AlertTriangle v-else class="mt-0.5 h-5 w-5 shrink-0" />
                    <div class="min-w-0 flex-1 text-sm font-medium">
                        <p>{{ toast.message }}</p>
                        <a
                            v-if="toast.downloadUrl"
                            :href="toast.downloadUrl"
                            class="mt-1 inline-flex items-center gap-1 text-xs font-bold text-teal-700 underline dark:text-teal-300"
                        >
                            Unduh PDF
                        </a>
                    </div>
                    <button
                        type="button"
                        class="text-slate-400 hover:text-slate-600"
                        @click="toasts = toasts.filter((item) => item.id !== toast.id)"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </div>
            </TransitionGroup>
        </div>

        <!-- Dialog konfirmasi global -->
        <ConfirmDialog />
    </div>
</template>
