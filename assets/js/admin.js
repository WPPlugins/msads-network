/**
 * MS Ads Network admin helpers: copy shortcode, confirm disconnect.
 *
 * @package MSAdsNetwork
 */

( function () {
	'use strict';
	var i18n = window.msadsNetAdmin || { copied: 'Copied', copy: 'Copy' };
	document.addEventListener(
		'click',
		function ( e ) {
			var copy = e.target.closest( '.msads-copy' );
			if ( copy ) {
				e.preventDefault();
				var text = copy.getAttribute( 'data-copy' ) || '';
				var done = function () {
					var old          = copy.textContent;
					copy.textContent = i18n.copied;
					setTimeout(
						function () {
							copy.textContent = old; },
						1500
					);
				};
				if ( navigator.clipboard && navigator.clipboard.writeText ) {
					navigator.clipboard.writeText( text ).then( done );
				} else {
					var ta   = document.createElement( 'textarea' );
					ta.value = text;
					document.body.appendChild( ta );
					ta.select();
					document.execCommand( 'copy' );
					document.body.removeChild( ta );
					done();
				}
			}
			var conf = e.target.closest( '.msads-confirm' );
			if ( conf && ! window.confirm( conf.getAttribute( 'data-confirm' ) || '' ) ) {
				e.preventDefault();
			}
		}
	);
}() );
