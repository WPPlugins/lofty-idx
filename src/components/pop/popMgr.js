


const create = (popVue, args, context)=>{
    const div = document.createElement('div')
    document.body.appendChild(div)
    const app =  createApp(popVue, { ...args });
    if(context){
        // const vm = getCurrentInstance();
        // vm.appContext
        Object.assign(app._context, context)
    }
    const ins = app.mount(div)
    ins.app = app;
    ins.unMountSelf = ()=>{
        app.unmount();
        document.body.removeChild(div);
    }
    return ins;
}


export default {
    create,
}