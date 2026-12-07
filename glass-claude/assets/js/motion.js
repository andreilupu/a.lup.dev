/**
 * Motion that CSS cannot do alone: the aurora background and the two pointer
 * effects. Loaded as a module, so it never blocks rendering. Nothing here is
 * needed to read the page.
 */

const root = document.documentElement;
const reducedMotion = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
const finePointer = window.matchMedia( '(hover: hover) and (pointer: fine)' ).matches;

/* -------------------------------------------------------------------------
   Aurora: a WebGL canvas behind the page, drawn by aurora-worker.js.

   This side only creates the canvas, hands it over, and forwards what the
   worker cannot see for itself: the viewport size, the theme, the pointer and
   whether the tab is visible.
   ------------------------------------------------------------------------- */

function startAurora() {
	const canvas = document.createElement( 'canvas' );
	if ( ! canvas.transferControlToOffscreen || ! window.Worker ) {
		return; // The CSS glow blobs stay.
	}
	canvas.className = 'glass-aurora';
	canvas.setAttribute( 'aria-hidden', 'true' );

	// A quarter of the viewport in each direction: about 1/16 of the pixels.
	// Stretching it back up is what makes it soft.
	const size = () => ( {
		width: Math.ceil( window.innerWidth / 4 ),
		height: Math.ceil( window.innerHeight / 4 ),
	} );
	// The page background as the theme defines it. Read through the canvas,
	// which has no colour transition: the body's own colour is still easing
	// when the theme has just been switched.
	canvas.style.color = 'var(--glass-bg)';
	const theme = () => ( {
		dark: root.getAttribute( 'data-theme' ) === 'dark',
		base: getComputedStyle( canvas ).color.match( /[\d.]+/g ).slice( 0, 3 ).map( ( v ) => v / 255 ),
	} );

	// Same folder and cache-busting query as this module.
	const worker = new Worker( new URL( 'aurora-worker.js' + new URL( import.meta.url ).search, import.meta.url ) );
	const offscreen = canvas.transferControlToOffscreen();
	document.body.prepend( canvas );
	worker.postMessage( { canvas: offscreen, still: reducedMotion, ...size(), ...theme() }, [ offscreen ] );

	worker.onmessage = ( { data } ) => {
		if ( data !== 'ready' ) {
			// No usable graphics card, or no WebGL in workers: keep the blobs.
			worker.terminate();
			canvas.remove();
			return;
		}
		root.classList.add( 'has-aurora' );

		window.addEventListener( 'resize', () => worker.postMessage( size() ), { passive: true } );
		document.addEventListener( 'visibilitychange', () => worker.postMessage( { visible: ! document.hidden } ) );
		// The worker cross-fades to the new colours.
		new MutationObserver( () => worker.postMessage( theme() ) )
			.observe( root, { attributes: true, attributeFilter: [ 'data-theme' ] } );

		if ( ! finePointer || reducedMotion ) {
			return;
		}
		let queued = false;
		window.addEventListener(
			'pointermove',
			( event ) => {
				if ( queued ) {
					return;
				}
				queued = true;
				requestAnimationFrame( () => {
					queued = false;
					worker.postMessage( { pointer: [ event.clientX / window.innerWidth, 1 - event.clientY / window.innerHeight ] } );
				} );
			},
			{ passive: true }
		);
	};
}

/* -------------------------------------------------------------------------
   Pointer effects: card spotlight and magnetic hero buttons.
   One passive listener, one write per animation frame.
   ------------------------------------------------------------------------- */

function startPointerEffects() {
	const buttons = Array.from( document.querySelectorAll( '.hero-buttons .wp-block-button' ) );
	let event = null;
	let queued = false;

	function update() {
		queued = false;

		const card = event.target.closest?.( '.post-card, .featured-post-card' );
		if ( card ) {
			const box = card.getBoundingClientRect();
			card.style.setProperty( '--glass-x', event.clientX - box.left + 'px' );
			card.style.setProperty( '--glass-y', event.clientY - box.top + 'px' );
		}

		if ( reducedMotion || window.scrollY > window.innerHeight ) {
			return;
		}
		buttons.forEach( ( button ) => {
			// Measure the resting position, not the pulled one.
			const box = button.getBoundingClientRect();
			const pulledX = parseFloat( button.style.getPropertyValue( '--glass-pull-x' ) ) || 0;
			const pulledY = parseFloat( button.style.getPropertyValue( '--glass-pull-y' ) ) || 0;
			const dx = event.clientX - ( box.left - pulledX + box.width / 2 );
			const dy = event.clientY - ( box.top - pulledY + box.height / 2 );
			const near = Math.abs( dx ) < box.width / 2 + 60 && Math.abs( dy ) < box.height / 2 + 60;
			button.style.setProperty( '--glass-pull-x', near ? ( dx * 0.3 ).toFixed( 1 ) + 'px' : '0px' );
			button.style.setProperty( '--glass-pull-y', near ? ( dy * 0.4 ).toFixed( 1 ) + 'px' : '0px' );
		} );
	}

	document.addEventListener(
		'pointermove',
		( e ) => {
			event = e;
			if ( ! queued ) {
				queued = true;
				requestAnimationFrame( update );
			}
		},
		{ passive: true }
	);
}

// The aurora waits until the page has loaded and the browser is idle, so it
// can never compete with first paint.
const beginAurora = () => ( window.requestIdleCallback || setTimeout )( startAurora );
if ( document.readyState === 'complete' ) {
	beginAurora();
} else {
	window.addEventListener( 'load', beginAurora, { once: true } );
}

if ( finePointer ) {
	startPointerEffects();
}
