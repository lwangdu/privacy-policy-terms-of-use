( function () {
	'use strict';

	const config = window.pptuConsentSettings;

	if ( ! config ) {
		return;
	}

	const categories = [ 'functional', 'analytics', 'marketing' ];
	const banner = document.getElementById( 'pptu-banner' );
	const dialog = document.getElementById( 'pptu-dialog' );
	const form = document.getElementById( 'pptu-preferences-form' );
	const reopen = document.getElementById( 'pptu-reopen' );

	if ( ! banner || ! dialog || ! form || ! reopen ) {
		return;
	}

	const gpc = config.respectGpc && ( Boolean( config.serverGpc ) || true === navigator.globalPrivacyControl );
	const sale = form.elements.namedItem( 'sale' );
	const sensitive = form.elements.namedItem( 'sensitive' );
	const pending = new Map();
	let active;

	function getCookie() {
		const prefix = `${ config.cookieName }=`;
		const value = document.cookie
			.split( ';' )
			.map( ( part ) => part.trim() )
			.find( ( part ) => part.startsWith( prefix ) );

		if ( ! value ) {
			return null;
		}

		try {
			const consent = JSON.parse(
				decodeURIComponent( value.substring( prefix.length ) )
			);

			if (
				! consent ||
				( consent.policy !== String( config.policy ) && ! consent.sale && ! consent.sensitive && ! consent.gpc ) ||
				! Number.isFinite( Date.parse( consent.created ) ) ||
				Date.parse( consent.created ) > Date.now() + 60000 ||
				Date.now() - Date.parse( consent.created ) >= Number( config.maxAge ) * 1000 ||
				( consent.revision !== config.revision && ! consent.sale && ! consent.sensitive && ! consent.gpc ) ||
				! consent.categories ||
				! categories.every( key => typeof consent.categories[ key ] === 'boolean' )
			) {
				return null;
			}

			if ( consent.sale || consent.sensitive || consent.gpc ) {
				consent.categories = allOptional( false );
			}
			return consent;
		} catch ( error ) {
			return null;
		}
	}

	function setCookie( consent ) {
		let cookie = `${ config.cookieName }=${ encodeURIComponent(
			JSON.stringify( consent )
		) }; path=${ config.cookiePath }; max-age=${ config.maxAge }; SameSite=Lax`;

		if ( config.secure ) {
			cookie += '; Secure';
		}

		document.cookie = cookie;
	}

	function allOptional( enabled ) {
		return categories.reduce( ( choices, category ) => {
			choices[ category ] = enabled;
			return choices;
		}, {} );
	}

	function formChoices() {
		return categories.reduce( ( choices, category ) => {
			const field = form.elements.namedItem( category );
			choices[ category ] = Boolean( field && field.checked );
			return choices;
		}, {} );
	}

	function restrictions() {
		return {
			sale: sale && ! gpc ? sale.checked : Boolean( active?.sale ),
			sensitive: sensitive ? sensitive.checked : Boolean( active?.sensitive ),
		};
	}

	function updateForm( consent ) {
		const flags = restrictions();
		const restricted = gpc || flags.sale || flags.sensitive;
		categories.forEach( ( category ) => {
			const field = form.elements.namedItem( category );
			if ( field ) {
				field.disabled = restricted;
				field.checked = ! restricted && Boolean(
					consent && consent.categories[ category ]
				);
			}
		} );
	}

	function activateOptionalContent( consent ) {
		document
			.querySelectorAll( 'script[type="text/plain"][data-pptu-category]' )
			.forEach( ( template ) => {
				const category = template.dataset.pptuCategory;

				if (
					template.dataset.pptuActivated ||
					! ( template.dataset.pptuRequired || category ).split( ',' ).every(
						key => categories.includes( key ) && consent.categories[ key ] === true
					)
				) {
					return;
				}

				template.dataset.pptuActivated = 'true';
				const group = template.dataset.pptuGroup || category;
				const ready = pending.get( group ) || Promise.resolve();
				pending.set( group, ready.then( () => {
					if ( ! ( template.dataset.pptuRequired || category ).split( ',' ).every( key => active.categories[ key ] === true ) ) {
						return;
					}
					const script = document.createElement( 'script' );

					Array.from( template.attributes ).forEach( ( attribute ) => {
						if (
							'type' !== attribute.name &&
							! attribute.name.startsWith( 'data-pptu-' )
						) {
							script.setAttribute( attribute.name, attribute.value );
						}
					} );

					if ( template.dataset.pptuOriginalType ) {
						script.type = template.dataset.pptuOriginalType;
					}

					if ( ! template.hasAttribute( 'async' ) ) {
						script.async = false;
					}

					script.textContent = template.textContent;
					if ( template.nonce ) {
						script.nonce = template.nonce;
					}
					const loaded = script.src || script.type === 'module' ?
						new Promise( resolve => {
							script.onload = resolve;
							script.onerror = resolve;
						} ) : undefined;
					template.replaceWith( script );
					return loaded;
				} ) );
			} );

		document
			.querySelectorAll( 'iframe[data-pptu-src][data-pptu-category]' )
			.forEach( ( iframe ) => {
				const category = iframe.dataset.pptuCategory;

				if (
					iframe.dataset.pptuActivated ||
					! categories.includes( category ) || consent.categories[ category ] !== true
				) {
					return;
				}

				iframe.src = iframe.dataset.pptuSrc;
				iframe.title = iframe.dataset.pptuActiveTitle;
				iframe.removeAttribute( 'srcdoc' );
				iframe.dataset.pptuActivated = 'true';
			} );
	}

	function hasRevokedChoice( previous, choices ) {
		return Boolean(
			previous &&
			categories.some(
				( category ) =>
					previous.categories[ category ] && ! choices[ category ]
			)
		);
	}

	function clearRevokedCookies( choices ) {
		const names = document.cookie.split( ';' ).map( part => part.trim().split( '=' )[ 0 ] );
		for ( const rule of config.cleanup || [] ) {
			if ( choices[ rule.category ] ) {
				continue;
			}
			const domain = rule.domain.replace( /^\./, '' ).toLowerCase();
			if ( domain && domain !== location.hostname && ! location.hostname.endsWith( '.' + domain ) ) {
				continue;
			}
			for ( const name of names ) {
				if ( name === config.cookieName || /^(wordpress|wp-|woocommerce|PHPSESSID)/i.test( name ) ||
					! /^[a-zA-Z0-9_.-]+$/.test( name ) ) {
					continue;
				}
				const match = rule.name.endsWith( '*' ) ?
					name.startsWith( rule.name.slice( 0, -1 ) ) : name === rule.name;
				if ( match ) {
					for ( const path of new Set( [ '/', config.cookiePath ] ) ) {
						const expired = name + '=; Max-Age=0; Path=' + path + ( config.secure ? '; Secure' : '' );
						document.cookie = expired;
						document.cookie = expired + '; Domain=' + ( domain || location.hostname );
					}
				}
			}
		}
	}

	function saveChoices( choices, initial = false, source = 'preferences' ) {
		const previous = active;
		const flags = initial || ( source === 'reject' && ! dialog.open ) ?
			{ sale: Boolean( previous?.sale ), sensitive: Boolean( previous?.sensitive ) } : restrictions();
		if ( gpc || flags.sale || flags.sensitive ) {
			choices = allOptional( false );
		}
		const consent = {
			policy: String( config.policy ),
			version: config.version,
			revision: config.revision,
			source: initial ? 'gpc' : source,
			gpc: Boolean( gpc ),
			...flags,
			created: new Date().toISOString(),
			categories: choices,
		};

		active = consent;
		setCookie( consent );
		banner.hidden = true;
		reopen.hidden = false;

		if ( dialog.open ) {
			closeDialog();
			reopen.focus();
		}

		window.dispatchEvent(
			new CustomEvent( 'pptu:consent', { detail: consent } )
		);

		clearRevokedCookies( choices );
		if ( ! initial && hasRevokedChoice( previous, choices ) ) {
			window.location.reload();
			return;
		}

		activateOptionalContent( consent );
	}

	function openDialog() {
		if ( sale ) {
			sale.disabled = Boolean( gpc );
			sale.checked = Boolean( gpc || active?.sale );
			sensitive.checked = Boolean( active?.sensitive );
		}
		updateForm( active );
		if ( 'function' === typeof dialog.showModal ) {
			dialog.showModal();
		} else {
			dialog.setAttribute( 'open', '' );
		}
	}

	function closeDialog() {
		if ( 'function' === typeof dialog.close ) {
			dialog.close();
		} else {
			dialog.removeAttribute( 'open' );
		}
	}

	form.addEventListener( 'change', event => {
		if ( event.target === sale || event.target === sensitive ) {
			updateForm( { categories: formChoices() } );
		}
	} );

	document.addEventListener( 'click', ( event ) => {
		const button = event.target.closest( '[data-pptu-action]' );

		if ( ! button ) {
			return;
		}

		switch ( button.dataset.pptuAction ) {
			case 'privacy':
				openDialog();
				sale?.focus();
				break;
			case 'accept':
				saveChoices( allOptional( true ), false, 'accept' );
				break;
			case 'reject':
				saveChoices( allOptional( false ), false, 'reject' );
				break;
			case 'manage':
				openDialog();
				break;
			case 'close':
				closeDialog();
				break;
		}
	} );

	form.addEventListener( 'submit', ( event ) => {
		event.preventDefault();
		saveChoices( formChoices() );
	} );

	dialog.addEventListener( 'cancel', ( event ) => {
		event.preventDefault();
		closeDialog();
	} );

	dialog.addEventListener( 'keydown', ( event ) => {
		if ( 'Escape' === event.key ) {
			event.preventDefault();
			closeDialog();
		}
	} );

	active = getCookie();
	if ( ! active ) {
		clearRevokedCookies( allOptional( false ) );
	}
	if ( gpc ) {
		document.getElementById( 'pptu-gpc' ).hidden = false;
		if ( ! active || ! active.gpc || categories.some( key => active.categories[ key ] ) ) {
			saveChoices( allOptional( false ), true );
			return;
		}
	}

	if ( active ) {
		clearRevokedCookies( active.categories );
		reopen.hidden = false;
		activateOptionalContent( active );
	} else {
		banner.hidden = false;
	}
}() );
