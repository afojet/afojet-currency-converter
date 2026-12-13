/* Afojet Currency Converter – storefront switcher. */
( function () {
	'use strict';

	// Cached mini-cart fragments were built in the old currency: drop them before switching.
	function clearFragments() {
		try {
			for ( var i = window.sessionStorage.length - 1; i >= 0; i-- ) {
				var key = window.sessionStorage.key( i );
				if ( key && ( key.indexOf( 'wc_fragments' ) === 0 || key.indexOf( 'wc_cart_hash' ) === 0 ) ) {
					window.sessionStorage.removeItem( key );
				}
			}
		} catch ( e ) {}
	}

	document.addEventListener( 'change', function ( e ) {
		var el = e.target;
		if ( ! el || ! el.classList || ! el.classList.contains( 'afojcc-switcher__select' ) ) {
			return;
		}
		var opt = el.options[ el.selectedIndex ];
		if ( opt && opt.getAttribute( 'data-url' ) ) {
			clearFragments();
			window.location.href = opt.getAttribute( 'data-url' );
		}
	} );

	document.addEventListener( 'click', function ( e ) {
		var a = e.target && e.target.closest ? e.target.closest( '.afojcc-switch-link' ) : null;
		if ( a ) {
			clearFragments();
		}
	} );
} )();
