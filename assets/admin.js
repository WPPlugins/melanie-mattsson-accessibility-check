/* Accessibility Check admin: runs the check in small batches and fills in known problems. */
( function () {
	var data = window.mmaccAdmin;
	if ( ! data ) {
		return;
	}

	var button = document.getElementById( 'mmacc-scan' );
	var status = document.getElementById( 'mmacc-scan-status' );
	if ( button && status ) {
		button.addEventListener( 'click', function () {
			button.disabled = true;
			run( 0 );
		} );
	}

	function run( offset ) {
		var body = new FormData();
		body.append( 'action', 'mmacc_scan' );
		body.append( 'nonce', data.nonce );
		body.append( 'offset', offset );
		fetch( data.ajax, { method: 'POST', body: body, credentials: 'same-origin' } )
			.then( function ( r ) { return r.json(); } )
			.then( function ( r ) {
				if ( ! r || ! r.success ) {
					throw new Error( 'fail' );
				}
				status.textContent = data.i18n.progress.replace( '%1$d', r.data.done ).replace( '%2$d', r.data.total );
				if ( r.data.done < r.data.total ) {
					run( r.data.done );
				} else {
					status.textContent = data.i18n.done;
					window.location.reload();
				}
			} )
			.catch( function () {
				status.textContent = data.i18n.failed;
				button.disabled = false;
			} );
	}

	var fill = document.getElementById( 'mmacc-fill' );
	if ( fill ) {
		fill.addEventListener( 'click', function () {
			var lang = document.getElementById( 'mmacc-lang' ).value;
			var area = document.getElementById( 'mmacc-issues' );
			var note = document.getElementById( 'mmacc-fill-status' );
			var lines = data.lines[ lang ] || [];
			if ( ! lines.length ) {
				note.textContent = data.i18n.noLines;
				return;
			}
			var have = area.value.split( '\n' ).map( function ( l ) { return l.trim(); } );
			lines.forEach( function ( line ) {
				if ( have.indexOf( line ) === -1 ) {
					area.value = ( area.value.trim() ? area.value.trim() + '\n' : '' ) + line;
				}
			} );
			note.textContent = '';
			area.focus();
		} );
	}
} )();
