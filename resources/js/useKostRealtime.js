import { router, usePage } from '@inertiajs/vue3';
import { useEcho } from '@laravel/echo-vue';

/**
 * Subscribe to private kost events and reload only the affected Inertia props.
 *
 * @param {'owners'|'tenants'} audience
 * @param {string[]} entityTypes
 * @param {string[]} propsToReload
 */
export function useKostRealtime(audience, entityTypes, propsToReload) {
    const user = usePage().props.auth?.user;

    if (!user?.id) {
        return;
    }

    return useEcho(`${audience}.${user.id}`, '.kost.data.changed', (event) => {
        if (!entityTypes.includes(event.entityType)) {
            return;
        }

        router.reload({
            only: propsToReload,
            preserveScroll: true,
            preserveState: true,
        });
    });
}
