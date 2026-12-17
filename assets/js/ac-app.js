// Área de Cliente — comportamento de app no telemóvel (v2.4.1).
//
// 1. Ecrã "Mais": os botões reencaminham o toque para os do topo
//    (notificações, tema, instalar), escondidos no telemóvel, e mostram o
//    estado deles ("Ligadas", "Ligado"…).
// 2. Número no ícone da app (Badging API) = o que espera pelo cliente
//    (data-ac-badge no .ac-shell, calculado em page-area-de-cliente.php).
// 3. Cor da barra do sistema (meta theme-color) igual ao topo, claro/escuro.
// 4. Puxar para atualizar, só com a app instalada (no browser já existe).
( function () {
	'use strict';

	var instalada = ( window.matchMedia && window.matchMedia( '(display-mode: standalone)' ).matches ) || window.navigator.standalone === true;

	function corDoTopo() {
		var meta = document.getElementById( 'ac-theme-color' );
		if ( ! meta ) return;
		var cor = getComputedStyle( document.documentElement ).getPropertyValue( '--ac-surface' ).trim();
		if ( cor ) meta.setAttribute( 'content', cor );
	}

	function numeroNoIcone() {
		var shell = document.querySelector( '.ac-shell[data-ac-badge]' );
		if ( ! shell || ! ( 'setAppBadge' in navigator ) ) return;
		var n = parseInt( shell.getAttribute( 'data-ac-badge' ), 10 ) || 0;
		( n > 0 ? navigator.setAppBadge( n ) : navigator.clearAppBadge() ).catch( function () {} );
	}

	function ecraMais() {
		var itens = document.querySelectorAll( '[data-ac-proxy]' );
		Array.prototype.forEach.call( itens, function ( item ) {
			var alvo = document.getElementById( item.getAttribute( 'data-ac-proxy' ) );
			if ( ! alvo ) return;
			var estado = item.querySelector( '[data-ac-estado]' );

			function atualizar() {
				item.hidden = alvo.hidden;
				if ( ! estado ) return;
				if ( 'tema' === estado.getAttribute( 'data-ac-estado' ) ) {
					estado.textContent = 'dark' === document.documentElement.getAttribute( 'data-theme' ) ? 'Ligado' : 'Desligado';
				} else {
					estado.textContent = 'true' === alvo.getAttribute( 'aria-pressed' ) ? 'Ligadas' : 'Desligadas';
				}
			}

			// push.js e pwa-install.js mostram/escondem e mudam o estado do
			// botão do topo depois de carregar: segue-os.
			new MutationObserver( atualizar ).observe( alvo, { attributes: true, attributeFilter: [ 'hidden', 'aria-pressed' ] } );
			new MutationObserver( atualizar ).observe( document.documentElement, { attributes: true, attributeFilter: [ 'data-theme' ] } );
			atualizar();

			item.addEventListener( 'click', function () {
				alvo.click();
				// A mensagem de erro das notificações (#cp-push-msg) aparece no
				// topo da página: leva o cliente até ela.
				var msg = document.getElementById( 'cp-push-msg' );
				if ( msg && ! msg.hidden ) msg.scrollIntoView( { behavior: 'smooth', block: 'center' } );
			} );
		} );
	}

	function puxarParaAtualizar() {
		if ( ! instalada || ! ( 'ontouchstart' in window ) ) return;
		var LIMITE = 72;
		var inicio = null;
		var dist = 0;
		var marca = document.createElement( 'div' );
		marca.className = 'ac-ptr';
		marca.setAttribute( 'aria-hidden', 'true' );
		marca.innerHTML = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 11a8 8 0 1 0-2.3 5.7"></path><path d="M20 4v7h-7"></path></svg>';
		document.body.appendChild( marca );

		function aberto() {
			return document.querySelector( '.ac-modal-backdrop:not([hidden]), .ac-sidebar.is-open, dialog[open]' );
		}

		window.addEventListener( 'touchstart', function ( e ) {
			inicio = ( window.scrollY <= 0 && ! aberto() && e.touches.length === 1 ) ? e.touches[0].clientY : null;
			dist = 0;
		}, { passive: true } );

		window.addEventListener( 'touchmove', function ( e ) {
			if ( null === inicio ) return;
			dist = Math.max( 0, e.touches[0].clientY - inicio );
			if ( dist <= 0 ) return;
			var p = Math.min( dist / LIMITE, 1 );
			marca.style.transform = 'translate(-50%,' + Math.min( dist * 0.5, 56 ) + 'px) rotate(' + Math.round( p * 270 ) + 'deg)';
			marca.style.opacity = String( p );
			marca.classList.toggle( 'is-pronto', p >= 1 );
		}, { passive: true } );

		window.addEventListener( 'touchend', function () {
			if ( null === inicio ) return;
			if ( dist >= LIMITE ) {
				marca.classList.add( 'is-a-carregar' );
				window.location.reload();
				return;
			}
			marca.style.transform = '';
			marca.style.opacity = '0';
			inicio = null;
		} );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		corDoTopo();
		new MutationObserver( corDoTopo ).observe( document.documentElement, { attributes: true, attributeFilter: [ 'data-theme' ] } );
		numeroNoIcone();
		ecraMais();
		puxarParaAtualizar();
	} );
} )();
