/**
 * Área de Cliente no computador (inc/area-cliente-pc.php): menus, procura,
 * respostas a pendentes com um só envio, copiar referências e ver guias.
 *
 * A correspondência entre ficheiros e linhas só olha para o nome do ficheiro
 * e corre toda aqui: nada do cliente sai para outro serviço.
 */
( function ( raiz ) {
	'use strict';

	// ─── Que documento é este ficheiro? (testado em tests/js/ac-pc.test.js) ───

	var GENERICAS = /^(lda|limitada|unipessoal|portugal|sociedade|comercio|servicos|companhia|empresa|fatura|faturas|recibo|documento|grupo|iberica|internacional|nacional|distribuicao)$/;

	function limpar( t ) {
		return String( t || '' ).normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).toLowerCase();
	}

	// "FT 2026/123" encontra "FT2026-123", "ft_2026_0123"… mas não "FT 2026/1234".
	function regexNumero( blocos ) {
		return new RegExp( '(?<![a-z0-9])' + blocos.map( function ( b ) {
			return /^\d/.test( b ) ? '0*' + ( b.replace( /^0+/, '' ) || '0' ) : b;
		} ).join( '[^a-z0-9]*' ) + '(?!\\d)' );
	}

	function pontosNumero( nome, numero ) {
		var blocos = limpar( numero ).match( /[a-z]+|\d+/g );
		if ( ! blocos || ! /\d/.test( blocos.join( '' ) ) ) return 0;
		var tudo = blocos.join( '' );
		if ( tudo.length >= 4 && regexNumero( blocos ).test( nome ) ) return 100;
		var semTipo = /^[a-z]/.test( blocos[ 0 ] ) ? blocos.slice( 1 ) : blocos;
		if ( semTipo.length > 1 && semTipo.join( '' ).length >= 5 && regexNumero( semTipo ).test( nome.replace( /[a-z]+(?=\d)/g, '$& ' ) ) ) return 60;
		var fim = blocos[ blocos.length - 1 ].replace( /^0+/, '' );
		if ( ! /^\d{2,}$/.test( fim ) || ! new RegExp( '(?<!\\d)0*' + fim + '(?!\\d)' ).test( nome ) ) return 0;
		return fim.length >= 4 && ! /^(19|20)\d\d$/.test( fim ) ? 40 : 15;
	}

	// Pontos de um ficheiro para um documento; 0 se nada nele é próprio deste
	// documento (só o fornecedor não chega: pode ser outra fatura dele).
	function pontos( ficheiro, doc ) {
		var nome = limpar( ficheiro ).replace( /\.[a-z0-9]{2,4}$/, '' ), proprio = pontosNumero( nome, doc.numero ), soma = 0;
		if ( doc.valor ) {
			var v = Math.abs( parseFloat( doc.valor ) ).toFixed( 2 ).split( '.' );
			var inteiro = v[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, '[ ._]?' );
			if ( new RegExp( '(?<!\\d)' + inteiro + '[.,_-]' + v[ 1 ] + '(?!\\d)' ).test( nome ) ) proprio += 35;
		}
		var d = /^(\d{4})-(\d\d)-(\d\d)$/.exec( doc.data || '' );
		if ( d && new RegExp( '(?<!\\d)(' + d[ 1 ] + '[^0-9]?' + d[ 2 ] + '[^0-9]?' + d[ 3 ] + '|' + d[ 3 ] + '[^0-9]?' + d[ 2 ] + '[^0-9]?' + d[ 1 ] + ')(?!\\d)' ).test( nome ) ) proprio += 15;
		if ( ! proprio ) return 0;
		if ( doc.nif && new RegExp( '(?<!\\d)' + doc.nif + '(?!\\d)' ).test( nome ) ) soma += 30;
		var palavras = limpar( doc.nome ).match( /[a-z]{4,}/g ) || [];
		if ( palavras.some( function ( p ) { return ! GENERICAS.test( p ) && nome.indexOf( p ) !== -1; } ) ) soma += 20;
		return proprio + soma;
	}

	// { índice do ficheiro: índice do documento }. Na dúvida (dois documentos
	// quase iguais) o ficheiro fica por ligar e o cliente escolhe.
	function corresponder( ficheiros, docs ) {
		var pares = [], ligados = {}, usados = {};
		ficheiros.forEach( function ( f, i ) {
			var p = docs.map( function ( d, j ) { return [ pontos( f, d ), i, j ]; } ).sort( function ( a, b ) { return b[ 0 ] - a[ 0 ]; } );
			if ( p[ 0 ] && p[ 0 ][ 0 ] >= 40 && ( ! p[ 1 ] || p[ 0 ][ 0 ] - p[ 1 ][ 0 ] >= 10 ) ) pares.push( p[ 0 ] );
		} );
		pares.sort( function ( a, b ) { return b[ 0 ] - a[ 0 ]; } ).forEach( function ( p ) {
			if ( usados[ p[ 2 ] ] ) return;
			usados[ p[ 2 ] ] = true;
			ligados[ p[ 1 ] ] = p[ 2 ];
		} );
		return ligados;
	}

	if ( typeof module !== 'undefined' && module.exports ) {
		module.exports = { pontos: pontos, corresponder: corresponder };
		return;
	}

	// ─── Peças ────────────────────────────────────────────────────────────────

	function um( sel, r ) { return ( r || document ).querySelector( sel ); }
	function todos( sel, r ) { return Array.prototype.slice.call( ( r || document ).querySelectorAll( sel ) ); }
	function plural( n, s, p ) { return n + ' ' + ( 1 === n ? s : p ); }
	function criar( tag, classe, texto ) {
		var e = document.createElement( tag );
		if ( classe ) e.className = classe;
		if ( texto ) e.textContent = texto;
		return e;
	}
	function euros( v ) {
		return v.toFixed( 2 ).replace( '.', ',' ).replace( /\B(?=(\d{3})+(?!\d))/g, '\u00a0' ) + '\u00a0€';
	}

	var caixaAviso, relogio;
	function avisar( texto ) {
		if ( ! caixaAviso ) {
			caixaAviso = criar( 'div', 'acp-toast' );
			caixaAviso.setAttribute( 'role', 'status' );
			document.body.appendChild( caixaAviso );
		}
		caixaAviso.textContent = texto;
		caixaAviso.hidden = false;
		clearTimeout( relogio );
		relogio = setTimeout( function () { caixaAviso.hidden = true; }, 3500 );
	}

	function copiar( texto, aviso ) {
		function recurso() {
			var t = criar( 'textarea' );
			t.value = texto;
			t.style.cssText = 'position:fixed;opacity:0';
			document.body.appendChild( t );
			t.select();
			var ok = document.execCommand( 'copy' );
			t.remove();
			return ok ? Promise.resolve() : Promise.reject();
		}
		( navigator.clipboard ? navigator.clipboard.writeText( texto ).catch( recurso ) : recurso() ).then(
			function () { avisar( aviso ); },
			function () { avisar( 'Não foi possível copiar. Selecione o texto e use Ctrl+C.' ); }
		);
	}

	function fecharMenus( menos ) {
		todos( '[data-acp-menu][aria-expanded="true"]' ).forEach( function ( b ) {
			if ( b === menos ) return;
			b.setAttribute( 'aria-expanded', 'false' );
			b.nextElementSibling.hidden = true;
		} );
	}

	function iniciarMenus() {
		document.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( '[data-acp-menu]' );
			fecharMenus( b );
			if ( ! b ) return;
			var lista = b.nextElementSibling, abrir = lista.hidden;
			lista.hidden = ! abrir;
			b.setAttribute( 'aria-expanded', String( abrir ) );
			lista.classList.remove( 'is-cima' );
			// Perto do fim do ecrã abre para cima.
			if ( abrir && lista.getBoundingClientRect().bottom > window.innerHeight - 90 && b.getBoundingClientRect().top > lista.offsetHeight + 80 ) lista.classList.add( 'is-cima' );
		} );
		document.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' !== e.key ) return;
			var b = um( '[data-acp-menu][aria-expanded="true"]' );
			fecharMenus();
			if ( b ) b.focus();
		} );
	}

	// ─── Respostas com um só envio (Documentos em falta e Movimentos) ─────────

	function iniciarEnvio( caixa ) {
		var tipo = caixa.dataset.acpEnvio, documento = 'documento' === tipo;
		var linhas = todos( 'tr[data-item]', caixa ), rodape = um( '[data-acp-rodape]', caixa );
		var tabela = um( '[data-acp-tabela]', caixa ), campo = um( '[data-acp-ficheiros]', caixa ), aviso = um( '[data-acp-aviso]', caixa );
		var respostas = new Map(), sobras = [], destino = null, aEnviar = false;
		var aceites = caixa.dataset.aceita.split( ',' ).filter( function ( x ) { return '.' === x.trim()[ 0 ]; } ).map( function ( x ) { return x.trim().toLowerCase(); } );

		function dados( l ) { return l.dataset; }
		function resposta( l ) { return respostas.get( l ) || {}; }
		function cheia( r ) { return !! ( r.ficheiro || r.motivo || r.texto ); }
		function prontas() { return linhas.filter( function ( l ) { return cheia( resposta( l ) ); } ); }

		function mudar( l, novo ) {
			var r = Object.assign( {}, resposta( l ), novo );
			if ( cheia( r ) ) respostas.set( l, r ); else respostas.delete( l );
			desenharLinha( l );
			desenharRodape();
		}

		function erroNaLinha( l, texto ) {
			var e = um( '[data-acp-erro]', l );
			if ( ! e ) return;
			e.textContent = texto || '';
			e.hidden = ! texto;
		}

		function desenharLinha( l ) {
			var r = resposta( l ), pronto = um( '[data-acp-pronto]', l ), vazio = um( '[data-acp-vazio]', l );
			l.classList.toggle( 'is-pronto', cheia( r ) && ! r.motivo );
			l.classList.toggle( 'is-motivo', !! r.motivo );
			if ( pronto ) {
				pronto.hidden = ! ( r.ficheiro || r.motivo );
				vazio.hidden = ! pronto.hidden;
				var nome = um( '.acp-ficheiro', pronto );
				nome.textContent = r.ficheiro ? r.ficheiro.name : ( r.motivo ? r.motivoTexto : '' );
				nome.title = nome.textContent;
			}
			erroNaLinha( l, '' );
			if ( ! documento ) desenharIguais();
		}

		function desenharRodape() {
			if ( ! rodape ) return;
			var lista = prontas(), n = lista.length;
			var comFicheiro = lista.filter( function ( l ) { return resposta( l ).ficheiro; } ).length;
			rodape.hidden = ! n && ! aEnviar;
			if ( aEnviar ) return;
			um( 'b', rodape ).textContent = documento
				? [ comFicheiro ? plural( comFicheiro, 'fatura pronta', 'faturas prontas' ) : '', n - comFicheiro ? plural( n - comFicheiro, 'resposta sem fatura', 'respostas sem fatura' ) : '' ].filter( Boolean ).join( ' e ' )
				: plural( n, 'resposta pronta', 'respostas prontas' );
			um( 'small', rodape ).textContent = 'Nada é enviado antes de carregar em Enviar.';
			um( '[data-acp-enviar]', rodape ).textContent = 'Enviar ' + ( 1 === n ? '' : 'tudo ' ) + '(' + n + ')';
		}

		// ── Ficheiros ──

		function recusa( f ) {
			var ext = ( /\.[a-z0-9]+$/i.exec( f.name ) || [ '' ] )[ 0 ].toLowerCase();
			if ( aceites.length && aceites.indexOf( ext ) === -1 ) return '“' + f.name + '” não serve aqui. Envie ' + caixa.dataset.tipos + '.';
			if ( f.size > parseInt( caixa.dataset.max, 10 ) ) return '“' + f.name + '” é demasiado grande.';
			return '';
		}

		function juntar( l, f ) {
			var erro = recusa( f );
			if ( erro ) { erroNaLinha( l, erro ); return; }
			mudar( l, { ficheiro: f, motivo: '' } );
		}

		function receber( ficheiros ) {
			if ( aEnviar ) return;
			var recusados = [], bons = [];
			ficheiros.forEach( function ( f ) {
				var repetido = sobras.concat( prontas().map( function ( l ) { return resposta( l ).ficheiro; } ) ).some( function ( g ) { return g && g.name === f.name && g.size === f.size; } );
				if ( repetido ) return;
				var erro = recusa( f );
				if ( erro ) recusados.push( erro ); else bons.push( f );
			} );
			var livres = linhas.filter( function ( l ) { return ! cheia( resposta( l ) ); } );
			var ligados = corresponder( bons.map( function ( f ) { return f.name; } ), livres.map( dados ) ), n = 0;
			bons.forEach( function ( f, i ) {
				if ( undefined === ligados[ i ] ) { sobras.push( f ); return; }
				n++;
				mudar( livres[ ligados[ i ] ], { ficheiro: f, motivo: '' } );
			} );
			desenharSobras( recusados );
			var primeira = prontas()[ 0 ];
			if ( n ) avisar( plural( n, 'ficheiro ligado à sua linha. Confirme antes de enviar.', 'ficheiros ligados às suas linhas. Confirme antes de enviar.' ) );
			if ( n && ! sobras.length && primeira ) primeira.scrollIntoView( { block: 'center', behavior: 'smooth' } );
		}

		function nomeLinha( l ) {
			var d = dados( l );
			return [ d.nome, d.numero, d.valorTexto ].filter( Boolean ).join( ', ' );
		}

		function desenharSobras( recusados ) {
			var zona = um( '[data-acp-sobras]', caixa );
			if ( ! zona ) return;
			zona.textContent = '';
			( recusados || [] ).forEach( function ( t ) { zona.appendChild( criar( 'p', 'acp-erro', t ) ); } );
			if ( ! sobras.length ) return;
			var caixaS = criar( 'section', 'acp-sobras' );
			caixaS.appendChild( criar( 'h2', '', 1 === sobras.length ? 'Falta ligar um ficheiro' : 'Falta ligar ' + sobras.length + ' ficheiros' ) );
			caixaS.appendChild( criar( 'p', 'acp-nota', 'O nome não diz de que fatura se trata. Escolha a linha certa.' ) );
			var livres = linhas.filter( function ( l ) { return ! cheia( resposta( l ) ); } );
			var modal = um( '#cp-doc-modal [data-cp-doc-max]' );
			sobras.forEach( function ( f ) {
				function tirar() { sobras = sobras.filter( function ( g ) { return g !== f; } ); }
				var linha = criar( 'div', 'acp-sobra' ), nome = criar( 'span', 'acp-ficheiro', f.name ), sel = criar( 'select', 'acp-campo' );
				nome.title = f.name;
				sel.setAttribute( 'aria-label', 'Fatura de ' + f.name );
				sel.add( new Option( 'Escolher a fatura…', '' ) );
				livres.forEach( function ( l, i ) { sel.add( new Option( nomeLinha( l ), i ) ); } );
				sel.addEventListener( 'change', function () {
					if ( '' === sel.value ) return;
					tirar();
					mudar( livres[ sel.value ], { ficheiro: f, motivo: '' } );
					desenharSobras();
				} );
				linha.appendChild( nome );
				linha.appendChild( sel );
				if ( modal ) {
					var outro = criar( 'button', 'acp-elo', 'Não é destas: enviar para Documentos' );
					outro.type = 'button';
					outro.addEventListener( 'click', function () {
						var dt = new DataTransfer();
						dt.items.add( f );
						modal.files = dt.files;
						modal.dispatchEvent( new Event( 'change', { bubbles: true } ) );
						um( '#cp-doc-modal' ).hidden = false;
						um( '#cp-doc-modal-backdrop' ).hidden = false;
					} );
					linha.appendChild( outro );
				}
				var retirar = criar( 'button', 'acp-elo', 'Retirar' );
				retirar.type = 'button';
				retirar.addEventListener( 'click', function () { tirar(); desenharSobras(); } );
				linha.appendChild( retirar );
				caixaS.appendChild( linha );
			} );
			zona.appendChild( caixaS );
		}

		if ( campo ) campo.addEventListener( 'change', function () {
			var fs = Array.prototype.slice.call( campo.files );
			campo.value = '';
			if ( ! fs.length ) return;
			if ( destino ) juntar( destino, fs[ 0 ] ); else receber( fs );
		} );

		var largar = um( '[data-acp-largar]', caixa );
		if ( largar ) {
			// A página inteira aceita ficheiros: não é preciso acertar na caixa.
			document.addEventListener( 'dragover', function ( e ) {
				if ( ! caixa.offsetParent || e.target.closest( '.ac-modal' ) ) return;
				e.preventDefault();
				largar.classList.add( 'is-sobre' );
			} );
			document.addEventListener( 'dragleave', function ( e ) { if ( ! e.relatedTarget ) largar.classList.remove( 'is-sobre' ); } );
			document.addEventListener( 'drop', function ( e ) {
				largar.classList.remove( 'is-sobre' );
				if ( ! caixa.offsetParent || e.target.closest( '.ac-modal' ) || ! e.dataTransfer.files.length ) return;
				e.preventDefault();
				var fs = Array.prototype.slice.call( e.dataTransfer.files ), l = e.target.closest( 'tr[data-item]' );
				// Um ficheiro largado em cima de uma linha é dessa linha.
				if ( 1 === fs.length && l && caixa.contains( l ) && um( '[data-acp-vazio]', l ) ) juntar( l, fs[ 0 ] ); else receber( fs );
			} );
		}

		// ── Pedido de 2.ª via ──

		function segundaVia( ls ) {
			var itens = ls.map( function ( l ) {
				var d = dados( l );
				return '- ' + [ d.numero || d.nome, d.data ? 'de ' + d.data.split( '-' ).reverse().join( '/' ) : '', d.valorTexto ].filter( Boolean ).join( ', ' );
			} );
			copiar( 'Bom dia,\n\nPodem enviar-nos a 2.ª via ' + ( 1 === ls.length ? 'desta fatura' : 'destas faturas' ) + ', em nome de ' + caixa.dataset.empresaNome + '?\n\n' + itens.join( '\n' ) + '\n\nObrigado.', 'Pedido copiado. Cole-o num email para o fornecedor.' );
		}

		// ── Movimentos iguais ──

		function desenharIguais() {
			linhas.forEach( function ( l ) {
				var b = um( '[data-acp-iguais]', l );
				if ( ! b ) return;
				var t = resposta( l ).texto, n = t ? iguais( l ).length : 0;
				b.hidden = ! n;
				b.firstElementChild.textContent = 'Responder o mesmo ' + ( 1 === n ? 'ao outro igual' : 'aos outros ' + n + ' iguais' );
			} );
		}
		function iguais( l ) {
			var saida = parseFloat( dados( l ).valor ) < 0;
			return linhas.filter( function ( o ) {
				return o !== l && dados( o ).nome === dados( l ).nome && parseFloat( dados( o ).valor ) < 0 === saida && ! cheia( resposta( o ) );
			} );
		}
		function escrever( l, texto ) {
			um( '[data-acp-texto]', l ).value = texto;
			mudar( l, { texto: texto } );
		}

		caixa.addEventListener( 'input', function ( e ) {
			if ( e.target.matches( '[data-acp-texto]' ) ) mudar( e.target.closest( 'tr' ), { texto: e.target.value.trim() } );
		} );

		caixa.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( 'button' ), l = b && b.closest( 'tr[data-item]' );
			if ( ! b || aEnviar ) return;
			if ( b.matches( '[data-acp-escolher-varios]' ) ) { destino = null; campo.multiple = true; campo.click(); }
			else if ( b.matches( '[data-acp-escolher]' ) ) { destino = l; campo.multiple = false; campo.click(); }
			else if ( b.matches( '[data-acp-retirar]' ) ) { mudar( l, { ficheiro: null, motivo: '' } ); desenharSobras(); }
			else if ( b.dataset.acpMotivo ) mudar( l, { motivo: b.dataset.acpMotivo, motivoTexto: b.firstChild.textContent.trim(), ficheiro: null } );
			else if ( b.matches( '[data-acp-segunda-via]' ) ) segundaVia( l ? [ l ] : todos( 'tr[data-item]', b.closest( 'tbody' ) ) );
			else if ( b.matches( '[data-acp-sugestao]' ) ) escrever( l, b.textContent );
			else if ( b.closest( '[data-acp-iguais]' ) ) { var t = resposta( l ).texto; iguais( l ).forEach( function ( o ) { escrever( o, t ); } ); }
			else if ( b.dataset.acpAgrupar ) agrupar( b.dataset.acpAgrupar );
			else if ( b.matches( '[data-acp-enviar]' ) ) enviar();
		} );

		// ── Agrupar e procurar ──

		var modo = 'mes';
		function agrupar( novo ) {
			modo = novo;
			todos( '[data-acp-agrupar]', caixa ).forEach( function ( b ) { b.setAttribute( 'aria-pressed', String( b.dataset.acpAgrupar === novo ) ); } );
			var grupos = new Map();
			linhas.forEach( function ( l ) {
				var d = dados( l ), nome = 'mes' === novo ? d.mesNome : d.nome, chave = 'mes' === novo ? d.mes : ( d.nif || limpar( d.nome ) );
				if ( ! grupos.has( chave ) ) grupos.set( chave, { nome: nome, linhas: [] } );
				grupos.get( chave ).linhas.push( l );
			} );
			var chaves = Array.from( grupos.keys() );
			if ( 'mes' === novo ) chaves.sort().reverse();
			else chaves.sort( function ( a, b ) { return grupos.get( a ).nome.localeCompare( grupos.get( b ).nome, 'pt' ); } );
			todos( 'tbody', tabela ).forEach( function ( t ) { t.remove(); } );
			chaves.forEach( function ( c ) {
				var g = grupos.get( c ), corpo = criar( 'tbody' ), cab = criar( 'tr', 'acp-grupo' ), cel = criar( 'td' );
				cel.colSpan = 4;
				cel.appendChild( document.createTextNode( g.nome ) );
				cel.appendChild( criar( 'span' ) );
				if ( 'nome' === novo && rodape && g.linhas.length > 1 ) {
					var b = criar( 'button', 'acp-elo', 'Copiar pedido de 2.ª via' );
					b.type = 'button';
					b.setAttribute( 'data-acp-segunda-via', '' );
					cel.appendChild( b );
				}
				cab.appendChild( cel );
				corpo.appendChild( cab );
				g.linhas.sort( function ( a, b ) { return ( dados( a ).data || '9999' ) < ( dados( b ).data || '9999' ) ? -1 : 1; } ).forEach( function ( l ) { corpo.appendChild( l ); } );
				tabela.appendChild( corpo );
			} );
			filtrar();
		}

		var procura = um( '[data-acp-procura]', caixa );
		function filtrar() {
			if ( ! tabela ) return;
			var q = limpar( procura ? procura.value : '' ).trim(), visiveis = 0;
			linhas.forEach( function ( l ) {
				var d = dados( l ), dia = ( d.data || '' ).split( '-' ).reverse().join( '/' );
				var texto = limpar( [ d.nome, d.numero, d.nif, d.data, dia, d.valor, ( d.valor || '' ).replace( '.', ',' ), d.valorTexto ].join( ' ' ) );
				l.hidden = q !== '' && ! q.split( /\s+/ ).every( function ( p ) { return texto.indexOf( p ) !== -1; } );
				if ( ! l.hidden ) visiveis++;
			} );
			todos( 'tbody', tabela ).forEach( function ( t ) {
				var cab = um( '.acp-grupo', t ), v = todos( 'tr[data-item]', t ).filter( function ( l ) { return ! l.hidden; } );
				t.hidden = ! v.length;
				if ( cab ) um( 'span', cab ).textContent = plural( v.length, 'documento', 'documentos' ) + ' · ' + euros( v.reduce( function ( s, l ) { return s + ( parseFloat( dados( l ).valor ) || 0 ); }, 0 ) );
			} );
			um( '[data-acp-nada]', caixa ).hidden = !! visiveis;
		}
		if ( procura ) procura.addEventListener( 'input', filtrar );

		// ── Enviar ──

		function enviar() {
			if ( raiz.cpPreVisualizacao ) { avisar( 'Está a ver como o cliente: nada é enviado.' ); return; }
			var lista = prontas(), feitos = [], falhas = 0, lote = Date.now().toString( 36 ) + Math.random().toString( 36 ).slice( 2, 8 );
			if ( ! lista.length ) return;
			aEnviar = true;
			caixa.classList.add( 'is-a-enviar' );
			linhas.forEach( function ( l ) { var t = um( '[data-acp-texto]', l ); if ( t ) t.readOnly = true; } );
			var barra = um( '.acp-progresso', rodape ), botao = um( '[data-acp-enviar]', rodape );
			barra.hidden = false;
			botao.hidden = true;
			um( 'small', rodape ).textContent = 'Não feche esta página até acabar.';

			function passo( i ) {
				um( 'b', rodape ).textContent = 'A enviar ' + Math.min( i + 1, lista.length ) + ' de ' + lista.length + '…';
				barra.firstElementChild.style.width = Math.round( i / lista.length * 100 ) + '%';
				if ( i >= lista.length ) { fim( '' ); return; }
				var l = lista[ i ], r = resposta( l ), f = new FormData();
				f.append( 'action', 'cp_pendente_responder' );
				f.append( 'cp_pendente_nonce', caixa.dataset.nonce );
				f.append( 'empresa_id', caixa.dataset.empresa );
				f.append( 'lote', lote );
				f.append( 'tipo', tipo );
				f.append( 'item_id', dados( l ).item );
				if ( r.texto ) f.append( 'texto', r.texto );
				if ( r.motivo ) f.append( 'motivo', r.motivo );
				if ( r.ficheiro ) f.append( 'anexo', r.ficheiro );
				fetch( caixa.dataset.url, { method: 'POST', body: f, credentials: 'same-origin' } ).then( function ( resp ) {
					return resp.json().catch( function () { return {}; } ).then( function ( j ) {
						if ( j && j.success ) { feitos.push( l ); passo( i + 1 ); return; }
						var erro = j && j.data && j.data.erro ? j.data.erro : 'Não foi possível enviar. Tente novamente.';
						// Sessão ou empresa: não vale a pena insistir com as outras.
						if ( 403 === resp.status || 409 === resp.status ) { fim( erro ); return; }
						falhas++;
						erroNaLinha( l, erro );
						passo( i + 1 );
					} );
				} ).catch( function () { fim( 'Sem ligação à internet. O que falta continua aqui: tente novamente.' ); } );
			}

			function fim( erro ) {
				aEnviar = false;
				if ( feitos.length === lista.length && ! sobras.length ) {
					respostas.clear();
					var u = new URL( location.href );
					u.searchParams.delete( 'cp_erro' );
					u.searchParams.set( 'cp_sucesso', 'resposta_enviada' );
					location.href = u.href;
					return;
				}
				// Ficou alguma coisa por enviar: sai só o que já seguiu.
				caixa.classList.remove( 'is-a-enviar' );
				barra.hidden = true;
				botao.hidden = false;
				feitos.forEach( function ( l ) { respostas.delete( l ); l.remove(); } );
				linhas = linhas.filter( function ( l ) { return feitos.indexOf( l ) === -1; } );
				linhas.forEach( function ( l ) { var t = um( '[data-acp-texto]', l ); if ( t ) t.readOnly = false; } );
				aviso.hidden = ! feitos.length;
				aviso.textContent = plural( feitos.length, 'resposta enviada.', 'respostas enviadas.' );
				var atual = um( '.acp-escolha a[aria-current]', caixa );
				if ( atual ) atual.textContent = atual.textContent.replace( /\d+/, linhas.length );
				filtrar();
				desenharSobras();
				desenharRodape();
				if ( erro || falhas ) avisar( erro || plural( falhas, 'resposta não seguiu. Veja o motivo na linha.', 'respostas não seguiram. Veja o motivo em cada linha.' ) );
			}
			passo( 0 );
		}

		window.addEventListener( 'beforeunload', function ( e ) {
			if ( aEnviar || respostas.size || sobras.length ) { e.preventDefault(); e.returnValue = ''; }
		} );
	}

	// ─── Extratos e SAF-T: escolher o ficheiro já o envia ─────────────────────

	function iniciarChecklist( form ) {
		var nota = um( '[data-acp-nota]', form ), campo = um( '[type="file"]', form );
		campo.addEventListener( 'change', function () {
			var f = campo.files[ 0 ];
			if ( ! f ) return;
			if ( f.size > parseInt( form.dataset.max, 10 ) ) {
				nota.textContent = '“' + f.name + '” é demasiado grande.';
				nota.classList.add( 'acp-erro' );
				campo.value = '';
				return;
			}
			form.requestSubmit();
		} );
		form.addEventListener( 'submit', function ( e ) {
			if ( e.defaultPrevented || raiz.cpPreVisualizacao ) return;
			nota.classList.remove( 'acp-erro' );
			nota.textContent = campo.files[ 0 ] ? 'A enviar ' + campo.files[ 0 ].name + '…' : 'A registar…';
			form.classList.add( 'is-a-enviar' );
		} );
	}

	// ─── Pagamentos: guia ao lado ─────────────────────────────────────────────

	function iniciarGuias( caixa ) {
		var visor = um( '[data-acp-visor]', caixa ), corpo = um( '.acp-visor-corpo', visor ), android = /Android/i.test( navigator.userAgent );
		function mostrar( url, titulo ) {
			corpo.textContent = '';
			var f = criar( 'iframe' );
			f.src = url;
			f.title = titulo;
			corpo.appendChild( f );
		}
		if ( ! corpo ) return;
		// O telemóvel tem o seu ecrã: só aqui se carrega o PDF.
		if ( visor.offsetParent && ! android ) mostrar( corpo.dataset.src, um( 'h2', visor ).textContent );
		caixa.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( '[data-acp-guia]' );
			if ( ! b ) return;
			if ( android ) { window.open( b.dataset.acpGuia, '_blank', 'noopener' ); return; }
			todos( '.acp-guia', caixa ).forEach( function ( g ) { g.classList.toggle( 'is-aberta', g.contains( b ) ); } );
			um( 'h2', visor ).textContent = b.dataset.titulo;
			todos( '[data-acp-visor-url]', visor ).forEach( function ( a ) { a.href = b.dataset.acpGuia; } );
			mostrar( b.dataset.acpGuia, b.dataset.titulo );
			if ( visor.getBoundingClientRect().top > window.innerHeight - 200 ) visor.scrollIntoView( { behavior: 'smooth' } );
		} );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		iniciarMenus();
		todos( '[data-acp-envio]' ).forEach( iniciarEnvio );
		todos( '[data-acp-checklist]' ).forEach( iniciarChecklist );
		todos( '[data-acp-guias]' ).forEach( iniciarGuias );
		document.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( '[data-acp-copiar]' );
			if ( b ) copiar( b.dataset.acpCopiar, um( 'small', b ).textContent + ': copiado.' );
		} );
	} );
} )( typeof window !== 'undefined' ? window : this );
