<div
    x-data="{
        toasts: [],
        addToast(detail) {
            const id = Date.now() + Math.random();
            this.toasts.push({
                id,
                type: detail.type || 'info',
                title: detail.title || '',
                message: detail.message || '',
            });
            setTimeout(() => this.removeToast(id), detail.duration || 4500);
        },
        removeToast(id) {
            this.toasts = this.toasts.filter(t => t.id !== id);
        },
    }"
    x-init="@if (session()->has('notify')) addToast(@js(session('notify'))) @endif"
    x-on:notify.window="addToast($event.detail)"
    class="pointer-events-none fixed inset-x-0 top-4 z-[60] flex flex-col items-center gap-2 px-4 sm:items-end sm:px-6"
    aria-live="polite"
    aria-atomic="true"
>
    <template x-for="toast in toasts" :key="toast.id">
        <div
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 translate-y-2"
            class="pointer-events-auto w-full max-w-sm animate-slide-up rounded-[var(--radius-lg)] border bg-white shadow-elevated dark:bg-slate-900"
            :class="{
                'border-sky-200 dark:border-sky-900/50': toast.type === 'info',
                'border-green-200 dark:border-green-900/50': toast.type === 'success',
                'border-amber-200 dark:border-amber-900/50': toast.type === 'warning',
                'border-red-200 dark:border-red-900/50': toast.type === 'danger',
            }"
        >
            <div class="flex items-start gap-3 p-4">
                <div class="mt-0.5 shrink-0">
                    <span x-show="toast.type === 'info'" class="text-sky-500">
                        <x-heroicon-o-information-circle class="h-5 w-5" />
                    </span>
                    <span x-show="toast.type === 'success'" class="text-success" x-cloak>
                        <x-heroicon-o-check-circle class="h-5 w-5" />
                    </span>
                    <span x-show="toast.type === 'warning'" class="text-warning" x-cloak>
                        <x-heroicon-o-exclamation-triangle class="h-5 w-5" />
                    </span>
                    <span x-show="toast.type === 'danger'" class="text-danger" x-cloak>
                        <x-heroicon-o-x-circle class="h-5 w-5" />
                    </span>
                </div>

                <div class="min-w-0 flex-1">
                    <p x-show="toast.title" x-text="toast.title" class="text-sm font-semibold text-text-primary dark:text-white"></p>
                    <p x-show="toast.message" x-text="toast.message" class="text-sm text-text-secondary"></p>
                </div>

                <button
                    type="button"
                    class="ds-focus shrink-0 rounded-md p-1 text-text-secondary transition hover:bg-slate-100 dark:hover:bg-slate-800"
                    @click="removeToast(toast.id)"
                    aria-label="Tutup"
                >
                    <x-heroicon-o-x-mark class="h-4 w-4" />
                </button>
            </div>
        </div>
    </template>
</div>
