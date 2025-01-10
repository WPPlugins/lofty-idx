export default  {
    beforeMount(el, binding) {
        function clickHandler(e) {
            if (el.contains(e.target)) {
                return false;
            }
            if(e.outSideIgnore && e.outSideIgnore == binding.value){
                return ;
            }
            if (binding && binding.value) {
                binding.value(e);
            }
        }
        el.__vueClickOutside__ = clickHandler;
        document.addEventListener('click', clickHandler, false);
    },
    unmounted(el) {
        document.removeEventListener('click', el.__vueClickOutside__);
        delete el.__vueClickOutside__;
    }
};
