import Toast from "./toast.vue";
export const showToast = (message = "", option={}) => {
  const {duration = 3000, err=false}=option
  const div = document.createElement("div");
  document.body.appendChild(div);
  setTimeout(() => {
    div.__vue_app__.unmount();
    document.body.removeChild(div);
  }, duration);
  const ins = createApp(Toast, { message, duration }).mount(div);
  ins.info(message, option);
  return ins;
};
