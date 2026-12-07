import { store, getContext } from '@wordpress/interactivity';

store( 'glass/theme-toggle', {
	actions: {
		toggle() {
			const context = getContext();
			context.isDark = ! context.isDark;
			const theme = context.isDark ? 'dark' : 'light';
			document.documentElement.setAttribute( 'data-theme', theme );
			localStorage.setItem( 'glass-theme', theme );
		},
	},
	callbacks: {
		init() {
			const context = getContext();
			let saved = localStorage.getItem( 'glass-theme' );
			if ( ! saved ) {
				saved = window.matchMedia?.( '(prefers-color-scheme: dark)' ).matches ? 'dark' : 'light';
			}
			context.isDark = saved === 'dark';
		},
	},
} );
