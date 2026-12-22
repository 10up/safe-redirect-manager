( function ( $ ) {
	$( '#srm-export-format' ).on( 'change', function () {
		const urls =
			window.srmExport && window.srmExport.urls
				? window.srmExport.urls
				: {};
		const url = urls[ $( this ).val() ];

		if ( url ) {
			$( '#srm-export-btn' ).attr( 'href', url );
		}
	} );
} )( jQuery );
