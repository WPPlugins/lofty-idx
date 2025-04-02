import Confirm from '@/components/pop/confirm.vue';

export function useConfirm() {
    function confirm(options) {
        const div = document.createElement('div')
        document.body.appendChild(div)
        createApp(Confirm, { ...options }).mount(div)
    }

    return {
        confirm
    }
}