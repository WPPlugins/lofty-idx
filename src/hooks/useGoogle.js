import util from "@/util/index.js";
export async function useGoogle(clientId , callback = ()=>{}) {
    await util.addScript(LoftyIdxUtils.public_url("js/google.client.js"), true);
    google.accounts.id.initialize({
        client_id: clientId,
        callback: handleGoogleLoginResponse
    });
    google.accounts.id.renderButton(
        document.getElementById('gmail-div'),
        { type: 'icon', shape: 'circle', size: 'medium', width: '30' }
    );

    function handleGoogleLoginResponse(response) {
        const responsePayload = decodeJwtResponse(response.credential);
        const user = {
            account: responsePayload.email,
            firstName: responsePayload.given_name,
            lastName: responsePayload.family_name,
            from: 'GOOGLE',
            // 后端用它校验身份（签名 + aud=本站 client），只发邮箱不再能登录（ACS-3263）
            token: response.credential
        }
        callback && callback(user);
    }

    function decodeJwtResponse(token) {
        const base64Url = token.split('.')[1];
        const base64 = base64Url.replace(/-/g, '+').replace(/_/g, '/');
        const jsonPayload = decodeURIComponent(atob(base64).split('').map(function(c) {
            return '%' + ('00' + c.charCodeAt(0).toString(16)).slice(-2);
        }).join(''));
        return JSON.parse(jsonPayload);
    }

}