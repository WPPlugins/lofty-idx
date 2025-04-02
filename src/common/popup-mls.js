import { useConfirm } from '@/hooks/useConfirm.js';
import { getStorage, setStorage } from "@/util/index.js";

const { confirm } = useConfirm()
const mlsMap = getStorage('lofty-mls-map') || {}

/**
 * mls合规弹窗的逻辑
 **/
export default function showMlsPop(mls) {
    if(mlsMap[mls.id]) {
        return
    }
    if(mls.popUpTitle || mls.popUpContent) {
        mlsMap[mls.id] = true
        confirm({
            title: mls.popUpTitle,
            content: mls.popUpContent,
            onConfirm:()=> {
                mlsMap[mls.id] = true
                setStorage('lofty-mls-map', mlsMap)
            },
            confirmButtonText: 'I ACCEPT',
            showCancelButton: false,
            showClose: false,
            type: 'normal'
        })
    }
}