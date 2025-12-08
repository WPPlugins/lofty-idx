export const isEmailValid = (email)=>{
    return /^([a-z0-9]+\+)?[a-z0-9.'\-_]+@[a-z0-9\-_]+\.[a-z0-9.\-]+$/i.test(email);
}

export const isPhoneValid = (phone)=>{
    return /^\d{3}-?\d{3}-?\d{4}$/.test(phone);
}

export const isPasswordValid = (password)=>{
    return /^[0-9a-zA-Z-/:;()$&@".,?!'[\]{}#%^*+=_|~<>€£¥·]{6,20}$/.test(password);
}