(function(){
	if( typeof Lenis === 'undefined' ) return;

	var html = document.documentElement;
	var lastPageScroll = 0;

	function getOverflow( element ){
		return getComputedStyle( element ).overflowY;
	}

	// eg. opened popup, that doesn't allow to scroll the page
	function isPageLocked(){
		var overflow = getOverflow( html );
		if( overflow === 'visible' && document.body ){
			overflow = getOverflow( document.body );
		}
		return overflow === 'hidden' || overflow === 'clip';
	}

	function canScroll( element, delta ){
		var max = element.scrollHeight - element.clientHeight;
		if( max < 1 ) return false;
		var style = getComputedStyle( element );
		if( ! /auto|scroll|overlay/.test( style.overflowY ) ) return false;
		if( /contain|none/.test( style.overscrollBehaviorY ) ) return true;
		return delta < 0 ? element.scrollTop > 0 : max - element.scrollTop > 1;
	}

	// textarea, dropdown, popup, table... with its own scrollbar
	function isInsideScrollable( event, delta ){
		var path = event.composedPath();
		for( var i = 0; i < path.length && path[ i ] !== html; i++ ){
			// scrolling of the body is scrolling of the page, unless html has its own overflow
			if( path[ i ] === document.body && getOverflow( html ) === 'visible' ) continue;
			if( path[ i ].nodeType === 1 && canScroll( path[ i ], delta ) ) return true;
		}
		return false;
	}

	// false = leave it to the browser
	function virtualScroll( data ){
		var event = data.event;
		if( event.type === 'keydown' ) return ! isPageLocked();
		if( event.type !== 'wheel' || event.ctrlKey || ! event.deltaY ) return true;
		// eg. map or slider already used it
		if( event.defaultPrevented || isPageLocked() ) return false;
		// don't stop on the first scrollable element under the cursor while the page is scrolling
		var isContinuing = window.lenisInstance && window.lenisInstance.isScrolling === 'smooth' && event.timeStamp - lastPageScroll < 200;
		if( ! isContinuing && isInsideScrollable( event, event.deltaY ) ) return false;
		lastPageScroll = event.timeStamp;
		return true;
	}

	window.lenisInstance = new Lenis( Object.assign({
		autoRaf: true,
		duration: 1.2,
		virtualScroll: virtualScroll,
		// always use the current page height, also when content was added later
		naiveDimensions: true,
		// new versions of Lenis turn off smooth scrolling for visitors with reduced motion, keep it the same as before
		respectReducedMotion: false
	}, window.wpmss_lenis ) );
})();
