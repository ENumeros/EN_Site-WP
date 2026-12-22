// Área de Cliente — telemóvel novo (inc/area-cliente-movel.php).
//
// 1. "+" com uma só ação: abre-a logo, sem passar pela folha.
// 2. #cp-lembrete-novo põe o cursor no campo. (#cp-fat-form e #cp-colab-novo
//    abrem em ecrã inteiro só com CSS, :target.)
// 3. Gráfico do início: tocar num mês mostra o valor dele.
// 4. A fila de vistas abre com a atual à vista.
// 5. Visão financeira: cada secção abre e fecha ao tocar no título.
// 6. Mês em "Pedidos": escolher abre o endereço desse mês.
( function () {
	'use strict';

	var telemovel = window.matchMedia( '(max-width: 860px)' );

	document.addEventListener( 'click', function ( e ) {
		var botao = e.target.closest ? e.target.closest( '[data-acm-direto] #cp-fab-btn' ) : null;
		if ( ! botao || ! telemovel.matches ) return;
		e.preventDefault();
		e.stopPropagation();
		document.querySelector( '#cp-fab-menu .ac-fab-menu-item' ).click();
	}, true );

	function destino() {
		var lembrete = document.getElementById( 'cp-lembrete-novo' );
		if ( '#cp-lembrete-novo' === location.hash && lembrete ) {
			// No telemóvel o formulário está dentro do botão "Novo lembrete": abre-o.
			var novo = telemovel.matches ? document.querySelector( '[data-acm-lembrete]' ) : null;
			if ( novo ) novo.open = true;
			var campo = ( novo || document.querySelector( '.ac-content' ) ).querySelector( 'input[name=titulo]' );
			if ( campo ) campo.focus();
		}
	}

	function numeros( cartao ) {
		var barras = cartao.querySelectorAll( '.acm-barras button' );
		Array.prototype.forEach.call( barras, function ( b ) {
			b.addEventListener( 'click', function () {
				Array.prototype.forEach.call( barras, function ( x ) { x.setAttribute( 'aria-pressed', x === b ? 'true' : 'false' ); } );
				cartao.querySelector( '[data-acm-t]' ).textContent = b.dataset.t;
				cartao.querySelector( '[data-acm-v]' ).textContent = b.dataset.v;
				cartao.querySelector( '[data-acm-n]' ).textContent = b.dataset.n;
			} );
		} );
	}

	// O título de cada secção passa a ser um botão com o aspeto da linha padrão;
	// ac-visao-financeira.js continua a desenhar tudo. No computador o botão não
	// se nota. Ao abrir, "resize" faz recalcular o que mede larguras.
	function secoes( raiz ) {
		Array.prototype.forEach.call( raiz.querySelectorAll( '.acm-sec' ), function ( sec ) {
			var h = sec.querySelector( 'h2[data-acm-nota]' );
			var botao = document.createElement( 'button' );
			botao.type = 'button';
			botao.className = 'acm-linha acm-secao';
			botao.setAttribute( 'aria-expanded', 'false' );
			botao.innerHTML = '<span class="acm-icone"><svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + h.dataset.acmIcone + '</svg></span>'
				+ '<span class="acm-texto"><b></b><span></span></span>'
				+ '<span class="acm-seta"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"></path></svg></span>';
			var titulo = botao.querySelector( 'b' );
			while ( h.firstChild ) titulo.appendChild( h.firstChild );
			botao.querySelector( '.acm-texto>span' ).textContent = h.dataset.acmNota;
			h.appendChild( botao );
			( h.parentNode === sec ? h : h.parentNode ).classList.add( 'acm-secao-cab' );
			botao.addEventListener( 'click', function () {
				var abrir = sec.classList.toggle( 'is-aberta' );
				botao.setAttribute( 'aria-expanded', abrir ? 'true' : 'false' );
				if ( abrir ) window.dispatchEvent( new Event( 'resize' ) );
			} );
		} );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		var vf = document.getElementById( 'cp-vf-root' );
		if ( vf ) secoes( vf );
		Array.prototype.forEach.call( document.querySelectorAll( '[data-acm-ir]' ), function ( s ) {
			s.addEventListener( 'change', function () { location.href = s.value; } );
		} );
		// Uma ação do "+" para esta mesma página não a recarrega: fecha a folha.
		document.addEventListener( 'click', function ( e ) {
			var a = e.target.closest ? e.target.closest( '#cp-fab-menu a' ) : null;
			if ( ! a ) return;
			// Fechar a folha anda para trás no histórico (ac-app.js): na própria
			// página isso anulava o salto, por isso só se salta depois.
			if ( telemovel.matches && a.hash && a.pathname === location.pathname && a.search === location.search && history.state && history.state.acCamada ) {
				e.preventDefault();
				window.addEventListener( 'popstate', function () {
					setTimeout( function () { location.hash = a.hash; destino(); }, 0 );
				}, { once: true } );
			}
			document.getElementById( 'cp-fab-menu' ).hidden = true;
		} );
		Array.prototype.forEach.call( document.querySelectorAll( '[data-acm-numeros]' ), numeros );
		var atual = document.querySelector( '.acm-vistas [aria-current]' );
		if ( atual ) atual.parentNode.scrollLeft = atual.offsetLeft - ( atual.parentNode.clientWidth - atual.offsetWidth ) / 2;
		destino();
		// Depois de carregar, o salto para o #endereço tira o cursor do campo.
		window.addEventListener( 'load', function () { setTimeout( destino, 0 ); } );
		window.addEventListener( 'hashchange', function () {
			// Já na mesma página: fecha a folha do "+" antes de ir ao formulário.
			var menu = document.getElementById( 'cp-fab-menu' );
			if ( menu && ! menu.hidden ) menu.hidden = true;
			destino();
		} );
	} );
} )();
