/**
 * 詢價表單的必填檢查（render.php 的表單設了 novalidate，不用瀏覽器預設提示）：
 * 送出時逐一檢查必填欄位，未填或 Email 格式錯誤就把框線變紅（aria-invalid）並在欄位下方顯示提示，
 * 游標移到第一個有問題的欄位；改正後提示立即消失。伺服器端仍會再驗證一次（chln_handle_inquiry）。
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

	form.addEventListener( 'submit', ( event ) => {
		const invalid = fields.filter( ( field ) => ! check( field ) );
		if ( invalid.length ) {
			event.preventDefault();
			invalid[ 0 ].focus();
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
