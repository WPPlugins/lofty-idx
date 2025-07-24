import PopMgr from "@/components/pop/popMgr.js";
import Com from "./com.vue"

export default (mapPath)=>{
    let ins = null;
    let res = null;
    let ps = new Promise((resolve)=>{
        res = resolve;
    })
    function onClose(mapPath){
        ins.unMountSelf();
        res(mapPath);
    }
    ins = PopMgr.create(Com, {onClose});
    ins.open(mapPath);
    return ps;
}