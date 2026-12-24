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
		// Telemóvel novo: o topo é escuro também no modo claro.
		var topo = document.querySelector( '.ac-movel-novo .ac-topbar' );
		if ( topo ) cor = getComputedStyle( topo ).backgroundColor;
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
			return document.querySelector( '.ac-modal:not([hidden]), .ac-fab-menu:not([hidden]), .ac-sidebar.is-open, dialog[open], body.ac-conversa-aberta, body.ac-detalhe-aberto' );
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

	// ─── Fase 2 (v2.5.1) ────────────────────────────────────────────────────

	var telemovel = window.matchMedia ? window.matchMedia( '(max-width: 860px)' ) : { matches: false };

	// "Voltar" do Android/iPhone fecha o que estiver aberto por cima (folha,
	// conversa) em vez de sair da página: cada abertura põe uma entrada no
	// histórico; fechar à mão tira-a.
	var camadas = [];
	var ignorarPop = 0;
	function abrirCamada( fechar ) {
		if ( ! telemovel.matches ) return;
		camadas.push( fechar );
		try { history.pushState( { acCamada: camadas.length }, '' ); } catch ( e ) {}
	}
	function fecharCamada( fechar ) {
		var i = camadas.indexOf( fechar );
		if ( i < 0 ) return;
		camadas.splice( i, 1 );
		if ( history.state && history.state.acCamada ) {
			ignorarPop++;
			history.back();
		}
	}
	window.addEventListener( 'popstate', function () {
		if ( ignorarPop ) { ignorarPop--; return; }
		var fechar = camadas.pop();
		if ( fechar ) fechar( true );
	} );

	// Folhas: cada .ac-modal aberta no telemóvel entra no histórico e fecha a
	// arrastar para baixo (a partir do topo, sem conteúdo rolado).
	function folhas() {
		Array.prototype.forEach.call( document.querySelectorAll( '.ac-modal' ), ligarFolha );
	}

	function fecharModal( modal ) {
		var botao = modal.querySelector( '[data-cp-fab-modal-close], .ac-modal-close' );
		if ( botao ) { botao.click(); }
		if ( ! modal.hidden ) {
			modal.hidden = true;
			var fundo = document.getElementById( modal.id + '-backdrop' );
			if ( fundo ) fundo.hidden = true;
		}
	}

	function ligarFolha( modal ) {
		if ( modal.__acFolha ) return;
		modal.__acFolha = true;
		var fechar = function ( pelaHistoria ) {
			if ( pelaHistoria && ! modal.hidden ) fecharModal( modal );
		};
		new MutationObserver( function () {
			if ( modal.hidden ) {
				modal.style.transform = '';
				fecharCamada( fechar );
			} else if ( camadas.indexOf( fechar ) < 0 ) {
				abrirCamada( fechar );
			}
		} ).observe( modal, { attributes: true, attributeFilter: [ 'hidden' ] } );

		if ( modal.classList.contains( 'ac-modal-doc' ) ) return;
		var inicio = null, dist = 0;
		modal.addEventListener( 'touchstart', function ( e ) {
			var campo = e.target.closest( 'input, textarea, select' );
			inicio = ( telemovel.matches && modal.scrollTop <= 0 && ! campo && e.touches.length === 1 ) ? e.touches[0].clientY : null;
			dist = 0;
		}, { passive: true } );
		modal.addEventListener( 'touchmove', function ( e ) {
			if ( null === inicio ) return;
			dist = Math.max( 0, e.touches[0].clientY - inicio );
			modal.classList.add( 'is-a-arrastar' );
			modal.style.transform = 'translateY(' + dist + 'px)';
		}, { passive: true } );
		modal.addEventListener( 'touchend', function () {
			if ( null === inicio ) return;
			inicio = null;
			modal.classList.remove( 'is-a-arrastar' );
			if ( dist > 90 ) {
				fecharModal( modal );
			} else {
				modal.style.transition = 'transform .2s ease';
				modal.style.transform = '';
				setTimeout( function () { modal.style.transition = ''; }, 220 );
			}
		} );
	}

	// Menu do "+" (folha no telemóvel): também fecha com "voltar".
	function menuMais() {
		var menu = document.getElementById( 'cp-fab-menu' );
		var botao = document.getElementById( 'cp-fab-btn' );
		if ( ! menu || ! botao ) return;
		var fechar = function ( pelaHistoria ) {
			if ( pelaHistoria && ! menu.hidden ) botao.click();
		};
		new MutationObserver( function () {
			if ( menu.hidden ) fecharCamada( fechar );
			else if ( camadas.indexOf( fechar ) < 0 ) abrirCamada( fechar );
		} ).observe( menu, { attributes: true, attributeFilter: [ 'hidden' ] } );
	}

	// Pagamentos: no telemóvel, tocar num pagamento abre uma folha com o
	// valor, o prazo, a entidade e a referência (com "Copiar", para colar no
	// homebanking), a guia e o "Já paguei". O visor de PDF ao lado é só do
	// computador.
	function folhaPagamentos() {
		if ( ! document.querySelector( '.ac-pag-linha' ) ) return;
		var fundo = document.createElement( 'div' );
		fundo.id = 'cp-pag-folha-backdrop';
		fundo.className = 'ac-modal-backdrop';
		fundo.hidden = true;
		var folha = document.createElement( 'div' );
		folha.id = 'cp-pag-folha';
		folha.className = 'ac-modal ac-pag-folha';
		folha.setAttribute( 'role', 'dialog' );
		folha.setAttribute( 'aria-modal', 'true' );
		folha.hidden = true;
		document.body.appendChild( fundo );
		document.body.appendChild( folha );
		fundo.addEventListener( 'click', function () { fecharModal( folha ); } );
		ligarFolha( folha );

		function linhaCopiar( rotulo, valor ) {
			var linha = document.createElement( 'div' );
			linha.className = 'ac-pag-folha-dado';
			linha.innerHTML = '<span class="ac-pag-folha-rotulo"></span><span class="ac-pag-folha-valor"></span><button type="button" class="ac-btn ac-btn-ghost ac-pag-copiar">Copiar</button>';
			linha.children[0].textContent = rotulo;
			linha.children[1].textContent = valor;
			linha.children[2].addEventListener( 'click', function () {
				var b = this;
				var limpo = valor.replace( /\s+/g, '' );
				( navigator.clipboard ? navigator.clipboard.writeText( limpo ) : Promise.reject() ).then( function () {
					b.textContent = 'Copiado';
					b.classList.add( 'is-ok' );
					setTimeout( function () { b.textContent = 'Copiar'; b.classList.remove( 'is-ok' ); }, 1800 );
				}, function () {} );
			} );
			return linha;
		}

		// As linhas (cp_ac_movel_pag_linha) trazem os dados em data-* e o
		// formulário do "Já paguei" dentro de um <template>.
		function abrir( item ) {
			folha.innerHTML = '';
			var cab = document.createElement( 'div' );
			cab.className = 'ac-modal-head';
			cab.innerHTML = '<h3></h3><button type="button" class="ac-modal-close" aria-label="Fechar"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"></path></svg></button>';
			cab.querySelector( 'h3' ).textContent = item.getAttribute( 'data-titulo' );
			cab.querySelector( 'button' ).addEventListener( 'click', function () {
				folha.hidden = true;
				fundo.hidden = true;
			} );
			folha.appendChild( cab );

			var valor = document.createElement( 'div' );
			valor.className = 'ac-pag-folha-montante';
			valor.textContent = item.getAttribute( 'data-valor' );
			folha.appendChild( valor );
			if ( item.getAttribute( 'data-prazo' ) ) {
				var prazo = document.createElement( 'div' );
				prazo.className = 'ac-pag-folha-prazo';
				prazo.textContent = 'Prazo: ' + item.getAttribute( 'data-prazo' );
				folha.appendChild( prazo );
			}

			var dados = document.createElement( 'div' );
			dados.className = 'ac-pag-folha-dados';
			[ [ 'Entidade', 'data-entidade' ], [ 'Referência', 'data-referencia' ] ].forEach( function ( d ) {
				var v = item.getAttribute( d[1] );
				if ( v ) dados.appendChild( linhaCopiar( d[0], v ) );
			} );
			if ( dados.firstChild ) folha.appendChild( dados );

			var acoes = document.createElement( 'div' );
			acoes.className = 'ac-pag-folha-acoes';
			var pdf = item.getAttribute( 'data-pdf' );
			if ( pdf ) {
				var ver = document.createElement( 'a' );
				ver.className = 'ac-btn acm-botao2';
				ver.href = pdf;
				ver.target = '_blank';
				ver.rel = 'noopener';
				ver.textContent = 'Ver guia';
				acoes.appendChild( ver );
				var descarregar = document.createElement( 'a' );
				descarregar.className = 'ac-btn acm-botao2';
				descarregar.href = pdf;
				descarregar.setAttribute( 'download', '' );
				descarregar.textContent = 'Descarregar guia';
				acoes.appendChild( descarregar );
			}
			var modelo = item.querySelector( 'template' );
			if ( modelo ) acoes.appendChild( modelo.content.cloneNode( true ) );
			folha.appendChild( acoes );

			fundo.hidden = false;
			folha.hidden = false;
		}

		document.addEventListener( 'click', function ( e ) {
			if ( ! telemovel.matches ) return;
			var item = e.target.closest( 'button.ac-pag-linha' );
			if ( ! item ) return;
			e.stopPropagation();
			abrir( item );
		}, true );
	}

	// Mensagens: no telemóvel a conversa abre em ecrã inteiro, como numa app
	// de mensagens (lista em cima, caixa de escrever presa em baixo), com
	// "voltar" para a lista.
	function conversaEcraInteiro() {
		var painel = document.getElementById( 'cp-conversa-painel' );
		if ( ! painel ) return;
		var voltar = document.createElement( 'button' );
		voltar.type = 'button';
		voltar.className = 'ac-conversa-voltar';
		voltar.setAttribute( 'aria-label', 'Voltar às conversas' );
		voltar.innerHTML = '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"></path></svg>';
		var conteudo = document.getElementById( 'cp-conversa-painel-conteudo' );
		if ( conteudo ) conteudo.insertBefore( voltar, conteudo.firstChild );

		var fechar = function () {
			document.body.classList.remove( 'ac-conversa-aberta' );
		};
		voltar.addEventListener( 'click', function () {
			fechar();
			fecharCamada( fechar );
		} );
		document.addEventListener( 'click', function ( e ) {
			if ( ! telemovel.matches || ! e.target.closest( '.ac-conversa-row-click' ) ) return;
			document.body.classList.add( 'ac-conversa-aberta' );
			if ( camadas.indexOf( fechar ) < 0 ) abrirCamada( fechar );
		} );

		// Mensagens novas: desce até à última, se já se estava lá em baixo.
		var corpo = document.getElementById( 'cp-conversa-painel-corpo' );
		if ( ! corpo ) return;
		new MutationObserver( function () {
			var lista = document.getElementById( 'cp-mensagens-lista' );
			if ( ! lista || ! document.body.classList.contains( 'ac-conversa-aberta' ) ) return;
			if ( ! lista.__acVisto || lista.__acPerto ) lista.scrollTop = lista.scrollHeight;
			lista.__acVisto = true;
			if ( ! lista.__acOuvir ) {
				lista.__acOuvir = true;
				lista.addEventListener( 'scroll', function () {
					lista.__acPerto = lista.scrollHeight - lista.scrollTop - lista.clientHeight < 60;
				}, { passive: true } );
				lista.__acPerto = true;
			}
		} ).observe( corpo, { childList: true, subtree: true } );
	}

	// Backoffice (v2.6.1): listas com o detalhe ao lado (Contas correntes,
	// Recebimentos). No telemóvel o detalhe abre em ecrã inteiro, com o nome
	// em cima e "voltar"; os scripts das próprias vistas continuam a escolher
	// qual painel se vê. As linhas do telemóvel (data-acm-abrir="rec-<id>")
	// tocam no item da lista do computador, que lá está escondida.
	function detalheEcraInteiro() {
		[
			{ item: '.cp-bocc-item', lado: '.cp-bocc-lado', nome: '.cp-bocc-item-nome', chave: 'cc' },
			{ item: '.cp-rec-item', lado: '.cp-rec-lado', titulo: 'Recibo por emitir', chave: 'rec' }
		].forEach( function ( c ) {
			var lado = document.querySelector( c.lado );
			if ( ! lado ) return;
			var cab = document.createElement( 'div' );
			cab.className = 'ac-detalhe-cab';
			cab.innerHTML = '<button type="button" class="ac-detalhe-voltar" aria-label="Voltar"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"></path></svg></button><span class="ac-detalhe-titulo"></span>';
			lado.insertBefore( cab, lado.firstChild );
			var origem = null;
			var fechar = function () {
				lado.classList.remove( 'is-ecra' );
				document.body.classList.remove( 'ac-detalhe-aberto' );
				if ( origem ) origem.focus( { preventScroll: true } );
				origem = null;
			};
			function itemDe( id ) {
				return Array.prototype.filter.call( document.querySelectorAll( c.item ), function ( i ) { return i.getAttribute( 'data-' + c.chave ) === id; } )[0];
			}
			cab.querySelector( 'button' ).addEventListener( 'click', function () {
				fechar();
				fecharCamada( fechar );
			} );
			document.addEventListener( 'click', function ( e ) {
				var linha = e.target.closest( '[data-acm-abrir^="' + c.chave + '-"]' );
				if ( linha ) {
					var alvo = itemDe( linha.getAttribute( 'data-acm-abrir' ).slice( c.chave.length + 1 ) );
					if ( alvo ) alvo.click();
					origem = linha;
					return;
				}
				var item = e.target.closest( c.item );
				if ( ! item || ! telemovel.matches ) return;
				var nome = c.nome && item.querySelector( c.nome );
				cab.querySelector( '.ac-detalhe-titulo' ).textContent = c.titulo || ( nome ? nome.textContent.trim() : '' );
				lado.classList.add( 'is-ecra' );
				lado.scrollTop = 0;
				document.body.classList.add( 'ac-detalhe-aberto' );
				if ( camadas.indexOf( fechar ) < 0 ) abrirCamada( fechar );
				cab.querySelector( 'button' ).focus( { preventScroll: true } );
			} );
			// ?rec=<id>: aviso de um recebimento, ou pedido recusado com erros.
			var pedido = 'rec' === c.chave && telemovel.matches && new URLSearchParams( location.search ).get( 'rec' );
			var inicial = pedido && itemDe( pedido );
			if ( inicial ) inicial.click();
		} );
	}

	// Backoffice, listas do telemóvel: "Só com dívida" (com a procura de
	// ac-movel-lista.js) e grupos recolhidos que se abrem enquanto se procura.
	function listasEquipa() {
		Array.prototype.forEach.call( document.querySelectorAll( '.ac-equipa [data-acm-procura]' ), function ( campo ) {
			var lista = document.querySelector( campo.getAttribute( 'data-acm-procura' ) );
			if ( ! lista ) return;
			var chip = document.querySelector( '[data-acm-divida="' + campo.getAttribute( 'data-acm-procura' ) + '"]' );
			var grupos = lista.querySelectorAll( 'details[data-acm-grupo]' );
			function atualizar() {
				Array.prototype.forEach.call( grupos, function ( g ) { g.open = !! campo.value.trim(); } );
				if ( ! chip ) return;
				var so = 'true' === chip.getAttribute( 'aria-pressed' );
				var ha = !! lista.querySelector( '[data-procura]:not([hidden])' + ( so ? '[data-divida="1"]' : '' ) );
				lista.classList.toggle( 'is-so-divida', so );
				lista.querySelector( '[data-acm-grupo]' ).hidden = ! ha;
				lista.querySelector( '[data-acm-nada]' ).hidden = ha;
			}
			campo.addEventListener( 'input', atualizar );
			if ( chip ) {
				chip.addEventListener( 'click', function () {
					var so = 'true' !== chip.getAttribute( 'aria-pressed' );
					chip.setAttribute( 'aria-pressed', so );
					chip.classList.toggle( 'is-on', so );
					atualizar();
				} );
			}
			if ( campo.value ) atualizar();
		} );
	}

	// Backoffice: no telemóvel o avatar leva ao "Mais" (o menu do avatar só
	// tinha as notificações, que passaram para lá).
	function avatarEquipa() {
		if ( ! document.body.classList.contains( 'ac-equipa' ) ) return;
		var botao = document.getElementById( 'cp-user-menu-btn' );
		var mais = document.querySelector( '.ac-tabbar-item:last-child' );
		if ( ! botao || ! mais ) return;
		botao.addEventListener( 'click', function ( e ) {
			if ( ! telemovel.matches ) return;
			e.stopImmediatePropagation();
			window.location.href = mais.href;
		}, true );
	}

	// Telemóvel: enquanto a página seguinte não chega, uma linha no topo e o
	// separador tocado já marcado, para se ver que o toque foi aceite.
	function avisoDeNavegacao() {
		var linha = document.createElement( 'div' ), espera;
		linha.className = 'acm-a-abrir';
		linha.hidden = true;
		linha.setAttribute( 'aria-hidden', 'true' );
		document.body.appendChild( linha );
		var separadores = Array.prototype.slice.call( document.querySelectorAll( '.ac-tabbar-item' ) );
		var ativo = document.querySelector( '.ac-tabbar-item.is-active' );
		function marcar( qual ) {
			separadores.forEach( function ( i ) { i.classList.toggle( 'is-active', i === qual ); } );
		}
		function parar() {
			clearTimeout( espera );
			linha.hidden = true;
			marcar( ativo );
		}
		function mostrar() {
			clearTimeout( espera );
			linha.hidden = false;
			espera = setTimeout( parar, 15000 ); // se a página não chegar a mudar
		}
		// No window, para correr depois dos outros e saber se cancelaram o toque.
		window.addEventListener( 'click', function ( e ) {
			var a = e.target.closest ? e.target.closest( 'a[href]' ) : null;
			if ( ! telemovel.matches || ! a || e.defaultPrevented || e.button || e.ctrlKey || e.metaKey || e.shiftKey || a.target || a.hasAttribute( 'download' ) ) return;
			// Só páginas da app: um PDF ou uma ligação de fora não mudam de ecrã aqui.
			if ( a.origin !== location.origin || a.pathname !== location.pathname ) return;
			if ( a.hash && a.search === location.search ) return;
			mostrar();
			if ( a.classList.contains( 'ac-tabbar-item' ) ) marcar( a );
		} );
		window.addEventListener( 'submit', function ( e ) {
			if ( telemovel.matches && ! e.defaultPrevented && ! e.target.target ) mostrar();
		} );
		window.addEventListener( 'pageshow', function ( e ) { if ( e.persisted ) parar(); } );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		avisoDeNavegacao();
		detalheEcraInteiro();
		listasEquipa();
		avatarEquipa();
		corDoTopo();
		new MutationObserver( corDoTopo ).observe( document.documentElement, { attributes: true, attributeFilter: [ 'data-theme' ] } );
		numeroNoIcone();
		ecraMais();
		puxarParaAtualizar();
		folhas();
		menuMais();
		folhaPagamentos();
		conversaEcraInteiro();
	} );
} )();
