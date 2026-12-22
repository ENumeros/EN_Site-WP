// Mensagens (Área de Cliente / Backoffice) — várias conversas por
// empresa, cada uma com o seu assunto. Lê e envia por REST, sem
// recarregar a página (exceto ao criar uma conversa no Backoffice, ou
// pelo atalho "Nova conversa" do "+" na Área de Cliente — nesses dois
// casos navega logo para onde a conversa fica visível, mesmo padrão já
// usado para trocar de empresa no Backoffice). Depende de
// window.cpMensagens = { restUrl, restNonce, empresaId }, definido
// inline por cp_enqueue_assets() em functions.php. Mesmo estilo de
// pedido (fetch + X-WP-Nonce) de assets/js/push.js.
( function () {
	'use strict';

	var INTERVALO_MS = 12000;

	function pedirApi( metodo, caminho, corpo ) {
		// "Ver como o cliente" (equipa, só leitura): lê, mas não grava nada —
		// nem sequer marca conversas como lidas.
		if ( window.cpPreVisualizacao && 'GET' !== metodo ) {
			return Promise.resolve( {} );
		}
		var opcoes = {
			method: metodo,
			headers: { 'X-WP-Nonce': window.cpMensagens.restNonce },
			credentials: 'same-origin',
		};
		if ( corpo ) {
			opcoes.headers['Content-Type'] = 'application/json';
			opcoes.body = JSON.stringify( corpo );
		}
		return fetch( window.cpMensagens.restUrl + caminho, opcoes ).then( function ( resposta ) {
			if ( ! resposta.ok ) throw new Error( 'Pedido falhou' );
			return resposta.json();
		} );
	}

	function escapar( texto ) {
		var div = document.createElement( 'div' );
		div.textContent = texto || '';
		return div.innerHTML;
	}

	function escaparAtributo( texto ) {
		return escapar( String( texto ) ).replace( /"/g, '&quot;' );
	}

	function fecharModal( modal ) {
		if ( ! modal ) return;
		var backdrop = document.getElementById( modal.id + '-backdrop' );
		modal.hidden = true;
		if ( backdrop ) backdrop.hidden = true;
	}

	// ─── Telemóvel (inc/area-cliente-movel-conversas.php) ──────────────────

	var telemovel = window.matchMedia ? window.matchMedia( '(max-width: 860px)' ) : { matches: false };
	var DIA_MS = 86400000;
	var MESES  = [ 'jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez' ];
	var ICONE_MENSAGEM = '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 5.5h16v11H8l-4 3.5z"></path></svg>';

	// As datas vêm como "AAAA-MM-DD hh:mm:ss" no fuso do site: contam-se em
	// UTC dos dois lados, com o fuso do site em data-acm-fuso (segundos).
	function agoraNoSite() {
		var el = document.querySelector( '[data-acm-fuso]' );
		return Date.now() + ( el ? parseInt( el.getAttribute( 'data-acm-fuso' ), 10 ) || 0 : 0 ) * 1000;
	}
	function instante( em ) {
		return Date.parse( String( em ).replace( ' ', 'T' ) + 'Z' );
	}
	function diaCurto( t ) {
		var d = new Date( t );
		var ano = d.getUTCFullYear() === new Date( agoraNoSite() ).getUTCFullYear() ? '' : ' ' + d.getUTCFullYear();
		return d.getUTCDate() + ' ' + MESES[ d.getUTCMonth() ] + ano;
	}
	// Quantos dias antes de hoje (0 = hoje).
	function diasAtras( t ) {
		return Math.floor( agoraNoSite() / DIA_MS ) - Math.floor( t / DIA_MS );
	}

	// Igual a cp_ac_movel_quando().
	function quando( em ) {
		var t = instante( em );
		if ( isNaN( t ) ) return '';
		var dias = diasAtras( t );
		if ( 1 === dias ) return 'ontem';
		if ( dias > 1 ) return diaCurto( t );
		var min = Math.floor( ( agoraNoSite() - t ) / 60000 );
		if ( min < 1 ) return 'agora';
		return min < 60 ? 'há ' + min + ' min' : 'há ' + Math.floor( min / 60 ) + ' h';
	}

	// Igual a cp_ac_movel_linha_conversa().
	function linhaConversaMovel( conversa ) {
		var id = escaparAtributo( conversa.id );
		return (
			'<button type="button" class="acm-linha ac-conversa-row-click" data-conversa-id="' + id + '" data-assunto="' + escaparAtributo( conversa.assunto ) + '">' +
				'<span class="acm-icone' + ( conversa.por_ler ? ' is-ambar' : '' ) + '">' + ICONE_MENSAGEM + '</span>' +
				'<span class="acm-texto acm-conversa-texto"><b>' + escapar( conversa.assunto ) + '</b><span>' + escapar( conversa.ultima_mensagem ) + '</span></span>' +
				'<span class="acm-fim acm-quando"><span>' + quando( conversa.ultima_mensagem_em ) + '</span>' +
				( conversa.por_ler ? '<span class="ac-conversa-badge">' + conversa.por_ler + '</span>' : '' ) + '</span>' +
			'</button>'
		);
	}

	function pecaMovel( classe, texto ) {
		var el = document.createElement( 'div' );
		el.className = classe + ' acm-so-movel';
		el.textContent = texto;
		return el;
	}

	// Junta às mensagens o que só se vê no telemóvel: o dia, quem escreve
	// (só quando muda) e a hora de cada uma.
	function decorarMensagens( lista ) {
		var dia = null, autor = null;
		Array.prototype.forEach.call( lista.querySelectorAll( '.ac-mensagem[data-em]' ), function ( el ) {
			var t = instante( el.getAttribute( 'data-em' ) );
			if ( isNaN( t ) || el.querySelector( '.acm-hora' ) ) return;
			var d = Math.floor( t / DIA_MS );
			if ( d !== dia ) {
				dia = d;
				var dias = diasAtras( t );
				lista.insertBefore( pecaMovel( 'acm-dia', dias < 1 ? 'Hoje' : ( 1 === dias ? 'Ontem' : diaCurto( t ) ) ), el );
			}
			if ( el.getAttribute( 'data-autor' ) !== autor ) {
				autor = el.getAttribute( 'data-autor' );
				var nome = el.getAttribute( 'data-nome' ) || ( el.classList.contains( 'ac-mensagem-equipa' ) ? 'Entre Números' : 'Cliente' );
				el.insertBefore( pecaMovel( 'acm-autor', nome ), el.firstChild );
			}
			el.appendChild( pecaMovel( 'acm-hora', el.getAttribute( 'data-em' ).slice( 11, 16 ) ) );
		} );
	}

	// A lista fica no fim enquanto quem lê estiver no fim: também quando a
	// caixa cresce ou o teclado abre. Quem subiu para reler não é puxado.
	function seguirFim( lista ) {
		if ( lista.__acmSegue || ! telemovel.matches ) return;
		lista.__acmSegue = true;
		lista.__acmFim = true;
		lista.addEventListener( 'scroll', function () {
			lista.__acmFim = lista.scrollHeight - lista.scrollTop - lista.clientHeight < 60;
		}, { passive: true } );
		if ( window.ResizeObserver ) {
			new ResizeObserver( function () {
				if ( lista.__acmFim ) lista.scrollTop = lista.scrollHeight;
			} ).observe( lista );
		}
	}

	// A caixa de escrever cresce com o texto (até ao max-height do CSS).
	function ajustarCampo( campo ) {
		if ( ! telemovel.matches ) return;
		campo.style.height = 'auto';
		if ( campo.value ) campo.style.height = ( campo.scrollHeight + 2 ) + 'px';
		else campo.style.height = '';
	}

	function fecharMenus( exceto ) {
		Array.prototype.forEach.call( document.querySelectorAll( '[data-acm-menu][open]' ), function ( menu ) {
			if ( menu !== exceto ) menu.open = false;
		} );
	}

	// Página da empresa (equipa): os separadores são âncoras e o CSS mostra o
	// que estiver no endereço (:target); aqui marca-se qual é.
	function separadoresEmpresa() {
		var abas = document.querySelector( '[data-acm-abas]' );
		if ( ! abas ) return;
		function marcar() {
			var atual = abas.querySelector( 'a[href="' + window.location.hash.replace( /["\\]/g, '' ) + '"]' );
			if ( ! atual ) return;
			Array.prototype.forEach.call( abas.querySelectorAll( 'a' ), function ( a ) {
				if ( a === atual ) a.setAttribute( 'aria-current', 'page' );
				else a.removeAttribute( 'aria-current' );
			} );
		}
		abas.addEventListener( 'click', function ( evento ) {
			var a = evento.target.closest( 'a' );
			if ( ! a ) return;
			evento.preventDefault();
			window.location.replace( a.getAttribute( 'href' ) ); // sem encher o histórico
		} );
		window.addEventListener( 'hashchange', marcar );
		marcar();

		var mudar = document.querySelector( '[data-acm-mudar-empresa]' );
		if ( mudar ) mudar.addEventListener( 'change', function () {
			var atual = abas.querySelector( '[aria-current]' );
			if ( mudar.value ) window.location.href = mudar.value + ( atual ? atual.getAttribute( 'href' ) : '' );
		} );
	}

	// ─── Mensagens de uma conversa ──────────────────────────────────────────

	function linhaMensagem( mensagem ) {
		return (
			'<div class="ac-mensagem ac-mensagem-' + mensagem.autor_tipo + '" data-id="' + mensagem.id + '" data-em="' + escaparAtributo( mensagem.enviado_em ) + '" data-autor="' + escaparAtributo( mensagem.autor_user_id ) + '" data-nome="' + escaparAtributo( mensagem.autor_nome || '' ) + '">' +
				'<div class="ac-mensagem-meta">' + escapar( mensagem.autor_nome ) + ' — há ' + escapar( mensagem.enviado_ha ) + '</div>' +
				'<div class="ac-mensagem-texto">' + escapar( mensagem.texto ) + '</div>' +
			'</div>'
		);
	}

	function renderizarMensagens( lista, mensagens ) {
		if ( ! mensagens.length ) {
			lista.innerHTML = '<div class="ac-mensagens-vazio">Ainda sem mensagens nesta conversa.</div>';
			return;
		}
		lista.innerHTML = mensagens.map( linhaMensagem ).join( '' );
		decorarMensagens( lista );
	}

	function formularioMensagemHtml( empresaId, conversaId, formId ) {
		return (
			'<form id="' + formId + '" data-cp-mensagens-form class="ac-mensagem-form">' +
				'<input type="hidden" name="empresa_id" value="' + empresaId + '">' +
				'<input type="hidden" name="conversa_id" value="' + conversaId + '">' +
				'<textarea name="texto" required rows="1" class="ac-mensagem-campo" placeholder="Escreva uma mensagem…"></textarea>' +
				'<button class="ac-btn ac-btn-ghost" type="submit">Enviar</button>' +
			'</form>'
		);
	}

	// ─── Conversas ──────────────────────────────────────────────────────────

	function linhaConversa( conversa ) {
		var badge = conversa.por_ler ? '<span class="ac-conversa-badge">' + conversa.por_ler + '</span>' : '';
		var arquivada = !! conversa.arquivada;
		var arquivarLabel = arquivada ? 'Repor' : 'Arquivar';
		var apagarBtn = conversa.pode_apagar
			? (
				'<button type="button" class="ac-conversa-btn ac-conversa-btn-apagar" data-cp-conversa-apagar data-conversa-id="' + conversa.id + '" aria-label="Apagar" title="Apagar">' +
					'<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"></path></svg>' +
				'</button>'
			)
			: '';
		return (
			'<div class="ac-conversa-row" data-conversa-id="' + conversa.id + '">' +
				'<button type="button" class="ac-conversa-row-click" data-conversa-id="' + conversa.id + '">' +
					'<span class="ac-conversa-row-head"><span class="ac-conversa-assunto">' + escapar( conversa.assunto ) + '</span>' + badge + '</span>' +
					'<span class="ac-conversa-resumo">' + escapar( conversa.ultima_mensagem ) + '</span>' +
				'</button>' +
				'<span class="ac-conversa-row-acoes">' +
					'<button type="button" class="ac-conversa-btn" data-cp-conversa-arquivar data-conversa-id="' + conversa.id + '" data-arquivar="' + ( arquivada ? '0' : '1' ) + '" aria-label="' + arquivarLabel + '" title="' + arquivarLabel + '">' +
						'<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7h18M4 7v12a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1V7M9.5 12h5"></path></svg>' +
					'</button>' +
					apagarBtn +
				'</span>' +
			'</div>'
		);
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		separadoresEmpresa();
		document.addEventListener( 'click', function ( evento ) {
			fecharMenus( evento.target.closest( 'summary' ) ? evento.target.closest( '[data-acm-menu]' ) : null );
		} );
		document.addEventListener( 'keydown', function ( evento ) {
			if ( 'Escape' === evento.key ) fecharMenus( null );
		} );
		document.addEventListener( 'input', function ( evento ) {
			if ( evento.target.matches( '.ac-mensagem-campo' ) ) ajustarCampo( evento.target );
		} );

		if ( ! window.cpMensagens || ! window.cpMensagens.empresaId ) return;
		var empresaId = window.cpMensagens.empresaId;

		var avatarBadge       = document.getElementById( 'cp-mensagens-badge' );
		var dropdownBadge     = document.getElementById( 'cp-mensagens-dropdown-badge' );
		var listaConversasEl  = document.getElementById( 'cp-conversas-lista' );
		var listaMovelEl      = document.getElementById( 'acm-conversas-lista' );
		var painelVazio       = document.getElementById( 'cp-conversa-painel-vazio' );
		var painelConteudo    = document.getElementById( 'cp-conversa-painel-conteudo' );

		var conversasCache      = [];
		var timerConversas      = null;
		var timerConversaAberta = null;
		var conversaAbertaId    = null;
		var estadoAtual         = 'ativas';

		// ─── Lista de conversas + badges (avatar e link do dropdown) ───────

		function marcarLinhaAtiva() {
			if ( ! listaConversasEl ) return;
			listaConversasEl.querySelectorAll( '.ac-conversa-row' ).forEach( function ( linha ) {
				linha.classList.toggle( 'is-ativa', linha.getAttribute( 'data-conversa-id' ) === conversaAbertaId );
			} );
		}

		// Separador "Ativas" / "Arquivadas" acima da lista — só existe na
		// página de Mensagens da Área de Cliente (não no Backoffice).
		var botoesFiltro = document.querySelectorAll( '[data-cp-conversas-filtro]' );
		botoesFiltro.forEach( function ( botao ) {
			botao.addEventListener( 'click', function () {
				estadoAtual = botao.getAttribute( 'data-cp-conversas-filtro' );
				botoesFiltro.forEach( function ( b ) {
					var ligado = b.getAttribute( 'data-cp-conversas-filtro' ) === estadoAtual;
					if ( b.classList.contains( 'ac-bo-chip' ) ) {
						b.classList.toggle( 'is-on', ligado );
						b.setAttribute( 'aria-pressed', ligado ? 'true' : 'false' );
						return;
					}
					b.classList.toggle( 'ac-btn-primary', ligado );
					b.classList.toggle( 'ac-btn-ghost', ! ligado );
				} );
				atualizarConversas();
			} );
		} );

		// Três pontos da conversa aberta: arquivar/repor e, se ninguém
		// respondeu ainda, apagar (a mesma regra do servidor).
		function atualizarMenu() {
			var menu = document.querySelector( '#cp-conversa-painel-conteudo [data-acm-menu]' );
			if ( ! menu || ! conversaAbertaId ) return;
			var conversa  = conversasCache.filter( function ( c ) { return c.id === conversaAbertaId; } )[ 0 ];
			var arquivada = conversa ? !! conversa.arquivada : 'ativas' === estadoAtual && menu.__acmId === conversaAbertaId && menu.__acmArquivada;
			var arquivar  = menu.querySelector( '[data-cp-conversa-arquivar]' );
			var apagar    = menu.querySelector( '[data-cp-conversa-apagar]' );
			arquivar.setAttribute( 'data-conversa-id', conversaAbertaId );
			arquivar.setAttribute( 'data-arquivar', arquivada ? '0' : '1' );
			arquivar.textContent = arquivada ? 'Repor nas ativas' : 'Arquivar conversa';
			apagar.setAttribute( 'data-conversa-id', conversaAbertaId );
			apagar.hidden = ! ( conversa && conversa.pode_apagar );
			menu.__acmId = conversaAbertaId;
			menu.__acmArquivada = arquivada;
		}

		// Fecha o ecrã inteiro do telemóvel (ac-app.js trata do histórico).
		function sairDaConversa() {
			var voltar = document.querySelector( '.ac-conversa-voltar' );
			if ( voltar && document.body.classList.contains( 'ac-conversa-aberta' ) ) voltar.click();
		}

		function atualizarConversas() {
			var estado = estadoAtual;
			return pedirApi( 'GET', '/conversas?empresa_id=' + empresaId + '&estado=' + estado ).then( function ( dados ) {
				if ( estado !== estadoAtual ) return; // entretanto mudou de separador
				conversasCache = dados.conversas || [];
				atualizarMenu();
				if ( listaMovelEl ) {
					listaMovelEl.innerHTML = conversasCache.map( linhaConversaMovel ).join( '' );
					listaMovelEl.hidden = ! conversasCache.length;
					Array.prototype.forEach.call( document.querySelectorAll( '[data-acm-vazio]' ), function ( el ) {
						el.hidden = conversasCache.length > 0 || el.getAttribute( 'data-acm-vazio' ) !== estado;
					} );
				}
				if ( listaConversasEl ) {
					listaConversasEl.innerHTML = conversasCache.length
						? conversasCache.map( linhaConversa ).join( '' )
						: '<div class="ac-mensagens-vazio">Sem conversas — comece uma acima.</div>';
					marcarLinhaAtiva();
				}
				var temPorLer = dados.por_ler_total > 0;
				if ( avatarBadge ) avatarBadge.hidden = ! temPorLer;
				// Ícone de mensagens no topo (telemóvel novo).
				document.querySelectorAll( '[data-acm-mensagens]' ).forEach( function ( el ) {
					el.hidden = ! temPorLer;
					el.textContent = dados.por_ler_total > 9 ? '9+' : dados.por_ler_total;
				} );
				if ( dropdownBadge ) {
					dropdownBadge.hidden = ! temPorLer;
					dropdownBadge.textContent = dados.por_ler_total;
				}
			} ).catch( function () { /* próximo poll tenta outra vez */ } );
		}

		function iniciarPollConversas() {
			if ( timerConversas ) return;
			timerConversas = setInterval( atualizarConversas, INTERVALO_MS );
		}

		function pararPollConversas() {
			clearInterval( timerConversas );
			timerConversas = null;
		}

		atualizarConversas();
		iniciarPollConversas();

		// ─── Mensagens de uma conversa aberta ───────────────────────────────

		// $irAoFim: acabou de abrir ou de enviar. No telemóvel, uma atualização
		// automática sem nada de novo não mexe na lista.
		function carregarMensagensConversa( conversaId, irAoFim ) {
			pedirApi( 'GET', '/mensagens?empresa_id=' + empresaId + '&conversa_id=' + conversaId ).then( function ( dados ) {
				var lista = document.getElementById( 'cp-mensagens-lista' );
				if ( ! lista ) return;
				var mensagens = dados.mensagens || [];
				if ( telemovel.matches ) {
					var chave = conversaId + '|' + Math.floor( agoraNoSite() / DIA_MS ) + '|' + mensagens.map( function ( m ) { return m.id; } ).join();
					if ( chave !== lista.__acmChave ) {
						seguirFim( lista );
						var ficarEm = lista.scrollTop;
						renderizarMensagens( lista, mensagens );
						lista.__acmChave = chave;
						if ( ! irAoFim && ! lista.__acmFim ) lista.scrollTop = ficarEm;
					}
					if ( irAoFim || lista.__acmFim ) lista.scrollTop = lista.scrollHeight;
					return;
				}
				renderizarMensagens( lista, mensagens );
				lista.scrollTop = lista.scrollHeight;
			} ).catch( function () { /* próximo poll tenta outra vez */ } );
		}

		function pararPollConversaAberta() {
			clearInterval( timerConversaAberta );
			timerConversaAberta = null;
			conversaAbertaId = null;
		}

		// Página de Mensagens: clicar numa conversa mostra-a logo na coluna
		// da direita, montada aqui (não dá para pré-renderizar todas as
		// conversas sem saber quantas há) — sempre visível, sem abrir/fechar
		// nada; trocar de conversa é só clicar noutra linha.
		function abrirConversaPainel( conversaId, assunto ) {
			if ( ! painelConteudo ) return;
			var titulo = document.getElementById( 'cp-conversa-painel-titulo' );
			var corpo  = document.getElementById( 'cp-conversa-painel-corpo' );
			if ( titulo ) titulo.textContent = assunto;
			if ( corpo ) {
				corpo.innerHTML = '<div id="cp-mensagens-lista" class="ac-mensagens-lista"></div><div style="margin-top:14px">' +
					formularioMensagemHtml( empresaId, conversaId, 'cp-mensagens-form-painel' ) + '</div>';
			}
			if ( painelVazio ) painelVazio.hidden = true;
			painelConteudo.hidden = false;

			pararPollConversaAberta();
			conversaAbertaId = conversaId;
			marcarLinhaAtiva();
			fecharMenus( null );
			atualizarMenu();
			carregarMensagensConversa( conversaId, true );
			pedirApi( 'POST', '/mensagens/marcar-lida', { empresa_id: empresaId, conversa_id: conversaId } ).then( atualizarConversas );
			timerConversaAberta = setInterval( function () { carregarMensagensConversa( conversaId ); }, INTERVALO_MS );
		}

		document.addEventListener( 'click', function ( evento ) {
			var linha = evento.target.closest( '.ac-conversa-row-click' );
			if ( ! linha ) return;
			var id = linha.getAttribute( 'data-conversa-id' );
			var conversa = conversasCache.filter( function ( c ) { return c.id === id; } )[ 0 ];
			var assunto = conversa ? conversa.assunto : linha.getAttribute( 'data-assunto' );
			if ( null !== assunto ) abrirConversaPainel( id, assunto );
		} );

		// Arquivar/repor e apagar — tanto na lista da Área de Cliente (cada
		// linha tem os seus botões) como no cabeçalho da conversa aberta no
		// Backoffice (sem o painel próprio: recarrega a página, mesmo padrão
		// já usado para trocar de empresa/conversa aqui).
		document.addEventListener( 'click', function ( evento ) {
			var botaoArquivar = evento.target.closest( '[data-cp-conversa-arquivar]' );
			if ( botaoArquivar ) {
				evento.preventDefault();
				var conversaId = botaoArquivar.getAttribute( 'data-conversa-id' );
				var arquivar   = botaoArquivar.getAttribute( 'data-arquivar' ) === '1';
				pedirApi( 'POST', '/conversas/arquivar', { empresa_id: empresaId, conversa_id: conversaId, arquivar: arquivar } ).then( function () {
					var lista = document.querySelector( '[data-acm-voltar-lista]' );
					if ( ! painelConteudo && arquivar && lista && telemovel.matches ) { window.location.href = lista.href; return; }
					if ( ! painelConteudo ) { window.location.reload(); return; }
					sairDaConversa();
					if ( conversaAbertaId === conversaId ) {
						pararPollConversaAberta();
						if ( painelVazio ) painelVazio.hidden = false;
						if ( painelConteudo ) painelConteudo.hidden = true;
					}
					atualizarConversas();
				} );
				return;
			}

			var botaoApagar = evento.target.closest( '[data-cp-conversa-apagar]' );
			if ( botaoApagar ) {
				evento.preventDefault();
				if ( ! window.confirm( 'Apagar esta conversa? Não pode ser desfeito.' ) ) return;
				var conversaIdApagar = botaoApagar.getAttribute( 'data-conversa-id' );
				pedirApi( 'POST', '/conversas/apagar', { empresa_id: empresaId, conversa_id: conversaIdApagar } ).then( function () {
					var lista = document.querySelector( '[data-acm-voltar-lista]' );
					if ( ! painelConteudo && lista && telemovel.matches ) { window.location.href = lista.href; return; }
					sairDaConversa();
					if ( ! painelConteudo ) {
						var urlBO = new URL( window.location.href );
						urlBO.searchParams.delete( 'conversa_id' );
						window.location.href = urlBO.toString();
						return;
					}
					if ( conversaAbertaId === conversaIdApagar ) {
						pararPollConversaAberta();
						if ( painelVazio ) painelVazio.hidden = false;
						if ( painelConteudo ) painelConteudo.hidden = true;
					}
					atualizarConversas();
				} ).catch( function () {
					window.alert( 'Não foi possível apagar — já há resposta nesta conversa.' );
				} );
			}
		} );

		// Veio de "Nova conversa" no "+" do Dashboard (navegação completa,
		// não SPA) — a página de Mensagens já abre a conversa criada.
		if ( painelConteudo ) {
			var conversaNaUrl = new URLSearchParams( window.location.search ).get( 'conversa_id' );
			if ( conversaNaUrl ) {
				atualizarConversas().then( function () {
					var conversa = conversasCache.filter( function ( c ) { return c.id === conversaNaUrl; } )[ 0 ];
					if ( ! conversa ) return;
					// No telemóvel, como se tocasse na linha: abre em ecrã inteiro.
					var linha = telemovel.matches && listaMovelEl ? listaMovelEl.querySelector( '[data-conversa-id="' + conversa.id + '"]' ) : null;
					if ( linha ) linha.click();
					else abrirConversaPainel( conversa.id, conversa.assunto );
				} );
			}
		}

		// Backoffice: a conversa já vem escolhida (e a lista já renderizada)
		// no carregamento da página — só falta o poll periódico e marcar
		// como lida, sem passar pelo painel (que não existe aqui).
		var listaInicial = document.getElementById( 'cp-mensagens-lista' );
		if ( listaInicial && ! painelConteudo ) {
			var campoConversa = document.querySelector( '[data-cp-mensagens-form] [name="conversa_id"]' );
			var conversaIdBO  = campoConversa ? campoConversa.value : '';
			if ( conversaIdBO ) {
				conversaAbertaId = conversaIdBO;
				decorarMensagens( listaInicial );
				if ( telemovel.matches ) {
					seguirFim( listaInicial );
					listaInicial.scrollTop = listaInicial.scrollHeight;
				}
				pedirApi( 'POST', '/mensagens/marcar-lida', { empresa_id: empresaId, conversa_id: conversaIdBO } );
				timerConversaAberta = setInterval( function () { carregarMensagensConversa( conversaIdBO ); }, INTERVALO_MS );
			}
		}

		// ─── Envio de mensagem / criação de conversa (delegado — os
		// formulários do painel são montados depois deste listener existir) ─

		document.addEventListener( 'submit', function ( evento ) {
			var formMensagem = evento.target.closest( '[data-cp-mensagens-form]' );
			if ( formMensagem ) {
				evento.preventDefault();
				var campo = formMensagem.querySelector( 'textarea[name="texto"]' );
				var texto = campo.value.trim();
				if ( '' === texto ) return;
				var conversaId = formMensagem.querySelector( '[name="conversa_id"]' ).value;
				pedirApi( 'POST', '/mensagens', { empresa_id: empresaId, conversa_id: conversaId, texto: texto } ).then( function () {
					campo.value = '';
					ajustarCampo( campo );
					carregarMensagensConversa( conversaId, true );
				} );
				return;
			}

			var formConversa = evento.target.closest( '[data-cp-conversa-form]' );
			if ( formConversa ) {
				evento.preventDefault();
				var assuntoCampo = formConversa.querySelector( 'input[name="assunto"]' );
				var textoCampo   = formConversa.querySelector( 'textarea[name="texto"]' );
				var assunto = assuntoCampo.value.trim();
				var textoConversa = textoCampo.value.trim();
				if ( '' === assunto || '' === textoConversa ) return;

				pedirApi( 'POST', '/conversas', { empresa_id: empresaId, assunto: assunto, texto: textoConversa } ).then( function ( dados ) {
					formConversa.reset(); // nunca deixar o texto da anterior pronto para a próxima.

					var modalDaConversa = formConversa.closest( '.ac-modal' );
					if ( modalDaConversa ) {
						// Atalho "Nova conversa" do "+": fecha a modal e navega
						// para a página de Mensagens já com a conversa aberta
						// (mesma página da Área de Cliente, só muda "vista").
						fecharModal( modalDaConversa );
						var url = new URL( window.location.href );
						url.searchParams.set( 'vista', 'mensagens' );
						url.searchParams.set( 'conversa_id', dados.conversa.id );
						window.location.href = url.toString();
						return;
					}

					if ( painelConteudo ) {
						// Já estamos na página de Mensagens: abre já a conversa.
						abrirConversaPainel( dados.conversa.id, dados.conversa.assunto );
						return;
					}

					// Backoffice: navega já com a conversa nova selecionada —
					// o <select> precisa de recarregar para a ter como opção.
					var urlBO = new URL( window.location.href );
					urlBO.searchParams.set( 'empresa_id', empresaId );
					urlBO.searchParams.set( 'conversa_id', dados.conversa.id );
					urlBO.searchParams.delete( 'nova' );
					window.location.href = urlBO.toString();
				} );
			}
		} );

		document.addEventListener( 'visibilitychange', function () {
			if ( document.hidden ) {
				pararPollConversas();
				clearInterval( timerConversaAberta );
			} else {
				atualizarConversas();
				iniciarPollConversas();
				if ( conversaAbertaId ) {
					timerConversaAberta = setInterval( function () { carregarMensagensConversa( conversaAbertaId ); }, INTERVALO_MS );
				}
			}
		} );
	} );
} )();
