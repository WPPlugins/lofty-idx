export const isEmailValid = (email)=>{
    return /^([a-z0-9]+\+)?[a-z0-9.'\-_]+@[a-z0-9\-_]+\.[a-z0-9.\-]+$/i.test(email);
}

export const isPhoneValid = (phone)=>{
    return /^\d{3}-?\d{3}-?\d{4}$/.test(phone);
}

export const isPasswordValid = (password)=>{
    return /^[0-9a-zA-Z-/:;()$&@".,?!'[\]{}#%^*+=_|~<>€£¥·]{6,20}$/.test(password);
}
// 注册手机号输入过滤：只留数字、去前导 0、截 10 位并格式化为 xxx-xxx-xxxx
// 规则与 site-cms site/src/common/format/phone-format.js phoneInputEvent 保持一致
export const formatPhoneInput = (raw)=>{
    const digits = (raw || '').replace(/\D/g, '').replace(/^0+(?=\d)/, '').slice(0, 10);
    if (digits.length <= 3) return digits;
    if (digits.length <= 6) return `${digits.slice(0, 3)}-${digits.slice(3)}`;
    return `${digits.slice(0, 3)}-${digits.slice(3, 6)}-${digits.slice(6)}`;
}
// 提交前还原为纯数字：formatPhoneInput 只用于展示，后端手机号校验只认纯数字
export const toPhoneDigits = (phone)=>{
    return (phone || '').replace(/\D/g, '');
}
