const store = {}
function createStore(module) {
    const data = module.getModuleData()
    const state = {
        module,
        listingId: data.listingId,
        collectStatus: ref(data.collectStatus),
        previewPictures: reactive(data.previewPictures),
    }
    return {
        ...state
    }
}
export function initStore(module) {
    store[module.id] = createStore(module)
}

export default store