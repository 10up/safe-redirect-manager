( function ( $ ) {
	$( function () {
		const wpInlineEditor = inlineEditPost.edit;

		inlineEditPost.edit = function ( id ) {
			wpInlineEditor.apply( this, arguments );

			let postId = 0;
			if ( typeof id === 'object' ) {
				postId = parseInt( this.getId( id ) );
			}

			if ( postId !== 0 ) {
				const editRow = $( '#edit-' + postId );
				const postRow = $( '#post-' + postId );

				const statusCode = $(
					'.srm_redirect_rule_status_code',
					postRow
				).text();
				const forceHttps = $(
					'.srm_redirect_rule_force_https',
					postRow
				).text();

				$(
					'select[name="srm_redirect_rule_status_code"]',
					editRow
				).val( statusCode );
				if ( 'x' !== forceHttps ) {
					$(
						'input[name="srm_redirect_rule_force_https"]',
						editRow
					).prop( 'checked', true );
				}
			}
		};
	} );
} )( jQuery );
