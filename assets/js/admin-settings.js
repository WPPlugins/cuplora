/**
 * Cuplora settings: live preview and copy-to-clipboard.
 */
( function () {
	'use strict';

	function init() {
		initBuilder();

		var preview = document.getElementById( 'sw-preview' );

		document.querySelectorAll( '[data-preview]' ).forEach( function ( field ) {
			field.addEventListener( 'input', function () {
				if ( ! preview ) {
					return;
				}
				var key = field.getAttribute( 'data-preview' );
				if ( 'accent' === key ) {
					preview.style.setProperty( '--cuplora-accent', field.value );
					return;
				}
				var target = preview.querySelector( '[data-preview-target="' + key + '"]' );
				if ( target ) {
					target.textContent = field.value;
				}
			} );
		} );

		document.querySelectorAll( '[data-copy]' ).forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				var source = document.querySelector( button.getAttribute( 'data-copy' ) );
				if ( ! source || ! navigator.clipboard ) {
					return;
				}
				var label = button.textContent;
				navigator.clipboard.writeText( source.textContent ).then( function () {
					button.textContent = button.getAttribute( 'data-done' ) || label;
					setTimeout( function () {
						button.textContent = label;
					}, 1500 );
				} );
			} );
		} );
	}

	var admin = window.cuploraAdmin || { icons: {}, i18n: {} };
	var NS = 'http://www.w3.org/2000/svg';
	var popover = null;

	function iconSvg( name ) {
		var inner = admin.icons[ name ];
		if ( ! inner ) {
			return null;
		}
		var svg = document.createElementNS( NS, 'svg' );
		svg.setAttribute( 'viewBox', '0 0 24 24' );
		svg.setAttribute( 'fill', 'none' );
		svg.setAttribute( 'stroke', 'currentColor' );
		svg.setAttribute( 'stroke-width', '2' );
		svg.setAttribute( 'stroke-linecap', 'round' );
		svg.setAttribute( 'stroke-linejoin', 'round' );
		svg.setAttribute( 'aria-hidden', 'true' );
		// Trusted markup from the plugin's own bundled icon set.
		svg.innerHTML = inner;
		return svg;
	}

	function setButtonIcon( button, name ) {
		while ( button.firstChild ) {
			button.removeChild( button.firstChild );
		}
		var svg = iconSvg( name );
		if ( svg ) {
			button.appendChild( svg );
		}
	}

	function closePopover() {
		if ( popover ) {
			popover.remove();
			popover = null;
		}
	}

	function openPopover( button ) {
		closePopover();
		var picker = button.closest( '[data-icon-picker]' );
		var input = picker.querySelector( 'input[type="hidden"]' );

		popover = document.createElement( 'div' );
		popover.className = 'sw-icon-pop';
		popover.setAttribute( 'role', 'dialog' );
		popover.setAttribute( 'aria-label', admin.i18n.chooseIcon || 'Choose an icon' );

		var reset = document.createElement( 'button' );
		reset.type = 'button';
		reset.className = 'sw-icon-reset';
		reset.textContent = admin.i18n.default || 'Default';
		reset.addEventListener( 'click', function () {
			input.value = '';
			setButtonIcon( button, button.getAttribute( 'data-default' ) );
			closePopover();
			button.focus();
		} );
		popover.appendChild( reset );

		var grid = document.createElement( 'div' );
		grid.className = 'sw-icon-grid';
		Object.keys( admin.icons ).forEach( function ( name ) {
			var choice = document.createElement( 'button' );
			choice.type = 'button';
			choice.title = name;
			choice.setAttribute( 'aria-label', name );
			if ( ( input.value || button.getAttribute( 'data-default' ) ) === name ) {
				choice.className = 'is-on';
			}
			choice.appendChild( iconSvg( name ) );
			choice.addEventListener( 'click', function () {
				input.value = name;
				setButtonIcon( button, name );
				closePopover();
				button.focus();
			} );
			grid.appendChild( choice );
		} );
		popover.appendChild( grid );

		document.body.appendChild( popover );
		var rect = button.getBoundingClientRect();
		var below = window.innerHeight - rect.bottom;
		var height = popover.offsetHeight;
		// Open upwards when there is no room below (e.g. above the sticky save bar).
		popover.style.top = ( below < height + 90 && rect.top > height + 10 ? window.scrollY + rect.top - height - 6 : window.scrollY + rect.bottom + 6 ) + 'px';
		popover.style.left = Math.max( 8, window.scrollX + rect.left ) + 'px';
		var first = popover.querySelector( '.is-on' ) || reset;
		first.focus();
	}

	function uid() {
		return 'n' + Date.now().toString( 36 ) + Math.floor( Math.random() * 1000 );
	}

	function fromTemplate( id, replacements ) {
		var template = document.getElementById( id );
		if ( ! template ) {
			return null;
		}
		var html = template.innerHTML;
		Object.keys( replacements ).forEach( function ( key ) {
			html = html.split( key ).join( replacements[ key ] );
		} );
		var holder = document.createElement( 'div' );
		holder.innerHTML = html.trim();
		return holder.firstElementChild;
	}

	/* Category / tag picker for custom answers. */
	var openTerms = null;

	function renderChips( picker ) {
		var chips = picker.querySelector( '[data-terms-chips]' );
		var addLabel = picker.querySelector( '[data-terms-add-label]' );
		if ( ! chips ) {
			return;
		}
		chips.innerHTML = '';
		var checked = picker.querySelectorAll( '.sw-terms-opt input:checked' );
		checked.forEach( function ( box ) {
			var chip = document.createElement( 'span' );
			chip.className = 'sw-chip';
			var text = document.createElement( 'span' );
			text.textContent = box.getAttribute( 'data-name' );
			var x = document.createElement( 'button' );
			x.type = 'button';
			x.className = 'sw-chip-x';
			x.setAttribute( 'data-term-remove', box.value );
			x.setAttribute( 'aria-label', ( admin.i18n.removeTerm || 'Remove' ) + ' ' + box.getAttribute( 'data-name' ) );
			x.innerHTML = '&times;';
			chip.appendChild( text );
			chip.appendChild( x );
			chips.appendChild( chip );
		} );
		if ( addLabel ) {
			addLabel.textContent = checked.length ? ( admin.i18n.addMore || 'Add more' ) : ( admin.i18n.chooseTerms || 'Choose categories or tags' );
		}
		picker.classList.toggle( 'has-terms', checked.length > 0 );
	}

	function closeTerms() {
		if ( ! openTerms ) {
			return;
		}
		var pop = openTerms.querySelector( '.sw-terms-pop' );
		if ( pop ) {
			pop.hidden = true;
		}
		var toggle = openTerms.querySelector( '[data-terms-toggle]' );
		if ( toggle ) {
			toggle.setAttribute( 'aria-expanded', 'false' );
		}
		openTerms.classList.remove( 'is-open' );
		openTerms = null;
	}

	function toggleTerms( picker ) {
		if ( openTerms === picker ) {
			closeTerms();
			return;
		}
		closeTerms();
		var pop = picker.querySelector( '.sw-terms-pop' );
		if ( ! pop ) {
			return;
		}
		pop.hidden = false;
		picker.classList.add( 'is-open' );
		picker.querySelector( '[data-terms-toggle]' ).setAttribute( 'aria-expanded', 'true' );
		openTerms = picker;
		var search = pop.querySelector( '.sw-terms-search' );
		if ( search ) {
			search.value = '';
			filterTerms( picker, '' );
			search.focus();
		}
	}

	function filterTerms( picker, query ) {
		query = query.trim().toLowerCase();
		var any = false;
		picker.querySelectorAll( '.sw-terms-opt' ).forEach( function ( opt ) {
			var show = ! query || opt.textContent.toLowerCase().indexOf( query ) !== -1;
			opt.hidden = ! show;
			any = any || show;
		} );
		var empty = picker.querySelector( '.sw-terms-empty' );
		if ( empty ) {
			empty.hidden = any;
		}
	}

	function initBuilder() {
		var section = document.getElementById( 'sw-texts' );
		if ( ! section ) {
			return;
		}

		section.querySelectorAll( 'input[name$="[icon_style]"]' ).forEach( function ( radio ) {
			radio.addEventListener( 'change', function () {
				section.setAttribute( 'data-icon-style', radio.value );
			} );
		} );

		section.querySelectorAll( '[data-terms]' ).forEach( renderChips );

		document.addEventListener( 'click', function ( event ) {
			var target = event.target;

			var termsToggle = target.closest( '[data-terms-toggle]' );
			if ( termsToggle ) {
				event.preventDefault();
				toggleTerms( termsToggle.closest( '[data-terms]' ) );
				return;
			}
			if ( target.closest( '[data-terms-done]' ) ) {
				closeTerms();
				return;
			}
			var chipRemove = target.closest( '[data-term-remove]' );
			if ( chipRemove ) {
				var holder = chipRemove.closest( '[data-terms]' );
				var box = holder.querySelector( '.sw-terms-opt input[value="' + chipRemove.getAttribute( 'data-term-remove' ) + '"]' );
				if ( box ) {
					box.checked = false;
				}
				renderChips( holder );
				return;
			}
			if ( openTerms && ! target.closest( '[data-terms]' ) ) {
				closeTerms();
			}

			var pickButton = target.closest( '.sw-icon-btn' );
			if ( pickButton ) {
				event.preventDefault();
				if ( popover && popover.cuploraFor === pickButton ) {
					closePopover();
				} else {
					openPopover( pickButton );
					popover.cuploraFor = pickButton;
				}
				return;
			}
			if ( popover && ! target.closest( '.sw-icon-pop' ) ) {
				closePopover();
			}

			var addQuestion = target.closest( '[data-add-question]' );
			if ( addQuestion ) {
				var list = section.querySelector( '[data-custom-questions]' );
				var question = fromTemplate( 'sw-cq-template', { __Q__: uid(), __A__: uid() } );
				if ( question ) {
					list.appendChild( question );
					question.open = true;
					var labelInput = question.querySelector( 'input[name$="[label]"]' );
					if ( labelInput ) {
						labelInput.focus();
					}
				}
				return;
			}

			var addAnswer = target.closest( '[data-add-answer]' );
			if ( addAnswer ) {
				var body = addAnswer.closest( '.sw-cq' ).querySelector( '[data-answers]' );
				var row = fromTemplate( 'sw-ca-template', { __Q__: addAnswer.getAttribute( 'data-add-answer' ), __A__: uid() } );
				if ( row ) {
					body.appendChild( row );
					renderChips( row.querySelector( '[data-terms]' ) || row );
					var answerInput = row.querySelector( '.sw-ca-text input' );
					if ( answerInput ) {
						answerInput.focus();
					}
				}
				return;
			}

			var remove = target.closest( '[data-remove]' );
			if ( remove ) {
				var selector = remove.getAttribute( 'data-remove' );
				if ( '.sw-cq' === selector && ! window.confirm( admin.i18n.confirmDelete ) ) {
					return;
				}
				var block = remove.closest( selector );
				if ( block ) {
					block.remove();
				}
			}
		} );

		section.addEventListener( 'change', function ( event ) {
			if ( event.target.closest( '.sw-terms-opt' ) ) {
				renderChips( event.target.closest( '[data-terms]' ) );
			}
		} );

		document.addEventListener( 'keydown', function ( event ) {
			if ( 'Enter' === event.key && event.target.classList && event.target.classList.contains( 'sw-terms-search' ) ) {
				event.preventDefault();
				return;
			}
			if ( 'Escape' === event.key && openTerms ) {
				var picker = openTerms;
				closeTerms();
				picker.querySelector( '[data-terms-toggle]' ).focus();
				return;
			}
			if ( 'Escape' === event.key && popover ) {
				var owner = popover.cuploraFor;
				closePopover();
				if ( owner ) {
					owner.focus();
				}
			}
		} );

		section.addEventListener( 'input', function ( event ) {
			var field = event.target;
			if ( field.classList.contains( 'sw-terms-search' ) ) {
				filterTerms( field.closest( '[data-terms]' ), field.value );
				return;
			}
			var block = field.closest( '.sw-cq' );
			if ( block && /\[label\]$/.test( field.name ) && ! field.closest( '.sw-ca-row' ) ) {
				var title = block.querySelector( '.sw-qedit-title' );
				if ( title ) {
					title.textContent = field.value;
				}
			}
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
