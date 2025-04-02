const store = {}
function createStore(module) {
    const state = {
        module,
        condition: reactive({
            location: {}
        }),
        config: module.getModuleData()
    }
    return {
        ...state,
    }
}
export function initStore(module) {
    store[module.id] = createStore(module)
}

export default store