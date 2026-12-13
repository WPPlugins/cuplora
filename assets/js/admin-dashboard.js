/**
 * Cuplora dashboard chart: daily quizzes (bars) and revenue (line).
 *
 * Plain SVG, no external libraries.
 */
( function () {
	'use strict';

	var NS = 'http://www.w3.org/2000/svg';

	function svg( tag, attrs ) {
		var node = document.createElementNS( NS, tag );
		Object.keys( attrs || {} ).forEach( function ( key ) {
			node.setAttribute( key, attrs[ key ] );
		} );
		return node;
	}

	function niceMax( value ) {
		if ( value <= 0 ) {
			return 1;
		}
		var power = Math.pow( 10, Math.floor( Math.log10( value ) ) );
		var steps = [ 1, 2, 2.5, 5, 10 ];
		for ( var i = 0; i < steps.length; i++ ) {
			if ( steps[ i ] * power >= value ) {
				return steps[ i ] * power;
			}
		}
		return 10 * power;
	}

	function shortDate( iso ) {
		var parts = iso.split( '-' );
		var date = new Date( Date.UTC( +parts[ 0 ], +parts[ 1 ] - 1, +parts[ 2 ] ) );
		return date.toLocaleDateString( undefined, { month: 'short', day: 'numeric', timeZone: 'UTC' } );
	}

	function draw() {
		var host = document.getElementById( 'cuplora-chart' );
		var data = window.cuploraDashboard;
		if ( ! host || ! data || ! data.daily || ! data.daily.length ) {
			return;
		}

		var daily = data.daily;
		var width = Math.max( 320, host.clientWidth || 720 );
		var height = 260;
		var pad = { top: 16, right: 56, bottom: 28, left: 36 };
		var plotW = width - pad.left - pad.right;
		var plotH = height - pad.top - pad.bottom;

		var maxQ = niceMax( Math.max.apply( null, daily.map( function ( d ) { return d.quizzes; } ) ) );
		var maxR = niceMax( Math.max.apply( null, daily.map( function ( d ) { return d.revenue; } ) ) );
		var slot = plotW / daily.length;
		var barW = Math.max( 2, Math.min( 28, slot * 0.6 ) );

		var root = svg( 'svg', { viewBox: '0 0 ' + width + ' ' + height, preserveAspectRatio: 'none' } );

		// Grid and axis labels.
		for ( var g = 0; g <= 4; g++ ) {
			var y = pad.top + plotH - ( plotH * g ) / 4;
			root.appendChild( svg( 'line', { x1: pad.left, x2: width - pad.right, y1: y, y2: y, stroke: '#efe9e4', 'stroke-width': 1 } ) );

			var left = svg( 'text', { x: pad.left - 8, y: y + 4, 'text-anchor': 'end', 'font-size': 10, fill: '#8a817a' } );
			left.textContent = Math.round( ( maxQ * g ) / 4 );
			root.appendChild( left );

			var right = svg( 'text', { x: width - pad.right + 8, y: y + 4, 'text-anchor': 'start', 'font-size': 10, fill: '#8a817a' } );
			right.textContent = data.currency + Math.round( ( maxR * g ) / 4 );
			root.appendChild( right );
		}

		// Bars: quizzes.
		daily.forEach( function ( d, i ) {
			var h = ( d.quizzes / maxQ ) * plotH;
			var x = pad.left + slot * i + ( slot - barW ) / 2;
			var bar = svg( 'rect', { x: x, y: pad.top + plotH - h, width: barW, height: Math.max( 0, h ), rx: Math.min( 4, barW / 2 ), fill: '#e9d8c8' } );
			var title = svg( 'title' );
			title.textContent = shortDate( d.date ) + ': ' + d.quizzes + ' ' + data.i18n.quizzes.toLowerCase() + ', ' + data.currency + d.revenue;
			bar.appendChild( title );
			root.appendChild( bar );
		} );

		// Line: revenue.
		var points = daily.map( function ( d, i ) {
			return [ pad.left + slot * i + slot / 2, pad.top + plotH - ( d.revenue / maxR ) * plotH ];
		} );

		var area = 'M' + points[ 0 ][ 0 ] + ',' + ( pad.top + plotH );
		points.forEach( function ( p ) {
			area += ' L' + p[ 0 ] + ',' + p[ 1 ];
		} );
		area += ' L' + points[ points.length - 1 ][ 0 ] + ',' + ( pad.top + plotH ) + ' Z';

		var defs = svg( 'defs' );
		var grad = svg( 'linearGradient', { id: 'swArea', x1: 0, x2: 0, y1: 0, y2: 1 } );
		grad.appendChild( svg( 'stop', { offset: '0%', 'stop-color': '#6f4e37', 'stop-opacity': 0.18 } ) );
		grad.appendChild( svg( 'stop', { offset: '100%', 'stop-color': '#6f4e37', 'stop-opacity': 0 } ) );
		defs.appendChild( grad );
		root.appendChild( defs );

		root.appendChild( svg( 'path', { d: area, fill: 'url(#swArea)' } ) );
		root.appendChild(
			svg( 'polyline', {
				points: points.map( function ( p ) { return p.join( ',' ); } ).join( ' ' ),
				fill: 'none',
				stroke: '#6f4e37',
				'stroke-width': 2.5,
				'stroke-linejoin': 'round',
				'stroke-linecap': 'round',
			} )
		);

		// Date labels: about six across the axis.
		var every = Math.max( 1, Math.ceil( daily.length / 6 ) );
		daily.forEach( function ( d, i ) {
			if ( i % every !== 0 && i !== daily.length - 1 ) {
				return;
			}
			var label = svg( 'text', { x: pad.left + slot * i + slot / 2, y: height - 8, 'text-anchor': 'middle', 'font-size': 10, fill: '#8a817a' } );
			label.textContent = shortDate( d.date );
			root.appendChild( label );
		} );

		while ( host.firstChild ) {
			host.removeChild( host.firstChild );
		}
		host.appendChild( root );
	}

	var timer;
	window.addEventListener( 'resize', function () {
		clearTimeout( timer );
		timer = setTimeout( draw, 150 );
	} );

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', draw );
	} else {
		draw();
	}
} )();
