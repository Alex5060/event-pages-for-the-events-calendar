/**
 * Event page settings: section ordering and live warnings.
 */
( function ( $ ) {
	'use strict';

	var config = window.eptecSettings || {};
	var $page = $( '.eptec-settings' );
	var $sortable = $page.find( '.eptec-settings__table--sortable tbody' );

	function announce( message ) {
		$page.find( '[data-eptec-announce]' ).text( message );
	}

	function announceMove( $row ) {
		var rows = $sortable.children( 'tr' );
		var label = $row.find( '.eptec-settings__label' ).text();
		var template = ( config.moved && config.moved.position ) || '%1$s: %2$d / %3$d';

		announce(
			template
				.replace( '%1$s', label )
				.replace( '%2$d', rows.index( $row ) + 1 )
				.replace( '%3$d', rows.length )
		);
	}

	// Drag and drop.
	if ( $sortable.length && $.fn.sortable ) {
		$sortable.sortable( {
			axis: 'y',
			handle: '.eptec-settings__handle',
			helper: function ( event, $row ) {
				// Keep the cell widths while dragging.
				$row.children().each( function () {
					$( this ).width( $( this ).width() );
				} );
				return $row;
			},
			stop: function ( event, ui ) {
				ui.item.children().css( 'width', '' );
				announceMove( ui.item );
			}
		} );
	}

	// Arrow buttons, for keyboard and touch.
	$sortable.on( 'click', '[data-eptec-move]', function () {
		var $button = $( this );
		var $row = $button.closest( 'tr' );

		if ( 'up' === $button.data( 'eptecMove' ) ) {
			$row.prev().before( $row );
		} else {
			$row.next().after( $row );
		}

		// At either end the button is hidden: keep the focus on the other one.
		var $focus = $row.find( '[data-eptec-move="' + $button.data( 'eptecMove' ) + '"]' );

		if ( ! $focus.is( ':visible' ) || 'hidden' === $focus.css( 'visibility' ) ) {
			$focus = $row.find( '[data-eptec-move]' ).not( $focus );
		}

		$focus.trigger( 'focus' );
		announceMove( $row );
	} );

	// Dim the options of a disabled hero or sidebar.
	function refreshGroups() {
		$page.find( '[data-eptec-toggle]' ).each( function () {
			$page
				.find( '[data-eptec-group="' + $( this ).data( 'eptecToggle' ) + '"]' )
				.toggleClass( 'is-disabled', ! this.checked );
		} );
	}

	function visibleDevices( group, item ) {
		var devices = [];

		$page
			.find( '[data-eptec-item="' + group + ':' + item + '"] [data-eptec-device]:checked' )
			.each( function () {
				devices.push( $( this ).data( 'eptecDevice' ) );
			} );

		return devices;
	}

	// Same checks as EPTEC_Settings::get_gaps().
	function refreshGaps() {
		var hero = $page.find( '[data-eptec-toggle="hero"]' ).prop( 'checked' );
		var sidebar = $page.find( '[data-eptec-toggle="sidebar"]' ).prop( 'checked' );
		var checks = { date: [ 'date', 'datetime' ], venue: [ 'venue', 'venue' ] };
		var $gaps = $page.find( '.eptec-settings__gaps' ).empty();

		if ( ! hero && ! sidebar ) {
			return;
		}

		$.each( checks, function ( key, pair ) {
			var visible = [];
			var missing = [];

			if ( hero ) {
				visible = visible.concat( visibleDevices( 'hero', pair[ 0 ] ) );
			}

			if ( sidebar ) {
				visible = visible.concat( visibleDevices( 'sidebar', pair[ 1 ] ) );
			}

			$.each( config.devices || {}, function ( device, label ) {
				if ( -1 === visible.indexOf( device ) ) {
					missing.push( label );
				}
			} );

			if ( missing.length && config.messages && config.messages[ key ] ) {
				$( '<div class="notice notice-warning inline"><p></p></div>' )
					.find( 'p' )
					.text( config.messages[ key ].replace( '%s', missing.join( ', ' ) ) )
					.end()
					.appendTo( $gaps );
			}
		} );
	}

	$page.on( 'change', 'input', function () {
		refreshGroups();
		refreshGaps();
	} );

	refreshGroups();
}( jQuery ) );
