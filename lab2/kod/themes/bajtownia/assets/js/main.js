( () => {
	document.documentElement.classList.add( 'js' );

	const toggle = document.querySelector( '.nav-toggle' );
	const nav = document.getElementById( 'site-nav' );

	if ( ! toggle || ! nav ) {
		return;
	}

	toggle.addEventListener( 'click', () => {
		const isOpen = nav.classList.toggle( 'is-open' );
		toggle.setAttribute( 'aria-expanded', String( isOpen ) );
	} );
} )();
