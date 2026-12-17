// Área de Cliente — instalar a app (PWA).
//
// 1. Atalho "Instalar app" no menu do utilizador (computador e telemóvel).
// 2. Aviso "Instale a Área de Cliente" no telemóvel (#cp-pwa-aviso), só
//    enquanto a app não está instalada e se o cliente não o fechou nos
//    últimos 30 dias (localStorage 'cp-pwa-aviso-fechado').
//
// Android/Chrome: usa o prompt nativo (beforeinstallprompt) — e o aviso só
// aparece quando o Chrome o dispara, ou seja, quando a instalação é mesmo
// possível. iOS: não existe esse evento — o aviso mostra os passos
// (Partilhar → Adicionar ao Ecrã Principal) em vez de fingir que instala.
( function () {
	'use strict';
	var pedidoAdiado = null;
	var CHAVE_FECHADO = 'cp-pwa-aviso-fechado';
	var DIAS_SEM_AVISO = 30;

	function jaInstalada() {
		return ( window.matchMedia && window.matchMedia( '(display-mode: standalone)' ).matches ) || window.navigator.standalone === true;
	}

	function eTelemovel() {
		return !! ( window.matchMedia && window.matchMedia( '(pointer: coarse) and (max-width: 860px)' ).matches );
	}

	function avisoFechadoRecentemente() {
		try {
			var quando = parseInt( localStorage.getItem( CHAVE_FECHADO ), 10 );
			return !! quando && ( Date.now() - quando ) < DIAS_SEM_AVISO * 86400000;
		} catch ( e ) {
			return false;
		}
	}

	function marcarAvisoFechado() {
		try { localStorage.setItem( CHAVE_FECHADO, String( Date.now() ) ); } catch ( e ) {}
	}

	// A página "sem ligação" vive no service worker. push.js já o regista,
	// mas só onde há notificações push (no iPhone, só depois de instalada) —
	// registar aqui também cobre o Safari. O mesmo URL dá o mesmo registo.
	if ( 'serviceWorker' in navigator ) {
		navigator.serviceWorker.register( '/sw-push.js', { scope: '/' } ).catch( function () {} );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		var botao      = document.getElementById( 'cp-pwa-install-btn' );
		var instrucoes = document.getElementById( 'cp-pwa-ios-instrucoes' );
		var aviso      = document.getElementById( 'cp-pwa-aviso' );
		var avisoIOS   = document.getElementById( 'cp-pwa-aviso-ios' );
		var avisoSim   = document.getElementById( 'cp-pwa-aviso-instalar' );
		var avisoNao   = document.getElementById( 'cp-pwa-aviso-fechar' );

		if ( jaInstalada() ) {
			if ( botao ) botao.hidden = true;
			return;
		}

		var isIOS = /iphone|ipad|ipod/i.test( navigator.userAgent ) ||
			( 'MacIntel' === navigator.platform && navigator.maxTouchPoints > 1 ); // iPadOS
		var podeAvisar = aviso && eTelemovel() && ! avisoFechadoRecentemente();

		function esconderAviso() {
			if ( aviso ) aviso.hidden = true;
		}

		function instalar() {
			if ( pedidoAdiado ) {
				var prompt = pedidoAdiado;
				pedidoAdiado = null;
				prompt.prompt();
				prompt.userChoice.then( function ( escolha ) {
					if ( escolha && 'accepted' === escolha.outcome ) {
						esconderAviso();
					}
				} ).catch( function () {} );
				return true;
			}
			return false;
		}

		if ( isIOS ) {
			// Sem beforeinstallprompt no Safari — mostra sempre; ao
			// clicar, explica o caminho manual em vez de não fazer nada.
			if ( botao ) botao.hidden = false;
			if ( podeAvisar ) aviso.hidden = false;
		}

		window.addEventListener( 'beforeinstallprompt', function ( evento ) {
			evento.preventDefault();
			pedidoAdiado = evento;
			if ( botao ) botao.hidden = false;
			if ( podeAvisar ) aviso.hidden = false;
		} );

		window.addEventListener( 'appinstalled', function () {
			if ( botao ) botao.hidden = true;
			pedidoAdiado = null;
			if ( instrucoes ) instrucoes.hidden = true;
			esconderAviso();
		} );

		if ( botao ) {
			botao.addEventListener( 'click', function () {
				if ( instalar() ) return;
				if ( instrucoes ) {
					instrucoes.hidden = ! instrucoes.hidden;
				}
			} );
		}

		if ( avisoSim ) {
			avisoSim.addEventListener( 'click', function () {
				if ( instalar() ) return;
				// iOS: mostra os passos; o botão deixa de ter função.
				if ( avisoIOS ) avisoIOS.hidden = false;
				avisoSim.hidden = true;
				if ( avisoNao ) avisoNao.textContent = 'Fechar';
			} );
		}

		if ( avisoNao ) {
			avisoNao.addEventListener( 'click', function () {
				marcarAvisoFechado();
				esconderAviso();
			} );
		}
	} );
} )();
