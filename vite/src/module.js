export function createModule (moduleId) {
    return {
        id: moduleId,
        $: (selector) => {
            const container = document.getElementById(moduleId);
            return container.querySelector(selector);
        },
        $all: (selector) => {
            const container = document.getElementById(moduleId);
            return container.querySelectorAll(selector);
        },
        getModuleData() {
            const container = document.getElementById(moduleId);
            const input = container.querySelector('input#lofty-data')
            let res = {}
            if(input && input.value) {
                try {
                    res = JSON.parse(input.value)
                } catch (e) {
                    return {}
                }
            }
            return res
        }
    }
}