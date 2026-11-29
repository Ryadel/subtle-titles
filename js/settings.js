/**
 * Subtle Titles: tabs of the field form. Without JavaScript every section is shown, one after the other.
 */
( function () {
	'use strict';
	var nav = document.querySelector( '.subtle-titles-admin .st-tabs' );
	if ( ! nav ) {
		return;
	}
	var links = nav.querySelectorAll( '[data-st-tab]' );
	var sections = document.querySelectorAll( '.subtle-titles-admin .st-tab' );
	function show( id ) {
		Array.prototype.forEach.call( sections, function ( section ) {
			section.hidden = section.id !== 'st-tab-' + id;
		} );
		Array.prototype.forEach.call( links, function ( link ) {
			link.classList.toggle( 'nav-tab-active', link.getAttribute( 'data-st-tab' ) === id );
		} );
	}
	Array.prototype.forEach.call( document.querySelectorAll( '.subtle-titles-admin .st-tab-title' ), function ( title ) {
		title.hidden = true;
	} );
	Array.prototype.forEach.call( links, function ( link ) {
		link.addEventListener( 'click', function ( event ) {
			event.preventDefault();
			show( link.getAttribute( 'data-st-tab' ) );
		} );
	} );
	nav.hidden = false;
	// Start on the first tab.
	var start = links.length ? links[ 0 ].getAttribute( 'data-st-tab' ) : '';
	show( start );
}() );
