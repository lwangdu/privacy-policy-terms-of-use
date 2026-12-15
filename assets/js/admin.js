( function () {
	'use strict';

	const rows = document.getElementById( 'pptu-cookie-rows' );
	const template = document.getElementById( 'pptu-cookie-row-template' );
	const addButton = document.getElementById( 'pptu-add-cookie' );

	if ( ! rows || ! template || ! addButton ) {
		return;
	}

	const form = document.getElementById( 'pptu-options' );
	const nav = document.querySelector( '.pptu-dashboard nav' );
	const panels = Array.from( document.querySelectorAll( '.pptu-dashboard .pptu-admin-panel' ) );
	const tabs = panels.map( panel => {
		const link = document.createElement( 'a' );
		link.href = '#' + panel.id;
		link.className = 'nav-tab';
		link.textContent = panel.querySelector( 'h2' ).textContent;
		nav.appendChild( link );
		return link;
	} );

	function showPanel( id ) {
		const selected = panels.find( panel => panel.id === id ) || panels[ 0 ];
		panels.forEach( ( panel, index ) => {
			panel.hidden = selected !== panel;
			tabs[ index ].classList.toggle( 'nav-tab-active', ! panel.hidden );
			tabs[ index ].setAttribute( 'aria-current', panel.hidden ? 'false' : 'page' );
		} );
		form.hidden = selected.id === 'pptu-scanner';
	}
	nav.hidden = false;
	showPanel( location.hash.slice( 1 ) );
	window.addEventListener( 'hashchange', () => showPanel( location.hash.slice( 1 ) ) );
	form.addEventListener( 'invalid', event => {
		const panel = event.target.closest( 'section' );
		if ( panel && panel.hidden ) {
			showPanel( panel.id );
			history.replaceState( null, '', '#' + panel.id );
		}
	}, true );
	document.querySelector( '#pptu-scanner form' ).addEventListener( 'submit', event => {
		document.getElementById( 'pptu-progress' ).hidden = false;
		event.target.querySelector( '[type=submit]' ).disabled = true;
	} );

	const preview = document.getElementById( 'pptu-preview' );
	const banner = preview.querySelector( '.pptu-banner' );
	const value = key => form.elements.namedItem( 'pptu_settings[' + key + ']' ).value;
	function refresh() {
		banner.classList.toggle( 'pptu-banner--layout-box', value( 'banner_layout' ) === 'box' );
		preview.style.alignItems = value( 'banner_position' ) === 'top' ? 'flex-start' : 'flex-end';
		banner.querySelector( 'p' ).textContent = value( 'message' );
		[ 'background', 'text', 'accent' ].forEach( key =>
			banner.style.setProperty( '--pptu-' + key, value( key + '_color' ) )
		);
		const rgb = value( 'accent_color' ).slice( 1 ).match( /../g ).map( hex => {
			const c = parseInt( hex, 16 ) / 255;
			return c <= 0.04045 ? c / 12.92 : ( ( c + 0.055 ) / 1.055 ) ** 2.4;
		} );
		banner.style.setProperty( '--pptu-button-text', rgb[ 0 ] * 0.2126 + rgb[ 1 ] * 0.7152 + rgb[ 2 ] * 0.0722 > 0.179 ? '#000' : '#fff' );
		[ 'accept', 'reject', 'manage' ].forEach( ( key, i ) => {
			banner.querySelectorAll( 'span' )[ i ].textContent = value( key + '_label' );
		} );
		document.getElementById( 'pptu-count' ).textContent = Array.from( rows.rows ).filter( row => row.querySelector( 'input' ).value.trim() ).length;
		addButton.disabled = rows.rows.length >= 100;
	}
	function markDirty() {
		document.getElementById( 'pptu-unsaved' ).hidden = false;
		document.querySelector( '#pptu-scanner [type=submit]' ).disabled = true;
	}
	form.addEventListener( 'input', markDirty );
	form.addEventListener( 'input', refresh );
	refresh();

	addButton.addEventListener( 'click', () => {
		const index = Number.parseInt( rows.dataset.nextIndex, 10 ) || 0;
		const wrapper = document.createElement( 'tbody' );

		wrapper.innerHTML = template.innerHTML.replaceAll(
			'__INDEX__',
			String( index )
		);

		const row = wrapper.querySelector( 'tr' );

		if ( row ) {
			rows.appendChild( row );
			refresh();
			rows.dataset.nextIndex = String( index + 1 );
			row.querySelector( 'input' ).focus();
		}
	} );

	rows.addEventListener( 'click', ( event ) => {
		const button = event.target.closest( '.pptu-remove-cookie' );

		if ( button ) {
			button.closest( 'tr' ).remove();
			markDirty();
			refresh();
			addButton.focus();
		}
	} );
}() );
