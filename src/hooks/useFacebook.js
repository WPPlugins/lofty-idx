export async function useFacebook(appId, callback = ()=>{}) {
    let user = null;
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
        FB.getLoginStatus(({ status }) => {
            if (status === 'connected') {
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
                callback(user)
            } else {
                FB.login(function(response) {
                        if (response.status === 'connected') {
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
            from: 'FACEBOOK'
        }
    }
}