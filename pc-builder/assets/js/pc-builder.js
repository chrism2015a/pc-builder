/**
 * PC Builder frontend wizard.
 */
( function () {
	'use strict';

	if ( typeof pcbData === 'undefined' ) {
		return;
	}

	var state = {
		stepIndex: 0,
		selections: {}, // category -> item
		quantities: {}, // category -> qty
		catalogs: {},   // category -> items
		submitted: false
	};

	var steps = pcbData.steps;
	var settings = pcbData.settings;
	var i18n = pcbData.i18n;

	function $( sel, root ) { return ( root || document ).querySelector( sel ); }
	function $$( sel, root ) { return Array.prototype.slice.call( ( root || document ).querySelectorAll( sel ) ); }

	function money( amount ) {
		return settings.currencySymbol + Number( amount ).toFixed( 2 );
	}

	function api( action, params ) {
		var body = new URLSearchParams();
		body.append( 'action', action );
		body.append( 'nonce', pcbData.nonce );
		Object.keys( params || {} ).forEach( function ( k ) {
			body.append( k, typeof params[ k ] === 'object' ? JSON.stringify( params[ k ] ) : params[ k ] );
		} );
		return fetch( pcbData.ajaxUrl, {
			method: 'POST',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString(),
			credentials: 'same-origin'
		} ).then( function ( r ) { return r.json(); } );
	}

	function esc( str ) {
		var div = document.createElement( 'div' );
		div.textContent = String( str == null ? '' : str );
		return div.innerHTML;
	}

	function buildPayload() {
		var payload = {};
		Object.keys( state.selections ).forEach( function ( cat ) {
			var item = state.selections[ cat ];
			payload[ cat ] = { id: item.id, qty: state.quantities[ cat ] || 1 };
		} );
		return payload;
	}

	function subtotal() {
		var total = 0;
		Object.keys( state.selections ).forEach( function ( cat ) {
			var item = state.selections[ cat ];
			total += Number( item.price ) * ( state.quantities[ cat ] || 1 );
		} );
		return total;
	}

	function renderPriceBox() {
		var box = $( '#pcb-price-box' );
		if ( ! box ) { return; }
		var sub = subtotal();
		var taxRate = 0;
		// Tax rate is applied server-side on totals shown in summary; mirror client-side if provided.
		var html = '';
		html += '<div class="pcb-price-row"><span>' + esc( i18n.subtotal ) + '</span><strong>' + money( sub ) + '</strong></div>';
		box.innerHTML = html;
	}

	function renderStepsNav() {
		var nav = $( '#pcb-steps-nav' );
		if ( ! nav ) { return; }
		nav.innerHTML = steps.map( function ( step, i ) {
			var cls = 'pcb-step-pill';
			if ( i === state.stepIndex ) { cls += ' is-active'; }
			if ( state.selections[ step.slug ] ) { cls += ' is-done'; }
			return '<button type="button" class="' + cls + '" data-index="' + i + '" role="tab" aria-selected="' + ( i === state.stepIndex ) + '">' +
				'<span class="pcb-step-num">' + ( state.selections[ step.slug ] ? '✓' : ( i + 1 ) ) + '</span>' +
				'<span class="pcb-step-label">' + esc( step.label ) + '</span>' +
				'</button>';
		} ).join( '' );

		$$( '.pcb-step-pill', nav ).forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				var idx = parseInt( btn.getAttribute( 'data-index' ), 10 );
				if ( idx <= state.stepIndex || canAdvanceTo( idx ) ) {
					state.stepIndex = idx;
					render();
				}
			} );
		} );
	}

	function canAdvanceTo( idx ) {
		// Allow jumping to any already-completed step, or the next uncompleted one.
		for ( var i = 0; i < idx; i++ ) {
			var step = steps[ i ];
			var optional = step.slug === 'gpu' || step.slug === 'cooling';
			if ( ! state.selections[ step.slug ] && ! optional && settings.requireAll ) {
				return false;
			}
		}
		return true;
	}

	function hasBlockingIssues() {
		return $$( '.pcb-issue-error' ).length > 0;
	}

	function renderPanel() {
		var panel = $( '#pcb-step-panel' );
		if ( ! panel ) { return; }

		var step = steps[ state.stepIndex ];
		var items = state.catalogs[ step.slug ] || [];
		var selected = state.selections[ step.slug ];

		var html = '<div class="pcb-step-header"><h3>' + esc( step.label ) + '</h3>' +
			( step.description ? '<p class="pcb-step-desc">' + esc( step.description ) + '</p>' : '' ) + '</div>';

		if ( ! items.length ) {
			html += '<p class="pcb-empty">' + esc( i18n.empty ) + '</p>';
			panel.innerHTML = html;
			return;
		}

		html += '<div class="pcb-grid">';
		items.forEach( function ( item ) {
			var isSel = selected && selected.id === item.id;
			var out = item.stock !== null && item.stock <= 0;
			var low = item.stock !== null && item.stock > 0 && item.stock <= 5;
			var cls = 'pcb-card' + ( isSel ? ' is-selected' : '' ) + ( out ? ' is-out' : '' );

			html += '<button type="button" class="' + cls + '" data-id="' + item.id + '"' + ( out ? ' disabled' : '' ) + '>';
			if ( item.image ) {
				html += '<span class="pcb-card-img"><img src="' + esc( item.image ) + '" alt="" loading="lazy" /></span>';
			}
			html += '<span class="pcb-card-name">' + esc( item.name ) + '</span>';
			html += '<span class="pcb-card-price">' + money( item.price ) + '</span>';
			if ( out ) {
				html += '<span class="pcb-badge pcb-badge-out">' + esc( i18n.outOfStock ) + '</span>';
			} else if ( low ) {
				html += '<span class="pcb-badge pcb-badge-low">' + esc( i18n.lowStock.replace( '%s', item.stock ) ) + '</span>';
			}
			if ( isSel ) {
				html += '<span class="pcb-badge pcb-badge-selected">' + esc( i18n.selected ) + '</span>';
			}
			html += '</button>';
		} );
		html += '</div>';

		if ( selected && settings.allowQuantity ) {
			html += '<div class="pcb-qty-row"><label for="pcb-qty">' + esc( i18n.quantity ) + '</label>' +
				'<input type="number" id="pcb-qty" min="1" max="99" value="' + ( state.quantities[ step.slug ] || 1 ) + '" /></div>';
		}

		panel.innerHTML = html;

		$$( '.pcb-card', panel ).forEach( function ( card ) {
			card.addEventListener( 'click', function () {
				var id = parseInt( card.getAttribute( 'data-id' ), 10 );
				var item = items.filter( function ( it ) { return it.id === id; } )[ 0 ];
				if ( ! item ) { return; }
				if ( selected && selected.id === id ) {
					delete state.selections[ step.slug ];
					delete state.quantities[ step.slug ];
				} else {
					state.selections[ step.slug ] = item;
					state.quantities[ step.slug ] = state.quantities[ step.slug ] || 1;
				}
				render();
				validateCurrent();
			} );
		} );

		var qtyInput = $( '#pcb-qty', panel );
		if ( qtyInput ) {
			qtyInput.addEventListener( 'change', function () {
				var v = Math.max( 1, Math.min( 99, parseInt( qtyInput.value, 10 ) || 1 ) );
				qtyInput.value = v;
				state.quantities[ step.slug ] = v;
				renderPriceBox();
			} );
		}
	}

	function renderIssues( issues ) {
		var box = $( '#pcb-issues' );
		if ( ! box ) { return; }
		if ( ! issues || ! issues.length ) {
			box.innerHTML = '';
			return;
		}
		box.innerHTML = issues.map( function ( issue ) {
			return '<div class="pcb-issue pcb-issue-' + esc( issue.level ) + '">' + esc( issue.message ) + '</div>';
		} ).join( '' );
	}

	function renderFooter() {
		var prev = $( '#pcb-prev' );
		var next = $( '#pcb-next' );
		if ( prev ) { prev.style.display = state.stepIndex > 0 ? '' : 'none'; }
		if ( next ) {
			var step = steps[ state.stepIndex ];
			var isLast = state.stepIndex === steps.length - 1;
			var optional = step.slug === 'gpu' || step.slug === 'cooling';
			var hasSelection = !! state.selections[ step.slug ];
			next.disabled = ! ( hasSelection || optional || ! settings.requireAll ) || hasBlockingIssues();
			next.innerHTML = isLast ? esc( settings.submitLabel ) + ' ✓' : esc( 'Next' ) + ' →';
			if ( isLast ) { next.classList.add( 'pcb-btn-submit' ); } else { next.classList.remove( 'pcb-btn-submit' ); }
		}
	}

	function validateCurrent() {
		var payload = buildPayload();
		return api( 'pcb_check_compatibility', { build: payload } ).then( function ( res ) {
			if ( res && res.success ) {
				renderIssues( res.data.issues );
			}
			renderFooter();
			return res;
		} );
	}

	function loadCatalog( slug ) {
		if ( state.catalogs[ slug ] ) {
			return Promise.resolve( state.catalogs[ slug ] );
		}
		return api( 'pcb_get_catalog', { step: slug } ).then( function ( res ) {
			state.catalogs[ slug ] = ( res && res.success ) ? res.data.items : [];
			return state.catalogs[ slug ];
		} );
	}

	function submitBuild() {
		var payload = buildPayload();
		var resultBox = $( '#pcb-result' );
		return api( 'pcb_add_to_cart', { build: payload } ).then( function ( res ) {
			if ( res && res.success ) {
				state.submitted = true;
				if ( resultBox ) {
					resultBox.innerHTML = '<div class="pcb-success">✓ ' + esc( res.data.message ) + '</div>';
				}
			} else if ( resultBox ) {
				resultBox.innerHTML = '<div class="pcb-issue pcb-issue-error">' + esc( ( res && res.data && res.data.message ) || 'Error' ) + '</div>';
			}
		} );
	}

	function render() {
		renderStepsNav();
		renderPanel();
		renderPriceBox();
		renderFooter();
		if ( state.selections[ steps[ state.stepIndex ].slug ] ) {
			validateCurrent();
		}
	}

	function bindFooter() {
		var prev = $( '#pcb-prev' );
		var next = $( '#pcb-next' );
		if ( prev ) {
			prev.addEventListener( 'click', function () {
				if ( state.stepIndex > 0 ) {
					state.stepIndex--;
					render();
				}
			} );
		}
		if ( next ) {
			next.addEventListener( 'click', function () {
				var step = steps[ state.stepIndex ];
				var optional = step.slug === 'gpu' || step.slug === 'cooling';
				var isLast = state.stepIndex === steps.length - 1;

				if ( ! state.selections[ step.slug ] && ! optional && settings.requireAll ) {
					return;
				}
				if ( hasBlockingIssues() ) {
					return;
				}

				if ( isLast ) {
					// Persist then submit.
					api( 'pcb_save_build', { build: buildPayload() } ).then( function () {
						submitBuild();
					} );
					return;
				}

				state.stepIndex++;
				loadCatalog( steps[ state.stepIndex ].slug ).then( render );
			} );
		}
	}

	function init() {
		var app = $( '#pcb-app' );
		if ( ! app ) { return; }
		bindFooter();
		loadCatalog( steps[ 0 ].slug ).then( render );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();