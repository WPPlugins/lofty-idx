export async function useFacebook(appId, callback = ()=>{}) {
    let user = null;
    // 后端用它校验身份（token 属于本站 app + /me 邮箱），只发邮箱不再能登录（ACS-3263）
    let accessToken = null;
    const promise = new Promise((resolve) => {
        if (window.FB) {
            resolve(window.FB);
            return;
        }
        window.fbAsyncInit = function () {
            window.FB.init({
                appId: appId,
                cookie: true,
                xfbml: true,
                version: 'v22.0'
            });
            resolve(window.FB);
        };
        (function(d, s, id){
            var js, fjs = d.getElementsByTagName(s)[0];
            if (d.getElementById(id)) {return;}
            js = d.createElement(s); js.id = id;
            js.src = "https://connect.facebook.net/en_US/sdk.js";
            fjs.parentNode.insertBefore(js, fjs);
        }(document, 'script', 'facebook-jssdk'));
    })
    promise.then(FB => {
        FB.getLoginStatus(({ status, authResponse }) => {
            if (status === 'connected') {
                accessToken = authResponse && authResponse.accessToken;
                FB.api('/me', 'GET', {
                        fields: 'picture,email,id,first_name,name,last_name'
                    },
                    res => {
                        if (!res.error) {
                            user = getUser(res)
                        }
                    }
                );
            }
        }, true);
        document.getElementById('fb-div').addEventListener('click',()=>{
            if (user) {
                // 页面停留期间 token 可能已刷新，取 SDK 当前的那份
                const auth = FB.getAuthResponse();
                user.token = (auth && auth.accessToken) || accessToken;
                callback(user)
            } else {
                FB.login(function(response) {
                        if (response.status === 'connected') {
                            accessToken = response.authResponse && response.authResponse.accessToken;
                            (function _getFaceBookAccount(max) {
                                if (max === 0) {
                                    user && callback(user)
                                    return;
                                }
                                FB.api(
                                    '/me', { fields: 'first_name, last_name, email'},
                                    function (res) {
                                        if (!res.first_name && !res.last_name) {
                                            _getFaceBookAccount(--max);
                                            return;
                                        }
                                        user = getUser(res)
                                        callback(user);
                                    }
                                );
                            })(10);
                        }
                    },
                    { scope: 'email' }
                )
            }
        })
    })

    function getUser(res) {
        return {
            account: res.email,
            firstName: res.first_name || '',
            lastName: res.last_name,
            from: 'FACEBOOK',
            token: accessToken
        }
    }
}