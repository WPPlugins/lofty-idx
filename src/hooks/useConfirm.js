import Confirm from '@/components/pop/confirm.vue';
import PopMgr from '@/components/pop/popMgr.js';

export function useConfirm() {
    function confirm(options) {
        let ins;
        ins = PopMgr.create(Confirm, {
            ...options,
            onClose: () => ins?.unMountSelf(),
        });
    }

    return {
        confirm
    }
}
