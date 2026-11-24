/**
 * 詢價表單的必填檢查（render.php 的表單設了 novalidate，不用瀏覽器預設提示）：
 * 送出時逐一檢查必填欄位，未填或 Email 格式錯誤就把框線變紅（aria-invalid）並在欄位下方顯示提示，
 * 游標移到第一個有問題的欄位；改正後提示立即消失。有 Cloudflare Turnstile 時，還沒完成驗證也先不送出。
 * 伺服器端仍會再驗證一次（外掛「詢價表單」）。
 */
const form = document.querySelector( '.inquiry-form[novalidate]' );

if ( form ) {
	const messageFor = ( field ) =>
		field.validity.typeMismatch ? form.dataset.emailError : form.dataset.requiredError;

	const setError = ( field, message ) => {
		const error = document.getElementById( `${ field.id }-error` );
		if ( message ) {
			field.setAttribute( 'aria-invalid', 'true' );
		} else {
			field.removeAttribute( 'aria-invalid' );
		}
		if ( error ) {
			error.textContent = message;
			error.hidden = ! message;
		}
	};

	// 只有空白字元也算未填（伺服器端會去掉前後空白）.
	const check = ( field ) => {
		const valid = field.value.trim() !== '' && field.checkValidity();
		setError( field, valid ? '' : messageFor( field ) );
		return valid;
	};

	const fields = [ ...form.querySelectorAll( '.inquiry-input[required]' ) ];

	// Cloudflare Turnstile（外掛有設定金鑰時才有 .inquiry-captcha）：token 是空的代表還沒完成驗證，先不送出，
	// 免得送到伺服器才失敗、填好的內容被清掉。Cloudflare 的 JS 沒載入（沒有 token 欄位）時照常送出，交給伺服器判斷.
	const captcha = form.querySelector( '.inquiry-captcha' );
	let captchaError;
	const captchaPending = () => {
		const token = captcha?.querySelector(
			'[name="cf-turnstile-response"]'
		);
		const pending = !! token && token.value === '';
		if ( pending && ! captchaError ) {
			captchaError = document.createElement( 'p' );
			captchaError.className = 'inquiry-error';
			captchaError.setAttribute( 'role', 'alert' );
			captcha.append( captchaError );
		}
		if ( captchaError ) {
			captchaError.textContent = pending ? form.dataset.captchaError : '';
			captchaError.hidden = ! pending;
		}
		return pending;
	};

	form.addEventListener( 'submit', ( event ) => {
		const invalid = fields.filter( ( field ) => ! check( field ) );
		if ( invalid.length ) {
			event.preventDefault();
			invalid[ 0 ].focus();
			captchaPending();
		} else if ( captchaPending() ) {
			event.preventDefault();
		}
	} );

	// 已標示錯誤的欄位：輸入時重新檢查，改正就移除紅框.
	fields.forEach( ( field ) => {
		field.addEventListener( 'input', () => {
			if ( field.hasAttribute( 'aria-invalid' ) ) {
				check( field );
			}
		} );
	} );
}
