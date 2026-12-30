import util from "@/util/index.js";

// Same reCAPTCHA v3 site key as the Lofty website (site-cms common/register/recaptcha.js):
// homethy verifies the token with the matching secret (google_recaptcha_secret_key).
// A site key is public by design; the secret never leaves the backend.
const SITE_KEY = '6Lf21EksAAAAAMIg0YOBDMFKJs5_avo_v9MaAb2Y';
const LOAD_TIMEOUT_MS = 10000;

// The header homethy reads (RegisterRecaptchaVerificationChain). Not recaptcha_token:
// nginx drops header names with underscores by default (VRP-320).
export const RECAPTCHA_HEADER = 'X-Recaptcha-Token';

let loadPs = null;

function loadRecaptcha() {
    if (!loadPs) {
        const url = `https://www.google.com/recaptcha/api.js?render=${SITE_KEY}`;
        // util.addScript never settles when the script fails to load (blocked by an ad
        // blocker or a site CSP), so a timeout keeps registration from hanging forever.
        loadPs = Promise.race([
            util.addScript(url).then(() => new Promise((resolve) => window.grecaptcha.ready(resolve))),
            new Promise((resolve) => setTimeout(resolve, LOAD_TIMEOUT_MS)),
        ]);
    }
    return loadPs;
}

/**
 * A fresh reCAPTCHA v3 token, or '' when reCAPTCHA cannot run in this browser.
 * Tokens are single-use and expire after 2 minutes, so get one right before each request.
 */
export async function getRecaptchaToken(action = 'submit') {
    try {
        await loadRecaptcha();
        if (!window.grecaptcha?.execute) {
            console.error('[lofty-idx] reCAPTCHA not available');
            return '';
        }
        return (await window.grecaptcha.execute(SITE_KEY, { action })) || '';
    } catch (e) {
        console.error('[lofty-idx] reCAPTCHA token failed', e);
        return '';
    }
}

/**
 * Request headers carrying a reCAPTCHA token for the register endpoints. Without a token the
 * request still goes out: the backend decides (it rejects it while
 * google_recaptcha_token_required is on).
 */
export async function recaptchaHeaders(action = 'submit') {
    const token = await getRecaptchaToken(action);
    return token ? { [RECAPTCHA_HEADER]: token } : {};
}
