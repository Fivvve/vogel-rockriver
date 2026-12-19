const POST_TYPE = 'trip';
const TAXONOMY = 'difficulty';
const API = new URL( '../wp-json/wp/v2/', window.location.href ).href;

let activeTermId = null;
let searchQuery = '';

// Turn rendered HTML (like "Caf&#233; Mocha") into plain text, safely.
// DOMParser never runs scripts, and we only ever use .textContent.
function toText( html ) {
	return new DOMParser().parseFromString( html, 'text/html' ).body.textContent || '';
}

async function getJSON( path ) {
	const res = await fetch( API + path );
	if ( ! res.ok ) {
		throw new Error( 'Request failed: ' + res.status + ' ' + path );
	}
	return res.json();
}

function setActiveButton( activeBtn ) {
	const buttons = document.querySelectorAll( '#filters button' );
	for ( const btn of buttons ) {
		const isCurrent = btn === activeBtn;
		btn.classList.toggle( 'active', isCurrent );
		btn.setAttribute( 'aria-pressed', isCurrent ? 'true' : 'false' );
	}
}

function renderItems( items ) {
	const list = document.querySelector( '#menu' );
	list.replaceChildren();

	if ( items.length === 0 ) {
		const empty = document.createElement( 'p' );
		empty.className = 'empty-state';
		empty.textContent = searchQuery
			? 'No trips matched "' + searchQuery + '". Try another search or clear the filter.'
			: 'Nothing here yet.';
		list.append( empty );
		return;
	}

	for ( const item of items ) {
		const card = document.createElement( 'article' );
		card.className = 'card';

		const media = item._embedded && item._embedded[ 'wp:featuredmedia' ];
		if ( media && media[ 0 ] && media[ 0 ].source_url ) {
			const img = document.createElement( 'img' );
			img.src = media[ 0 ].source_url;
			img.alt = media[ 0 ].alt_text || toText( item.title.rendered );
			card.append( img );
		}

		const body = document.createElement( 'div' );
		body.className = 'card-body';

		const title = document.createElement( 'h2' );
		title.textContent = toText( item.title.rendered );
		body.append( title );

		const metaList = document.createElement( 'div' );
		metaList.className = 'card-meta';

		if ( item.meta && item.meta.price !== undefined && item.meta.price !== '' ) {
			const price = document.createElement( 'p' );
			price.className = 'price';
			price.textContent = '$' + item.meta.price + ' per person';
			metaList.append( price );
		}

		if ( item.meta && item.meta.distance_miles !== undefined && item.meta.distance_miles !== '' ) {
			const distance = document.createElement( 'p' );
			distance.className = 'detail';
			let text = item.meta.distance_miles + ' miles';
			if ( item.meta.paddle_time ) {
				text += ' · ' + item.meta.paddle_time;
			}
			distance.textContent = text;
			metaList.append( distance );
		}

		if ( item.meta && item.meta.season ) {
			const season = document.createElement( 'p' );
			season.className = 'detail';
			season.textContent = 'Season: ' + item.meta.season;
			metaList.append( season );
		}

		body.append( metaList );

		const link = document.createElement( 'a' );
		link.className = 'card-link';
		link.href = item.link;
		link.textContent = 'View details';
		body.append( link );

		card.append( body );
		list.append( card );
	}
}

async function loadItems() {
	let path = POST_TYPE + '?per_page=24&_embed';
	if ( activeTermId ) {
		path += '&' + TAXONOMY + '=' + encodeURIComponent( activeTermId );
	}
	if ( searchQuery ) {
		path += '&search=' + encodeURIComponent( searchQuery );
	}
	renderItems( await getJSON( path ) );
}

async function buildFilters() {
	const terms = await getJSON( TAXONOMY + '?per_page=100&hide_empty=true' );
	const bar = document.querySelector( '#filters' );

	const all = document.createElement( 'button' );
	all.type = 'button';
	all.textContent = 'All';
	all.className = 'active';
	all.setAttribute( 'aria-pressed', 'true' );
	all.addEventListener( 'click', () => {
		activeTermId = null;
		setActiveButton( all );
		loadItems();
	} );
	bar.append( all );

	for ( const term of terms ) {
		const btn = document.createElement( 'button' );
		btn.type = 'button';
		btn.textContent = toText( term.name );
		btn.setAttribute( 'aria-pressed', 'false' );
		btn.addEventListener( 'click', () => {
			activeTermId = term.id;
			setActiveButton( btn );
			loadItems();
		} );
		bar.append( btn );
	}
}

function setupSearch() {
	const form = document.querySelector( '#search-form' );
	const input = document.querySelector( '#search-input' );
	let debounceTimer = null;

	form.addEventListener( 'submit', ( event ) => {
		event.preventDefault();
		searchQuery = input.value.trim();
		loadItems();
	} );

	input.addEventListener( 'input', () => {
		clearTimeout( debounceTimer );
		debounceTimer = setTimeout( () => {
			searchQuery = input.value.trim();
			loadItems();
		}, 250 );
	} );
}

async function start() {
	try {
		setupSearch();
		await buildFilters();
		await loadItems();
	} catch ( err ) {
		document.querySelector( '#menu' ).textContent = 'Could not load content. ' + err.message;
	}
}

start();
