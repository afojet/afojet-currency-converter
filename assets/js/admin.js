/* Afojet Currency Converter – admin currency table. */
( function () {
	'use strict';

	var table = document.querySelector( '.afojcc-currencies' );
	var tpl = document.getElementById( 'afojcc-row-template' );
	var addBtn = document.querySelector( '.afojcc-add' );
	if ( ! table || ! tpl || ! addBtn ) {
		return;
	}
	var body = table.querySelector( 'tbody' );
	var counter = body.querySelectorAll( '.afojcc-row' ).length;

	addBtn.addEventListener( 'click', function () {
		var holder = document.createElement( 'tbody' );
		holder.innerHTML = tpl.innerHTML.replace( /__i__/g, 'n' + counter++ );
		var row = holder.querySelector( 'tr' );
		body.appendChild( row );
		var select = row.querySelector( 'select' );
		if ( select ) {
			select.focus();
		}
	} );

	body.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest ? e.target.closest( '.afojcc-remove' ) : null;
		if ( btn ) {
			btn.closest( 'tr' ).remove();
		}
	} );
} )();
