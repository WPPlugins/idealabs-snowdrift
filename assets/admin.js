/* Idealabs Snowdrift control panel */
( function () {
	var form = document.getElementById( 'nn-form' );
	if ( ! form ) return;
	form.querySelectorAll( '.nn-slider input' ).forEach( function ( r ) {
		r.addEventListener( 'input', function () { r.nextElementSibling.textContent = r.value + ( r.dataset.unit || '' ); } );
	} );
	// Changing the panel language saves and reloads the page in that language.
	var lang = document.getElementById( 'nn-lang' );
	if ( lang ) lang.addEventListener( 'change', function () { form.requestSubmit ? form.requestSubmit() : form.submit(); } );
} )();
