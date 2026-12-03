// Área de Cliente — ativar/desativar notificações push.
// Depende de window.cpPush = { vapidPublicKey, restUrl, restNonce },
// definido inline por cp_enqueue_assets() em functions.php.
( function () {
	'use strict';

	function base64UrlParaUint8Array( base64Url ) {
		var padding = '='.repeat( ( 4 - ( base64Url.length % 4 ) ) % 4 );
		var base64  = ( base64Url + padding ).replace( /-/g, '+' ).replace( /_/g, '/' );
		var raw     = window.atob( base64 );
		var saida   = new Uint8Array( raw.length );
		for ( var i = 0; i < raw.length; i++ ) saida[ i ] = raw.charCodeAt( i );
		return saida;
	}

	function pedirApi( caminho, corpo ) {
		return fetch( window.cpPush.restUrl + caminho, {
			method: 'POST',
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': window.cpPush.restNonce },
			body: JSON.stringify( corpo || {} ),
			credentials: 'same-origin',
		} );
	}

	// Dois formatos: ícone na barra de topo (Área de Cliente, .ac-push-toggle)
	// ou item de texto no menu do utilizador (Backoffice).
	function eIcone( botao ) {
		return botao.classList.contains( 'ac-push-toggle' );
	}

	function atualizarBotao( botao, ativo ) {
		var texto = ativo ? 'Notificações ativas — tocar para desativar' : 'Ativar notificações';
		if ( eIcone( botao ) ) {
			botao.setAttribute( 'aria-label', texto );
			botao.title = texto;
		} else {
			botao.textContent = ativo ? 'Desativar notificações' : 'Ativar notificações';
		}
		botao.setAttribute( 'aria-pressed', ativo ? 'true' : 'false' );
	}

	// Sem notificações possíveis: o ícone fica (desligado) e mostra o porquê
	// ao tocar; o item de texto esconde-se e a mensagem fica no menu.
	function semNotificacoes( botao, mensagem, texto ) {
		if ( ! mensagem ) { botao.hidden = true; return; }
		mensagem.textContent = texto;
		if ( eIcone( botao ) ) {
			atualizarBotao( botao, false );
			botao.title = texto;
			botao.setAttribute( 'aria-label', texto );
			botao.hidden = false;
			botao.addEventListener( 'click', function () { mensagem.hidden = ! mensagem.hidden; } );
		} else {
			botao.hidden = true;
			mensagem.hidden = false;
		}
	}

	// As notificações do browser podem estar registadas noutra conta (quem
	// lá entrou antes): o botão mostra o estado da conta com que se entrou.
	async function subscricaoEMinha( subscricao ) {
		if ( ! subscricao ) return false;
		try {
			var resposta = await pedirApi( '/push/estado', { endpoint: subscricao.endpoint } );
			if ( ! resposta.ok ) return false;
			return !! ( await resposta.json() ).minha;
		} catch ( erro ) {
			return false;
		}
	}

	async function alternar( botao ) {
		var registo = await navigator.serviceWorker.ready;
		var subscricaoAtual = await registo.pushManager.getSubscription();

		if ( 'true' === botao.getAttribute( 'aria-pressed' ) && subscricaoAtual ) {
			await pedirApi( '/push/cancelar', { endpoint: subscricaoAtual.endpoint } );
			await subscricaoAtual.unsubscribe();
			atualizarBotao( botao, false );
			return;
		}

		var permissao = await Notification.requestPermission();
		if ( 'granted' !== permissao ) {
			var mensagem = document.getElementById( 'cp-push-msg' );
			if ( mensagem && 'denied' === permissao ) {
				mensagem.textContent = 'As notificações estão bloqueadas neste browser. Permita-as nas definições do site e tente outra vez.';
				mensagem.hidden = false;
			}
			return;
		}

		// Browser já subscrito por outra conta: passa a ser desta (o site
		// tira-o à outra), sem criar uma subscrição nova.
		var subscricao = subscricaoAtual || await registo.pushManager.subscribe( {
			userVisibleOnly: true,
			applicationServerKey: base64UrlParaUint8Array( window.cpPush.vapidPublicKey ),
		} );
		var resposta = await pedirApi( '/push/subscrever', subscricao.toJSON() );
		atualizarBotao( botao, resposta.ok );
	}

	document.addEventListener( 'DOMContentLoaded', async function () {
		var botao    = document.getElementById( 'cp-push-btn' );
		var mensagem = document.getElementById( 'cp-push-msg' );
		if ( ! botao || ! window.cpPush ) return;

		if ( ! ( 'serviceWorker' in navigator ) || ! ( 'PushManager' in window ) ) {
			var isIOS = /iphone|ipad|ipod/i.test( navigator.userAgent );
			semNotificacoes( botao, mensagem, isIOS
				? 'No iPhone/iPad, adicione a Área de Cliente ao ecrã principal para poder ativar notificações.'
				: 'Este browser não suporta notificações push.' );
			return;
		}

		try {
			var registo = await navigator.serviceWorker.register( '/sw-push.js', { scope: '/' } );
			var subscricaoAtual = await registo.pushManager.getSubscription();
			atualizarBotao( botao, await subscricaoEMinha( subscricaoAtual ) );
			botao.hidden = false;
			botao.addEventListener( 'click', function () {
				if ( mensagem ) mensagem.hidden = true;
				alternar( botao );
			} );
		} catch ( erro ) {
			semNotificacoes( botao, mensagem, 'Não foi possível preparar as notificações neste dispositivo.' );
		}
	} );
} )();
