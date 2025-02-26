const store = {}
function createStore(module) {
    const data = module.getModuleData()
    const state = {
        module,
    }
    const methods = {}
    return {
        ...state,
        ...methods,
    }
}
export function initStore(module) {
    store[module.id] = createStore(module)
}

export default store