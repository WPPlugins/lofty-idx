import Confirm from '@/components/pop/confirm.vue';

export function useConfirm() {
    function confirm({title, content, onConfirm, onCancel}) {
        const div = document.createElement('div')
        document.body.appendChild(div)
        createApp(Confirm, { title, content, onConfirm, onCancel }).mount(div)
    }

    return {
        confirm
    }
}