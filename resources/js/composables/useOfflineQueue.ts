import { computed, onMounted, onUnmounted, ref } from 'vue';

export type OfflineResponsePayload = {
    score: number;
    attendant_id: number | null;
    comment: string | null;
    client_created_at: string;
};

export function useOfflineQueue(token: string) {
    const storageKey = `recomenda:kiosk:${token}:queue`;
    const isOnline = ref(
        typeof navigator !== 'undefined' ? navigator.onLine : true,
    );
    const syncing = ref(false);
    const queue = ref<OfflineResponsePayload[]>(readQueue());

    let retryTimer: number | null = null;

    function readQueue(): OfflineResponsePayload[] {
        if (typeof localStorage === 'undefined') {
            return [];
        }

        try {
            const raw = localStorage.getItem(storageKey);
            if (!raw) {
                return [];
            }

            const parsed = JSON.parse(raw);

            return Array.isArray(parsed) ? parsed : [];
        } catch {
            return [];
        }
    }

    function writeQueue(items: OfflineResponsePayload[]): void {
        queue.value = items;

        if (typeof localStorage === 'undefined') {
            return;
        }

        if (items.length === 0) {
            localStorage.removeItem(storageKey);
            return;
        }

        localStorage.setItem(storageKey, JSON.stringify(items));
    }

    async function postItem(item: OfflineResponsePayload): Promise<Response> {
        return fetch(`/api/v1/kiosk/${encodeURIComponent(token)}/responses`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
            },
            body: JSON.stringify(item),
        });
    }

    async function flush(): Promise<void> {
        if (syncing.value || !isOnline.value || queue.value.length === 0) {
            return;
        }

        syncing.value = true;

        try {
            while (queue.value.length > 0 && isOnline.value) {
                const current = queue.value[0];

                try {
                    const res = await postItem(current);

                    // Remove item on success or permanent client rejection (e.g. invalid attendant/collector).
                    if (res.ok || res.status === 404 || res.status === 422) {
                        writeQueue(queue.value.slice(1));
                        continue;
                    }

                    break;
                } catch {
                    break;
                }
            }
        } finally {
            syncing.value = false;
        }
    }

    async function sendOrQueue(
        payload: Omit<OfflineResponsePayload, 'client_created_at'>,
    ): Promise<{ queued: boolean }> {
        const item: OfflineResponsePayload = {
            ...payload,
            client_created_at: new Date().toISOString(),
        };

        if (isOnline.value) {
            try {
                const res = await postItem(item);

                if (res.ok) {
                    void flush();
                    return { queued: false };
                }

                if (res.status < 500 && res.status !== 429) {
                    throw new Error('Erro ao enviar avaliação.');
                }
            } catch (error) {
                if (
                    error instanceof Error &&
                    error.message === 'Erro ao enviar avaliação.'
                ) {
                    throw error;
                }
            }
        }

        writeQueue([...queue.value, item]);

        return { queued: true };
    }

    function handleOnline(): void {
        isOnline.value = true;
        void flush();
    }

    function handleOffline(): void {
        isOnline.value = false;
    }

    onMounted(() => {
        window.addEventListener('online', handleOnline);
        window.addEventListener('offline', handleOffline);

        if (isOnline.value && queue.value.length > 0) {
            void flush();
        }

        retryTimer = window.setInterval(() => {
            if (isOnline.value && queue.value.length > 0) {
                void flush();
            }
        }, 30_000);
    });

    onUnmounted(() => {
        window.removeEventListener('online', handleOnline);
        window.removeEventListener('offline', handleOffline);

        if (retryTimer !== null) {
            window.clearInterval(retryTimer);
            retryTimer = null;
        }
    });

    return {
        isOnline,
        syncing,
        pendingCount: computed(() => queue.value.length),
        sendOrQueue,
        flush,
    };
}
