/**
 * Cuplora Advisor – front-end quiz.
 *
 * No dependencies. Reads its configuration from the data-config attribute
 * printed by Cuplora_Frontend::render(). Works in the Elementor editor too.
 */
( function () {
	'use strict';

	function make( tag, className, text ) {
		var node = document.createElement( tag );
		if ( className ) {
			node.className = className;
		}
		if ( text ) {
			node.textContent = text;
		}
		return node;
	}

	function format( template, current, total ) {
		return String( template )
			.replace( /\{current\}|%1\$d/g, String( current ) )
			.replace( /\{total\}|%2\$d/g, String( total ) );
	}

	function Advisor( root ) {
		this.root = root;
		this.body = root.querySelector( '.cuplora-body' );
		this.config = JSON.parse( root.getAttribute( 'data-config' ) || '{}' );
		this.i18n = this.config.i18n || {};
		this.answers = {};
		this.step = 0;
		this.started = false;
		this.renderQuestion();
	}

	Advisor.prototype.track = function ( event, productId ) {
		if ( ! this.config.eventUrl || this.config.preview ) {
			return;
		}
		try {
			fetch( this.config.eventUrl, {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				credentials: 'same-origin',
				keepalive: true,
				body: JSON.stringify( { event: event, product_id: productId || 0 } ),
			} ).catch( function () {} );
		} catch ( e ) {}
	};

	Advisor.prototype.view = function () {
		while ( this.body.firstChild ) {
			this.body.removeChild( this.body.firstChild );
		}
		var wrap = make( 'div', 'cuplora-enter' );
		this.body.appendChild( wrap );
		return wrap;
	};

	Advisor.prototype.renderQuestion = function () {
		var self = this;
		var questions = this.config.questions || [];
		var question = questions[ this.step ];
		var icons = this.config.icons || {};
		var view = this.view();

		if ( this.config.showProgress !== false ) {
			var head = make( 'div', 'cuplora-step-head' );
			head.appendChild( make( 'span', '', format( this.i18n.progress || '{current} / {total}', this.step + 1, questions.length ) ) );
			view.appendChild( head );

			var bar = make( 'div', 'cuplora-progress' );
			var fill = make( 'span' );
			fill.style.width = Math.round( ( this.step / questions.length ) * 100 ) + '%';
			bar.appendChild( fill );
			view.appendChild( bar );
			requestAnimationFrame( function () {
				fill.style.width = Math.round( ( ( self.step + 1 ) / questions.length ) * 100 ) + '%';
			} );
		}

		var heading = make( 'p', 'cuplora-question', question.label );
		heading.id = 'cuplora-q-' + question.id + '-' + Math.random().toString( 36 ).slice( 2, 7 );
		view.appendChild( heading );

		var group = make( 'div', 'cuplora-options' );
		group.setAttribute( 'role', 'group' );
		group.setAttribute( 'aria-labelledby', heading.id );

		question.options.forEach( function ( option ) {
			var button = make( 'button', 'cuplora-option' );
			button.type = 'button';
			button.setAttribute( 'aria-pressed', self.answers[ question.id ] === option.value ? 'true' : 'false' );

			var icon = icons[ question.id + ':' + option.value ] || icons[ option.value ];
			if ( icon ) {
				var iconNode = make( 'span', 'cuplora-option-icon' );
				iconNode.setAttribute( 'aria-hidden', 'true' );
				if ( 'line' === self.config.iconStyle ) {
					// Trusted SVG from the plugin's own bundled icon set.
					iconNode.innerHTML = icon;
				} else {
					iconNode.textContent = icon;
				}
				button.appendChild( iconNode );
			}
			button.appendChild( make( 'span', 'cuplora-option-label', option.label ) );

			button.addEventListener( 'click', function () {
				if ( ! self.started ) {
					self.started = true;
					self.track( 'quiz_start' );
				}
				self.answers[ question.id ] = option.value;
				button.setAttribute( 'aria-pressed', 'true' );
				setTimeout( function () {
					if ( self.step < questions.length - 1 ) {
						self.step++;
						self.renderQuestion();
					} else {
						self.submit();
					}
				}, 140 );
			} );
			group.appendChild( button );
		} );
		view.appendChild( group );

		var footer = make( 'div', 'cuplora-footer' );
		if ( this.step > 0 ) {
			var back = make( 'button', 'cuplora-link', '← ' + ( this.i18n.back || 'Back' ) );
			back.type = 'button';
			back.addEventListener( 'click', function () {
				self.step--;
				self.renderQuestion();
			} );
			footer.appendChild( back );
		}
		view.appendChild( footer );

		if ( this.step > 0 ) {
			var first = group.querySelector( 'button' );
			if ( first ) {
				first.focus( { preventScroll: true } );
			}
		}
	};

	Advisor.prototype.renderLoading = function () {
		var view = this.view();
		var loading = make( 'div', 'cuplora-loading' );
		loading.appendChild( make( 'span', 'cuplora-spinner' ) );
		loading.appendChild( make( 'span', '', this.i18n.loading ) );
		view.appendChild( loading );

		var skeletons = make( 'div', 'cuplora-skeletons' );
		skeletons.setAttribute( 'aria-hidden', 'true' );
		for ( var i = 0; i < ( this.config.columns || 3 ); i++ ) {
			skeletons.appendChild( make( 'div', 'cuplora-skeleton' ) );
		}
		view.appendChild( skeletons );
	};

	Advisor.prototype.submit = function () {
		var self = this;
		this.renderLoading();

		fetch( this.config.restUrl, {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			credentials: 'same-origin',
			body: JSON.stringify( this.answers ),
		} )
			.then( function ( response ) {
				return response.json().then( function ( data ) {
					return { ok: response.ok, data: data };
				} );
			} )
			.then( function ( result ) {
				if ( ! result.ok ) {
					self.renderMessage( ( result.data && result.data.message ) || self.i18n.error );
					return;
				}
				self.renderResults( ( result.data && result.data.products ) || [] );
			} )
			.catch( function () {
				self.renderMessage( self.i18n.error );
			} );
	};

	Advisor.prototype.restartButton = function () {
		var self = this;
		var button = make( 'button', 'cuplora-link', '↺ ' + ( this.i18n.restart || 'Start again' ) );
		button.type = 'button';
		button.addEventListener( 'click', function () {
			self.answers = {};
			self.started = false;
			self.step = 0;
			self.renderQuestion();
		} );
		return button;
	};

	Advisor.prototype.renderMessage = function ( message ) {
		var view = this.view();
		view.appendChild( make( 'p', 'cuplora-message', message ) );
		var footer = make( 'div', 'cuplora-footer' );
		footer.appendChild( this.restartButton() );
		view.appendChild( footer );
	};

	Advisor.prototype.renderResults = function ( products ) {
		var self = this;
		var i18n = this.i18n;

		if ( ! products.length ) {
			this.renderMessage( i18n.noResults );
			return;
		}

		var view = this.view();
		var head = make( 'div', 'cuplora-results-head' );
		head.appendChild( make( 'p', 'cuplora-question', i18n.resultTitle ) );
		head.appendChild( make( 'p', '', i18n.resultSub ) );
		view.appendChild( head );

		var list = make( 'ul', 'cuplora-results' );

		products.forEach( function ( product, index ) {
			var onClick = function () {
				self.track( 'rec_click', product.id );
			};

			var item = make( 'li', 'cuplora-card' + ( 0 === index && products.length > 1 ? ' is-best' : '' ) );

			if ( 0 === index && products.length > 1 ) {
				item.appendChild( make( 'span', 'cuplora-card-badge', i18n.bestMatch ) );
			}

			if ( product.image ) {
				var media = make( 'a', 'cuplora-card-media' );
				media.href = product.permalink;
				media.tabIndex = -1;
				media.setAttribute( 'aria-hidden', 'true' );
				media.addEventListener( 'click', onClick );
				var img = make( 'img' );
				img.src = product.image;
				img.alt = '';
				img.loading = 'lazy';
				media.appendChild( img );
				item.appendChild( media );
			}

			var body = make( 'div', 'cuplora-card-body' );

			var name = make( 'a', 'cuplora-card-name', product.name );
			name.href = product.permalink;
			name.addEventListener( 'click', onClick );
			body.appendChild( name );

			// price_html is sanitized on the server with wp_kses_post().
			var price = make( 'div', 'cuplora-card-price' );
			price.innerHTML = product.price_html;
			body.appendChild( price );

			body.appendChild( make( 'p', 'cuplora-card-reason', product.reason ) );

			var actions = make( 'div', 'cuplora-card-actions' );
			var primary = make( 'a', 'cuplora-button', product.cart_url ? i18n.addToCart : i18n.chooseOptions );
			primary.href = product.cart_url || product.permalink;
			primary.rel = 'nofollow';
			primary.addEventListener( 'click', onClick );
			actions.appendChild( primary );

			if ( product.cart_url ) {
				var viewLink = make( 'a', 'cuplora-link', i18n.view );
				viewLink.href = product.permalink;
				viewLink.addEventListener( 'click', onClick );
				actions.appendChild( viewLink );
			}

			body.appendChild( actions );
			item.appendChild( body );
			list.appendChild( item );
		} );

		view.appendChild( list );

		var footer = make( 'div', 'cuplora-footer' );
		footer.appendChild( this.restartButton() );
		view.appendChild( footer );
	};

	function mount( root ) {
		if ( root && ! root.cuploraReady && root.getAttribute( 'data-config' ) ) {
			root.cuploraReady = true;
			new Advisor( root );
		}
	}

	function init( scope ) {
		var roots = ( scope || document ).querySelectorAll( '.cuplora-advisor[data-config]' );
		Array.prototype.forEach.call( roots, mount );
	}

	window.CuploraAdvisor = { init: init };

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			init();
		} );
	} else {
		init();
	}

	// Elementor (front end and editor preview) renders widgets after load.
	function hookElementor() {
		if ( ! window.elementorFrontend || ! window.elementorFrontend.hooks ) {
			return false;
		}
		window.elementorFrontend.hooks.addAction( 'frontend/element_ready/cuplora_advisor.default', function ( $scope ) {
			init( $scope && $scope[ 0 ] ? $scope[ 0 ] : document );
		} );
		return true;
	}

	if ( ! hookElementor() && window.jQuery ) {
		window.jQuery( window ).on( 'elementor/frontend/init', hookElementor );
	}
} )();
