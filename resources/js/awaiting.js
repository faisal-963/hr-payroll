import { reactive } from 'vue';
import { api } from './api';

/** How many requests wait for this user's decision: the number in the menu. Null while it is not known. */
export const awaiting = reactive({ count: null });

export async function refreshAwaiting() {
    try {
        awaiting.count = (await api.get('/requests/count')).data.awaiting;
    } catch {
        // Only a badge: the page itself reports real loading problems.
    }
}
