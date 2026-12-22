// Visão financeira (WORK-045) — desenha tudo a partir de window.cpVisaoFinanceira
// (o JSON completo da empresa, todos os meses). Trocar de mês nunca recarrega a
// página nem pede nada ao servidor: o Work já manda tudo de uma vez.
// Contrato: D:\EN_Work-APP\docs\visao-financeira\BRIEF-WP.md (WORK-045).
( function () {
	var root = document.getElementById( 'cp-vf-root' );
	if ( ! root ) return;

	var dados = window.cpVisaoFinanceira || {};
	var meses = Array.isArray( dados.meses ) ? dados.meses : [];
	if ( ! meses.length ) return;

	var series        = dados.series || {};
	var pendentes      = parseInt( root.getAttribute( 'data-pendentes' ), 10 ) || 0;
	var indiceAtual    = meses.length - 1;

	// Meses ainda sem contas fechadas (Work v5.0.158; como um mês normal desde a
	// v5.0.161): dados.previsao.meses_previstos = [ { mes, previsto, resumo,
	// destaques, contas, ebitda } ] — entram no fim da lista e desenham-se como os
	// outros meses, com o aviso "Previsão"; o que não se prevê esconde-se
	// ([data-vf-so-real]). Payloads antigos só com contas também servem.
	// Abre-se no último mês real.
	var ultimoReal = meses[ meses.length - 1 ];
	var mesesPrevistos = dados.previsao && Array.isArray( dados.previsao.meses_previstos ) ? dados.previsao.meses_previstos : [];
	mesesPrevistos.forEach( function ( m ) {
		if ( m && m.mes > ultimoReal.mes && Array.isArray( m.contas ) && m.contas.length ) {
			meses.push( Object.assign( {}, m, { previsto: true } ) );
		}
	} );

	var NOMES_MES = [ 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro' ];
	var ABREV_MES = [ 'jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez' ];

	// Números à portuguesa como na Work (v2.2.5): vírgula nas décimas e
	// ponto nos milhares (o Intl pt-PT põe um espaço). Função única.
	function fmtNum( v, casas ) {
		return new Intl.NumberFormat( 'pt-PT', { minimumFractionDigits: casas, maximumFractionDigits: casas, useGrouping: 'always' } )
			.formatToParts( v ).map( function ( p ) { return p.type === 'group' ? '.' : p.value; } ).join( '' );
	}
	function fmtEuro( v ) {
		if ( v === null || v === undefined ) return '—';
		// Ao cêntimo (2026-11-28), como na Work.
		return fmtNum( v, 2 ) + ' €';
	}
	function fmtPct( v, casas ) {
		return fmtNum( v, casas || 1 ) + '%';
	}
	function partesMes( chaveMes ) {
		var partes = chaveMes.split( '-' );
		return { ano: parseInt( partes[0], 10 ), mes: parseInt( partes[1], 10 ) };
	}
	function el( tag, cls, html ) {
		var n = document.createElement( tag );
		if ( cls ) n.className = cls;
		if ( html !== undefined ) n.innerHTML = html;
		return n;
	}
	function limpar( node ) { while ( node.firstChild ) node.removeChild( node.firstChild ); }

	// Ícones (i): ao abrir, encosta a explicação para dentro do ecrã.
	root.querySelectorAll( '.ac-info' ).forEach( function ( info ) {
		function ajustar() {
			var tip = info.querySelector( '.ac-info-tip' );
			tip.style.setProperty( '--dx', '0px' );
			var r = tip.getBoundingClientRect();
			var margem = 12, larg = document.documentElement.clientWidth;
			var dx = r.left < margem ? margem - r.left : ( r.right > larg - margem ? larg - margem - r.right : 0 );
			tip.style.setProperty( '--dx', dx + 'px' );
		}
		info.addEventListener( 'mouseenter', ajustar );
		info.addEventListener( 'focusin', ajustar );
	} );

	// ─── Navegador de mês ─────────────────────────────────────────────────

	var elTitulo   = document.getElementById( 'cp-vf-mes-titulo' );
	var elTrilho   = document.getElementById( 'cp-vf-mes-trilho' );
	var elPilula   = elTrilho.querySelector( '.ac-vf-trilho-pilula' );
	var elBotoes   = document.getElementById( 'cp-vf-mes-botoes' );
	var btnPrev    = document.getElementById( 'cp-vf-mes-prev' );
	var btnNext    = document.getElementById( 'cp-vf-mes-next' );

	// A fila dos 12 meses (jan–dez do ano do mês escolhido) é o slider: a
	// pílula desliza para o mês escolhido; arrastar, tocar ou usar as setas do
	// teclado. Só pára em meses com dados: com 6 meses fechados, não passa de
	// metade da fila (fora disso, prende no mês com dados mais próximo).

	function indicesDoAno( ano ) {
		var porMes = {};
		meses.forEach( function ( mes, idx ) {
			var p = partesMes( mes.mes );
			if ( p.ano === ano ) porMes[ p.mes ] = idx;
		} );
		return porMes;
	}

	function irParaMesNum( pedido ) {
		var porMes = indicesDoAno( partesMes( meses[ indiceAtual ].mes ).ano );
		var nums = Object.keys( porMes ).map( Number );
		var escolhido = nums.reduce( function ( melhor, n ) {
			return Math.abs( n - pedido ) < Math.abs( melhor - pedido ) ? n : melhor;
		}, nums[0] );
		if ( porMes[ escolhido ] !== indiceAtual ) irParaMes( porMes[ escolhido ] );
	}

	function mesNaPosicao( clientX ) {
		var r = elBotoes.getBoundingClientRect();
		var n = Math.floor( ( clientX - r.left ) / ( r.width / 12 ) ) + 1;
		return Math.max( 1, Math.min( 12, n ) );
	}

	function montarBotoesMes() {
		limpar( elBotoes );
		for ( var a = 0; a < 12; a++ ) {
			var cel = el( 'span', 'ac-vf-trilho-mes', ABREV_MES[ a ] );
			cel.setAttribute( 'data-mes-num', a + 1 );
			elBotoes.appendChild( cel );
		}
	}
	montarBotoesMes();

	function atualizarBotoesMes() {
		var p = partesMes( meses[ indiceAtual ].mes );
		var porMes = indicesDoAno( p.ano );
		var celulas = elBotoes.querySelectorAll( '.ac-vf-trilho-mes' );
		for ( var i = 0; i < celulas.length; i++ ) {
			celulas[ i ].classList.toggle( 'is-vazio', porMes[ i + 1 ] === undefined );
			celulas[ i ].classList.toggle( 'is-ativo', i + 1 === p.mes );
			celulas[ i ].classList.toggle( 'is-previsto', porMes[ i + 1 ] !== undefined && !! meses[ porMes[ i + 1 ] ].previsto );
		}
		elTrilho.style.setProperty( '--vf-pos', p.mes - 1 );
		elTrilho.setAttribute( 'aria-valuenow', p.mes );
		// Sem animação no primeiro desenho (senão a pílula desliza desde jan).
		if ( ! elTrilho.classList.contains( 'is-pronto' ) ) requestAnimationFrame( function () { requestAnimationFrame( function () { elTrilho.classList.add( 'is-pronto' ); } ); } );
		elTrilho.setAttribute( 'aria-valuetext', NOMES_MES[ p.mes - 1 ] + ' de ' + p.ano );
	}

	function irParaMes( idx ) {
		if ( idx < 0 || idx >= meses.length ) return;
		indiceAtual = idx;
		render();
	}

	btnPrev.addEventListener( 'click', function () { irParaMes( indiceAtual - 1 ); } );
	btnNext.addEventListener( 'click', function () { irParaMes( indiceAtual + 1 ); } );

	// ─── Telemóvel ──────────────────────────────────────────────────────────
	// Escolha direta do mês, barras dos últimos 6 meses e os valores dos
	// gráficos por escrito. No computador ficam escondidos (acm-so-movel).
	var telemovel = window.matchMedia( '(max-width: 860px)' );
	var elEscolha = document.getElementById( 'cp-vf-mes-escolha' );
	var elBarras  = document.getElementById( 'cp-vf-barras' );
	meses.forEach( function ( m, i ) {
		var o = el( 'option' );
		o.value = i;
		o.textContent = mesMaiusc( m.mes ) + ' de ' + partesMes( m.mes ).ano + ( m.previsto ? ' (previsão)' : '' );
		elEscolha.insertBefore( o, elEscolha.firstChild );
	} );
	elEscolha.addEventListener( 'change', function () { irParaMes( parseInt( elEscolha.value, 10 ) ); } );

	function mesMaiusc( chave ) {
		var n = NOMES_MES[ partesMes( chave ).mes - 1 ];
		return n.charAt( 0 ).toUpperCase() + n.slice( 1 );
	}

	// Vendas até ao mês escolhido: a série, e por cima os destaques de cada mês
	// (o valor mostrado em grande). Tocar numa barra muda para esse mês; um mês
	// só com o valor (sem contas no pacote) mostra-o por baixo.
	function renderBarras( mes ) {
		var porMes = {};
		( series.vendas || [] ).forEach( function ( p ) { porMes[ p.mes ] = p.valor; } );
		meses.forEach( function ( m ) { if ( m.destaques && typeof m.destaques.vendas === 'number' ) porMes[ m.mes ] = m.destaques.vendas; } );
		var chaves = Object.keys( porMes ).filter( function ( c ) { return c <= mes.mes; } ).sort().slice( -6 );
		limpar( elBarras );
		limpar( caixaValor( elBarras ) );
		elBarras.hidden = chaves.length < 2;
		var max = Math.max.apply( null, [ 1 ].concat( chaves.map( function ( c ) { return porMes[ c ] || 0; } ) ) );
		chaves.forEach( function ( chave ) {
			var idx = meses.findIndex( function ( m ) { return m.mes === chave; } );
			var b = el( 'button', idx > -1 && meses[ idx ].previsto ? 'is-previsto' : '' );
			var texto = mesMaiusc( chave ) + ' ' + partesMes( chave ).ano + ': ' + fmtEuro( porMes[ chave ] );
			b.type = 'button';
			b.setAttribute( 'aria-pressed', chave === mes.mes ? 'true' : 'false' );
			b.setAttribute( 'aria-label', 'Vendas de ' + texto + ( idx > -1 && meses[ idx ].previsto ? ' (previsão)' : '' ) );
			b.appendChild( el( 'i' ) ).style.height = Math.max( 3, Math.round( Math.max( 0, porMes[ chave ] || 0 ) / max * 100 ) ) + '%';
			b.appendChild( el( 'span', '', ABREV_MES[ partesMes( chave ).mes - 1 ] ) );
			b.addEventListener( 'click', function () {
				if ( idx === -1 ) mostrarValor( elBarras, b, texto, null );
				else if ( idx !== indiceAtual ) {
					irParaMes( idx );
					var novo = elBarras.querySelector( '[aria-pressed="true"]' );
					if ( novo ) novo.focus( { preventScroll: true } );
				}
			} );
			elBarras.appendChild( b );
		} );
	}

	// Valores grandes que não cabem em meia largura descem de tamanho (CSS do telemóvel).
	function ajustarValores() {
		[ 'cp-vf-d-lucro-val', 'cp-vf-d-dinheiro-val' ].forEach( function ( id ) {
			var v = document.getElementById( id );
			v.classList.remove( 'acm-longo' );
			if ( telemovel.matches && v.scrollWidth > v.clientWidth ) v.classList.add( 'acm-longo' );
		} );
	}
	// A medida só está certa depois de a letra carregar.
	if ( document.fonts ) document.fonts.ready.then( ajustarValores );

	// "Ver valores" por baixo de um gráfico: linhas [ mês, valor, nota ].
	function listaValores( elGraf, linhas ) {
		var id = elGraf.id + '-valores';
		var d = document.getElementById( id );
		if ( ! d ) {
			d = el( 'details', 'acm-so-movel acm-vf-valores', '<summary>Ver valores</summary><dl></dl>' );
			d.id = id;
			elGraf.parentNode.appendChild( d );
		}
		var dl = d.querySelector( 'dl' );
		limpar( dl );
		d.hidden = ! linhas.length;
		linhas.forEach( function ( l ) {
			var linha = dl.appendChild( el( 'div' ) );
			linha.appendChild( el( 'dt' ) ).textContent = l[0];
			var dd = linha.appendChild( el( 'dd' ) );
			dd.textContent = l[1];
			if ( l[2] ) dd.appendChild( el( 'small' ) ).textContent = l[2];
		} );
	}

	var aArrastar = false;
	elTrilho.addEventListener( 'pointerdown', function ( e ) {
		aArrastar = true;
		elTrilho.classList.add( 'is-a-arrastar' );
		if ( elTrilho.setPointerCapture ) elTrilho.setPointerCapture( e.pointerId );
		irParaMesNum( mesNaPosicao( e.clientX ) );
	} );
	elTrilho.addEventListener( 'pointermove', function ( e ) {
		if ( aArrastar ) irParaMesNum( mesNaPosicao( e.clientX ) );
	} );
	function largar() { aArrastar = false; elTrilho.classList.remove( 'is-a-arrastar' ); }
	elTrilho.addEventListener( 'pointerup', largar );
	elTrilho.addEventListener( 'pointercancel', largar );
	elTrilho.addEventListener( 'keydown', function ( e ) {
		if ( e.key === 'ArrowLeft' || e.key === 'ArrowDown' ) { irParaMes( indiceAtual - 1 ); e.preventDefault(); }
		else if ( e.key === 'ArrowRight' || e.key === 'ArrowUp' ) { irParaMes( indiceAtual + 1 ); e.preventDefault(); }
	} );

	// ─── "As contas do mês" (como o Mapa de exploração da Work) ─────────────
	// Tabela: uma linha por rubrica, de cima para baixo (vendas → lucro), com o
	// mês escolhido, o acumulado do ano e o mesmo período do ano passado. Os
	// totais (margem, EBITDA, lucro) vão a negrito. Tocar numa rubrica com
	// composição abre por baixo as parcelas (nomes simples) e o peso de cada uma.

	var elContas  = document.getElementById( 'cp-vf-contas' );
	var elEbitda  = document.getElementById( 'cp-vf-ebitda' );
	var contasAbertas = {}; // id → true; mantém-se ao mudar de mês

	// Custos com "−", rendimentos com "+", totais com o próprio sinal.
	function valorConta( conta, v ) {
		if ( v === null || v === undefined ) return '—';
		if ( Math.abs( v ) < 0.005 ) return fmtEuro( 0 );
		if ( conta.tipo === 'custo' ) return '−' + fmtEuro( Math.abs( v ) );
		if ( conta.tipo === 'rendimento' ) return '+' + fmtEuro( Math.abs( v ) );
		return ( v < 0 ? '−' : '' ) + fmtEuro( Math.abs( v ) );
	}

	function td( cls, conteudo ) {
		var c = el( 'td', cls );
		if ( conteudo !== undefined ) c.textContent = conteudo;
		return c;
	}

	function renderContas( mes ) {
		limpar( elContas );
		var contas = mes.contas || [];
		if ( ! contas.length ) return;
		var p = partesMes( mes.mes );
		var abrevMes = ABREV_MES[ p.mes - 1 ];
		var periodoAnt = ( p.mes === 1 ? 'jan' : 'jan–' + abrevMes ) + ' ' + ( p.ano - 1 );

		var tabela = el( 'table', 'ac-vf-mapa' );
		var thead = el( 'thead' );
		var trh = el( 'tr' );
		[ [ '', '' ], [ NOMES_MES[ p.mes - 1 ].replace( /^./, function ( c ) { return c.toUpperCase(); } ), 'num' ],
		  [ 'Acumulado ' + p.ano, 'num' ], [ periodoAnt, 'num col-ant' ] ].forEach( function ( h ) {
			trh.appendChild( el( 'th', h[1], h[0] ) );
		} );
		thead.appendChild( trh );
		tabela.appendChild( thead );

		var tbody = el( 'tbody' );
		contas.forEach( function ( conta ) {
			var temDetalhe = !! ( conta.composicao && conta.composicao.length > 1 );
			var aberta = temDetalhe && contasAbertas[ conta.id ];
			var total = conta.tipo === 'subtotal';
			var tr = el( 'tr', 'ac-vf-mapa-linha tipo-' + conta.tipo + ( total ? ' is-total' : '' ) + ( temDetalhe ? ' com-detalhe' : '' ) + ( aberta ? ' is-aberta' : '' ) );

			var nome = td( 'nome' );
			if ( temDetalhe ) nome.appendChild( el( 'span', 'seta', '›' ) );
			nome.appendChild( document.createTextNode( conta.titulo || conta.nome ) );
			tr.appendChild( nome );
			[ [ conta.valor, '' ], [ conta.acumulado, '' ], [ conta.acumulado_ano_anterior, ' col-ant' ] ].forEach( function ( c ) {
				var negativo = total && c[0] !== null && c[0] !== undefined && c[0] <= -0.005;
				tr.appendChild( td( 'num' + c[1] + ( negativo ? ' is-negativo' : '' ), valorConta( conta, c[0] ) ) );
			} );
			if ( temDetalhe ) {
				tr.tabIndex = 0;
				tr.setAttribute( 'role', 'button' );
				tr.setAttribute( 'aria-expanded', aberta ? 'true' : 'false' );
				var alternar = function () { contasAbertas[ conta.id ] = ! contasAbertas[ conta.id ]; renderContas( mes ); };
				tr.addEventListener( 'click', alternar );
				tr.addEventListener( 'keydown', function ( e ) { if ( e.key === 'Enter' || e.key === ' ' ) { e.preventDefault(); alternar(); } } );
			}
			tbody.appendChild( tr );

			if ( aberta ) {
				if ( conta.explicacao ) {
					var trExp = el( 'tr', 'ac-vf-mapa-exp' );
					var cExp = td( '', conta.explicacao );
					cExp.colSpan = 4;
					trExp.appendChild( cExp );
					tbody.appendChild( trExp );
				}
				var base = conta.composicao.reduce( function ( soma, item ) { return soma + Math.abs( item.valor || 0 ); }, 0 ) || 1;
				conta.composicao.slice().sort( function ( a, b ) { return Math.abs( b.valor || 0 ) - Math.abs( a.valor || 0 ); } ).forEach( function ( item ) {
					var trP = el( 'tr', 'ac-vf-mapa-parcela' );
					var cNome = td( 'nome' );
					cNome.appendChild( document.createTextNode( item.nome ) );
					if ( item.nota ) cNome.appendChild( el( 'div', 'nota' + ( item.destaque ? ' is-destaque' : '' ), item.nota ) );
					trP.appendChild( cNome );
					trP.appendChild( td( 'num', fmtEuro( item.valor || 0 ) ) );
					var pesoPct = Math.round( Math.abs( item.valor || 0 ) / base * 100 );
					var cPeso = td( 'peso' );
					cPeso.colSpan = 2;
					cPeso.innerHTML = '<span class="barra"><i style="width:' + pesoPct + '%"></i></span>' + pesoPct + '%<span class="peso-mes"> de ' + abrevMes + '</span>';
					trP.appendChild( cPeso );
					tbody.appendChild( trP );
				} );
			}
		} );
		tabela.appendChild( tbody );
		elContas.appendChild( tabela );

		var nota = el( 'div', 'ac-vf-mapa-nota', mes.previsto
			? 'Previsão — valores sem IVA. O mês é previsto; o acumulado junta os meses reais até ' + NOMES_MES[ partesMes( ultimoReal.mes ).mes - 1 ] + ' com a previsão daí em diante. O lucro é antes do imposto sobre o lucro (IRC).'
			: 'Valores sem IVA. O lucro é antes do imposto sobre o lucro (IRC). Toque numa linha com › para ver de que é feita.' );
		elContas.appendChild( nota );

		renderEbitda( mes );
	}

	// ─── As contas em gráfico (cascata) ─────────────────────────────────────
	// Como na Work (visao_financeira.cascata_grafico): começa nas vendas, cada
	// custo desce, os rendimentos sobem, os totais (margem, EBITDA, lucro)
	// assentam no zero. O mês ou o acumulado do ano. Tocar numa barra mostra
	// por baixo de que é feita — não muda de mês.

	var elCascata = document.getElementById( 'cp-vf-cascata' );
	var modoCascata = 'valor';
	var barraCascata = null;
	var CORES_CASCATA = { vendas: '#2A5C8A', rendimento: '#8FAECB', custo: '#D9A15B', subtotal: '#1F2A24', negativo: '#B14B3D' };

	function passoEixo( amplitude ) {
		if ( amplitude <= 0 ) return 1;
		var bruto = amplitude / 5, base = Math.pow( 10, Math.floor( Math.log10( bruto ) ) );
		var fs = [ 1, 2, 2.5, 5, 10 ];
		for ( var i = 0; i < fs.length; i++ ) if ( fs[ i ] * base >= bruto ) return fs[ i ] * base;
		return 10 * base;
	}
	// Rótulos do gráfico: ao cêntimo nas barras; casas = 0 nas marcas do eixo.
	function eurosCurto( v, casas ) {
		casas = ( casas === undefined ) ? 2 : casas;
		return ( v < 0 ? '−' : '' ) + fmtNum( Math.abs( v ), casas ) + ' €';
	}
	function geometriaCascata( contas, campo ) {
		var corrida = 0, seg = [];
		contas.forEach( function ( b ) {
			var v = b[ campo ] || 0;
			if ( b.tipo === 'rendimento' ) { seg.push( [ corrida, corrida + v ] ); corrida += v; }
			else if ( b.tipo === 'custo' ) { seg.push( [ corrida, corrida - v ] ); corrida -= v; }
			else { seg.push( [ 0, v ] ); corrida = v; }
		} );
		var lo = Math.min.apply( null, [ 0 ].concat( seg.map( function ( x ) { return Math.min( x[0], x[1] ); } ) ) );
		var hi = Math.max.apply( null, [ 0 ].concat( seg.map( function ( x ) { return Math.max( x[0], x[1] ); } ) ) );
		var passo = passoEixo( hi - lo );
		lo = Math.floor( lo / passo ) * passo;
		hi = Math.ceil( hi / passo ) * passo;
		var amp = ( hi - lo ) || 1;
		function pct( x ) { return ( x - lo ) / amp * 100; }
		var vendas = null;
		contas.forEach( function ( b ) { if ( b.tipo === 'vendas' && vendas === null ) vendas = b[ campo ]; } );
		var barras = contas.map( function ( b, i ) {
			var v = b[ campo ] || 0, a = seg[ i ][0], z = seg[ i ][1];
			var cor = b.tipo === 'subtotal' && v < -0.5 ? CORES_CASCATA.negativo : ( CORES_CASCATA[ b.tipo ] || CORES_CASCATA.subtotal );
			return {
				conta: b, cor: cor, base: pct( Math.min( a, z ) ), altura: Math.max( pct( Math.max( a, z ) ) - pct( Math.min( a, z ) ), 0.6 ),
				nivel: pct( z ), rotulo: Math.abs( v ) >= 0.005 ? eurosCurto( b.tipo === 'custo' ? -v : v ) : '—',
				pctVendas: vendas && b.tipo !== 'vendas' && Math.round( Math.abs( v ) ) >= 1 ? Math.abs( v ) / vendas * 100 : null,
			};
		} );
		var marcas = [];
		for ( var x = lo; x <= hi + passo / 1000; x += passo ) marcas.push( { pct: pct( x ), rotulo: Math.abs( x ) < 1e-9 ? '0 €' : eurosCurto( x, 0 ), zero: Math.abs( x ) < 1e-9 } );
		return { barras: barras, marcas: marcas };
	}

	function renderCascata( mes ) {
		limpar( elCascata );
		var contas = mes.contas || [];
		if ( ! contas.length ) return;
		var p = partesMes( mes.mes );
		var modos = el( 'div', 'ac-vf-vista ac-vf-cx-modo' );
		[ [ 'valor', NOMES_MES[ p.mes - 1 ].replace( /^./, function ( c ) { return c.toUpperCase(); } ) ], [ 'acumulado', 'Janeiro a ' + NOMES_MES[ p.mes - 1 ] ] ].forEach( function ( m ) {
			var b = el( 'button', '', m[1] );
			b.type = 'button';
			b.setAttribute( 'aria-pressed', modoCascata === m[0] ? 'true' : 'false' );
			b.addEventListener( 'click', function () { modoCascata = m[0]; renderCascata( mes ); } );
			modos.appendChild( b );
		} );
		elCascata.appendChild( modos );

		var g = geometriaCascata( contas, modoCascata );
		var graf = el( 'div', 'ac-vf-cx' );
		var eixo = el( 'div', 'ac-vf-cx-eixo' );
		var area = el( 'div', 'ac-vf-cx-area' );
		g.marcas.forEach( function ( t ) {
			var r = el( 'span', '', t.rotulo ); r.style.bottom = ( t.pct * 0.86 ) + '%'; eixo.appendChild( r );
			var l = el( 'div', 'ac-vf-cx-grade' + ( t.zero ? ' is-zero' : '' ) ); l.style.bottom = ( t.pct * 0.86 ) + '%'; area.appendChild( l );
		} );
		var detalhe = el( 'div', 'ac-vf-cx-detalhe' );
		g.barras.forEach( function ( b, i ) {
			var col = el( 'button', 'ac-vf-cx-col' + ( barraCascata === b.conta.id ? ' is-sel' : '' ) );
			col.type = 'button';
			col.title = b.conta.nome + ': ' + b.rotulo;
			var rot = el( 'span', 'ac-vf-cx-rot' + ( b.cor === CORES_CASCATA.negativo ? ' is-negativo' : '' ), b.rotulo );
			rot.style.bottom = 'calc(' + ( ( b.base + b.altura ) * 0.86 ) + '% + 4px)';
			var barra = el( 'span', 'ac-vf-cx-barra' );
			barra.style.bottom = ( b.base * 0.86 ) + '%';
			barra.style.height = ( b.altura * 0.86 ) + '%';
			barra.style.background = b.cor;
			col.appendChild( rot );
			col.appendChild( barra );
			if ( i < g.barras.length - 1 ) { var liga = el( 'span', 'ac-vf-cx-liga' ); liga.style.bottom = ( b.nivel * 0.86 ) + '%'; col.appendChild( liga ); }
			col.addEventListener( 'click', function () { barraCascata = b.conta.id; renderCascata( mes ); } );
			area.appendChild( col );
		} );
		graf.appendChild( eixo );
		graf.appendChild( area );
		var nomes = el( 'div', 'ac-vf-cx-nomes' );
		g.barras.forEach( function ( b ) {
			var n = el( 'span', b.conta.tipo === 'custo' ? '' : 'is-forte' );
			n.textContent = b.conta.nome;
			if ( b.pctVendas !== null ) n.appendChild( el( 'small', '', fmtPct( b.pctVendas ) + ' das vendas' ) );
			nomes.appendChild( n );
		} );
		var rolo = el( 'div', 'ac-vf-cx-rolo' );
		var dentro = el( 'div', 'ac-vf-cx-dentro' );
		dentro.appendChild( graf );
		dentro.appendChild( nomes );
		rolo.appendChild( dentro );
		elCascata.appendChild( rolo );

		// Detalhe da barra escolhida: o valor e de que é feita.
		var sel = g.barras.filter( function ( b ) { return b.conta.id === barraCascata; } )[0];
		if ( sel ) {
			var c = sel.conta, v = c[ modoCascata ];
			detalhe.appendChild( el( 'strong', '', '' ) ).textContent = ( c.titulo || c.nome ) + ': ' + valorConta( c, v ) + ( sel.pctVendas !== null ? ' · ' + fmtPct( sel.pctVendas ) + ' das vendas' : '' );
			if ( c.explicacao ) detalhe.appendChild( el( 'div', 'ac-vf-cx-exp' ) ).textContent = c.explicacao;
			if ( modoCascata === 'valor' && c.composicao && c.composicao.length > 1 ) {
				var base = c.composicao.reduce( function ( s, it ) { return s + Math.abs( it.valor || 0 ); }, 0 ) || 1;
				c.composicao.slice().sort( function ( a, b2 ) { return Math.abs( b2.valor || 0 ) - Math.abs( a.valor || 0 ); } ).forEach( function ( it ) {
					var linha = el( 'div', 'ac-vf-cx-parcela' );
					linha.appendChild( el( 'span', '' ) ).textContent = it.nome;
					linha.appendChild( el( 'span', 'num' ) ).textContent = fmtEuro( it.valor || 0 ) + ' · ' + Math.round( Math.abs( it.valor || 0 ) / base * 100 ) + '%';
					detalhe.appendChild( linha );
				} );
			}
		} else {
			detalhe.appendChild( el( 'div', 'ac-vf-cx-exp', 'Toque numa barra para ver o valor e de que é feita.' ) );
		}
		elCascata.appendChild( detalhe );
	}

	// Tabela ou gráfico — a escolha fica neste browser.
	var vistaContas = 'tabela';
	try { vistaContas = localStorage.getItem( 'cp-vf-contas-vista' ) || 'tabela'; } catch ( e ) {}
	function mostrarVistaContas() {
		elContas.hidden = vistaContas !== 'tabela';
		elCascata.hidden = vistaContas !== 'grafico';
		root.querySelectorAll( '[data-vf-vista]' ).forEach( function ( b ) { b.setAttribute( 'aria-pressed', b.getAttribute( 'data-vf-vista' ) === vistaContas ? 'true' : 'false' ); } );
	}
	root.querySelectorAll( '[data-vf-vista]' ).forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			vistaContas = b.getAttribute( 'data-vf-vista' );
			try { localStorage.setItem( 'cp-vf-contas-vista', vistaContas ); } catch ( e ) {}
			mostrarVistaContas();
		} );
	} );

	// ─── Valores ao tocar num gráfico (Work 2026-11-28) ───────────────────────
	// Tocar numa barra ou num ponto mostra os valores desse mês por baixo do
	// gráfico; mudar de mês é um atalho à parte ("Ver este mês").
	function caixaValor( elGraf ) {
		var c = elGraf.nextElementSibling;
		if ( ! c || ! c.classList.contains( 'ac-vf-valor' ) ) {
			c = el( 'div', 'ac-vf-valor' );
			elGraf.parentNode.insertBefore( c, elGraf.nextSibling );
		}
		return c;
	}
	function mostrarValor( elGraf, alvo, texto, chaveMes ) {
		elGraf.querySelectorAll( '.is-sel' ).forEach( function ( x ) { x.classList.remove( 'is-sel' ); } );
		alvo.classList.add( 'is-sel' );
		var c = caixaValor( elGraf );
		limpar( c );
		c.appendChild( document.createTextNode( texto ) );
		var idx = chaveMes ? meses.findIndex( function ( x ) { return x.mes === chaveMes; } ) : -1;
		if ( idx > -1 && idx !== indiceAtual ) {
			var a = el( 'button', 'ac-vf-valor-ir', 'Ver este mês' );
			a.type = 'button';
			a.addEventListener( 'click', function () { irParaMes( idx ); } );
			c.appendChild( a );
		}
	}
	function nomeMesAno( chave ) {
		var q = partesMes( chave );
		return NOMES_MES[ q.mes - 1 ].replace( /^./, function ( c ) { return c.toUpperCase(); } ) + ' ' + q.ano;
	}

	function renderEbitda( mes ) {
		limpar( elEbitda );
		var e = mes.ebitda;
		if ( ! e ) return;
		// Dois blocos iguais: EBITDA e RAI (lucro antes de impostos) — o mês
		// escolhido em grande e o acumulado do ano por baixo.
		function bloco( rotulo, valor, acumulado, texto ) {
			var caixa = el( 'div', 'ac-vf-ebitda-bloco' );
			var head = el( 'div', 'ac-vf-ebitda-head' );
			head.appendChild( el( 'div', 'ac-stat-label', rotulo ) );
			head.appendChild( el( 'span', 'ac-badge ' + ( valor >= 0 ? 'ac-badge-green' : 'ac-badge-red' ), valor >= 0 ? 'Positivo' : 'Negativo' ) );
			caixa.appendChild( head );
			var linha = el( 'div', 'ac-vf-ebitda-valores' );
			linha.appendChild( el( 'div', 'ac-vf-destaque-val' + ( valor < 0 ? ' is-negativo' : '' ), ( valor < 0 ? '−' : '' ) + fmtEuro( Math.abs( valor ) ) ) );
			if ( acumulado !== null && acumulado !== undefined ) {
				linha.appendChild( el( 'div', 'ac-vf-ebitda-acum', 'Acumulado ' + partesMes( mes.mes ).ano + ': <strong>' + ( acumulado < 0 ? '−' : '' ) + fmtEuro( Math.abs( acumulado ) ) + '</strong>' ) );
			}
			caixa.appendChild( linha );
			caixa.appendChild( el( 'div', 'ac-vf-ebitda-texto', texto ) );
			elEbitda.appendChild( caixa );
		}
		bloco( 'EBITDA', e.valor, e.acumulado,
			'Lê-se "ébitda". O dinheiro que a atividade gera antes de juros, impostos e desgaste dos equipamentos: mostra se o negócio em si dá dinheiro.' );
		var subtotais = ( mes.contas || [] ).filter( function ( c ) { return c.tipo === 'subtotal'; } );
		var rai = subtotais.length ? subtotais[ subtotais.length - 1 ] : null;
		if ( rai && rai !== subtotais.filter( function ( c ) { return /ebitda/i.test( c.nome || '' ); } )[0] ) {
			bloco( 'RAI — Lucro antes de impostos', rai.valor, rai.acumulado !== undefined ? rai.acumulado : e.lucro_acumulado,
				'O que fica depois de tirar ao EBITDA o desgaste dos equipamentos e os juros. É sobre este valor que se calcula o imposto sobre o lucro (IRC).' );
		}

		if ( e.divida_bancaria ) {
			var grid = el( 'div', 'ac-vf-grid3' );
			[
				// Com EBITDA negativo (prejuízo) a Work manda null: não há rácio.
				[ 'Dívida ÷ EBITDA', e.divida_em_anos_de_ebitda === null || e.divida_em_anos_de_ebitda === undefined ? '— (EBITDA negativo)' : e.divida_em_anos_de_ebitda.toFixed( 1 ).replace( '.', ',' ) + '×' ],
				[ 'Por cada 100€ de EBITDA', e.por_cada_100_ebitda === null || e.por_cada_100_ebitda === undefined ? '—' : fmtEuro( e.por_cada_100_ebitda ) + ' de dívida' ],
				[ 'Por cada 100€ de lucro', e.por_cada_100_lucro === null || e.por_cada_100_lucro === undefined ? '—' : fmtEuro( e.por_cada_100_lucro ) + ' de dívida' ],
			].forEach( function ( item ) {
				var col = el( 'div' );
				col.appendChild( el( 'div', 'ac-stat-label', item[0] ) );
				var v = el( 'div', '', item[1] ); v.style.cssText = 'font-family:\'Fraunces\',serif;font-size:17px;margin-top:2px';
				col.appendChild( v );
				grid.appendChild( col );
			} );
			elEbitda.appendChild( grid );
		}
	}

	// ─── Vendas ─────────────────────────────────────────────────────────────

	var elVendasTotal  = document.getElementById( 'cp-vf-vendas-total' );
	var elVendasTrend   = document.getElementById( 'cp-vf-vendas-trend' );
	var elVendasGrafico = document.getElementById( 'cp-vf-vendas-grafico' );
	var elClientes       = document.getElementById( 'cp-vf-clientes' );

	// Escala das barras com zero (Work v5.0.160): com valores negativos (ex:
	// prejuízo) a barra desce abaixo de uma linha de zero em vez de subir.
	// 115px para o maior positivo + o maior negativo.
	function escalaBarras( valores ) {
		var pos = 0, neg = 0;
		valores.forEach( function ( v ) { if ( v > 0 ) pos = Math.max( pos, v ); else if ( v < 0 ) neg = Math.max( neg, -v ); } );
		var tot = ( pos + neg ) || 1;
		return { k: 115 / tot, zero: neg / tot * 115 };
	}
	function porBarra( bar, v, e ) {
		var h = Math.abs( v || 0 ) * e.k;
		bar.style.height = h + 'px';
		bar.style.marginBottom = ( v < 0 ? e.zero - h : e.zero ) + 'px';
		bar.classList.toggle( 'is-abaixo', v < 0 );
	}
	function linhaZero( par, e ) {
		if ( e.zero > 0 ) par.style.background = 'linear-gradient(var(--ac-muted),var(--ac-muted)) no-repeat 0 calc(100% - ' + e.zero + 'px) / 100% 1px';
	}

	// Barras por mês (jan–dez): a clara é o ano passado, a escura este ano.
	// Tocar num mês deste ano com dados vai para esse mês.
	function desenharBarrasAno( elGraf, pontos, mes, comLinhaAnt ) {
		limpar( elGraf );
		var pontosLinha = [];
		limpar( caixaValor( elGraf ) );
		var anoAtual = partesMes( mes.mes ).ano;
		var porMesAno = {};
		pontos.forEach( function ( p ) { porMesAno[ p.mes ] = p.valor; } );
		var esc = escalaBarras( pontos.map( function ( p ) { return p.valor; } ) );
		for ( var m = 1; m <= 12; m++ ) {
			var mm = m < 10 ? '0' + m : String( m );
			var vAtual = porMesAno[ anoAtual + '-' + mm ];
			var vAnt   = porMesAno[ ( anoAtual - 1 ) + '-' + mm ];
			var col = el( 'div', 'ac-vf-vendas-mes' + ( m === partesMes( mes.mes ).mes ? ' is-ativo' : '' ) );
			var par = el( 'div', 'ac-vf-vendas-par' );
			var barAnt = el( 'div', 'ac-vf-vendas-bar ano-anterior' );
			porBarra( barAnt, vAnt, esc );
			if ( comLinhaAnt ) { barAnt.hidden = true; pontosLinha.push( { par: par, v: vAnt } ); }
			var barAtual = el( 'div', 'ac-vf-vendas-bar ano-atual' );
			porBarra( barAtual, vAtual, esc );
			linhaZero( par, esc );
			par.appendChild( barAnt );
			par.appendChild( barAtual );
			if ( vAtual !== undefined || vAnt !== undefined ) {
				( function ( chave, va, vp, m, alvo ) {
					var texto = NOMES_MES[ m - 1 ].replace( /^./, function ( c ) { return c.toUpperCase(); } ) + ' ' + anoAtual + ': ' + ( va === undefined ? 'sem dados' : fmtEuro( va ) )
						+ ' · ' + NOMES_MES[ m - 1 ] + ' ' + ( anoAtual - 1 ) + ': ' + ( vp === undefined ? 'sem dados' : fmtEuro( vp ) )
						+ ( va !== undefined && vp ? ' · ' + ( va >= vp ? '+' : '−' ) + fmtPct( Math.abs( ( va - vp ) / vp * 100 ) ) : '' );
					alvo.addEventListener( 'click', function () { mostrarValor( elGraf, alvo, texto, va !== undefined ? chave : null ); } );
				} )( anoAtual + '-' + mm, vAtual, vAnt, m, col );
				col.style.cursor = 'pointer';
			}
			col.appendChild( par );
			col.appendChild( el( 'span', 'ac-vf-vendas-mes-label', ABREV_MES[ m - 1 ] ) );
			elGraf.appendChild( col );
		}
		var linhas = [];
		for ( var n = 12; n >= 1; n-- ) {
			var k = '-' + ( n < 10 ? '0' + n : n ), a = porMesAno[ anoAtual + k ], b = porMesAno[ ( anoAtual - 1 ) + k ];
			if ( a === undefined && b === undefined ) continue;
			linhas.push( [ mesMaiusc( anoAtual + k ), a === undefined ? 'sem dados' : fmtEuro( a ), b === undefined ? '' : ( anoAtual - 1 ) + ': ' + fmtEuro( b ) ] );
		}
		listaValores( elGraf, linhas );
		if ( comLinhaAnt ) {
			linhaAnoAnterior( elGraf, pontosLinha, esc );
			var leg = document.getElementById( elGraf.id + '-legenda' );
			if ( ! leg ) {
				leg = el( 'div', 'ac-vf-legenda' ); leg.id = elGraf.id + '-legenda';
				elGraf.parentNode.insertBefore( leg, elGraf.nextSibling );
			}
			var anoL = partesMes( mes.mes ).ano;
			leg.innerHTML = '<span class="ac-vf-leg-barra"></span>' + anoL + '<span class="ac-vf-leg-linha"></span>' + ( anoL - 1 );
		}
	}

	// Ano anterior como linha tracejada por cima das barras deste ano (Work
	// WORK-198): mesma escala das barras; um mês sem dados interrompe a linha.
	function linhaAnoAnterior( elGraf, pontos, esc ) {
		elGraf.classList.add( 'tem-linha-ant' );
		var gr = elGraf.getBoundingClientRect();
		var w = elGraf.scrollWidth, h = elGraf.clientHeight;
		var trocos = [], atual = [];
		pontos.forEach( function ( p ) {
			if ( p.v === undefined || p.v === null ) { if ( atual.length ) trocos.push( atual ); atual = []; return; }
			var r = p.par.getBoundingClientRect();
			var x = r.left - gr.left + elGraf.scrollLeft + r.width / 2;
			var y = r.bottom - gr.top - ( esc.zero + p.v * esc.k );
			atual.push( x.toFixed( 1 ) + ',' + y.toFixed( 1 ) );
		} );
		if ( atual.length ) trocos.push( atual );
		var svg = '<svg class="ac-vf-linha-ant" width="' + w + '" height="' + h + '" viewBox="0 0 ' + w + ' ' + h + '" aria-hidden="true">';
		trocos.forEach( function ( t ) {
			if ( t.length > 1 ) svg += '<polyline points="' + t.join( ' ' ) + '"></polyline>';
			t.forEach( function ( pt ) { var c = pt.split( ',' ); svg += '<circle cx="' + c[0] + '" cy="' + c[1] + '" r="2.5"></circle>'; } );
		} );
		elGraf.insertAdjacentHTML( 'beforeend', svg + '</svg>' );
	}

	// Soma de janeiro ao mês escolhido, num ano, a partir de uma série mensal.
	function somaAteMes( pontos, ano, mesNum ) {
		var total = 0, tem = false;
		pontos.forEach( function ( p ) {
			var q = partesMes( p.mes );
			if ( q.ano === ano && q.mes <= mesNum ) { total += p.valor; tem = true; }
		} );
		return tem ? total : null;
	}

	var elComprasTotal   = document.getElementById( 'cp-vf-compras-total' );
	var elComprasTrend   = document.getElementById( 'cp-vf-compras-trend' );
	var elComprasGrafico = document.getElementById( 'cp-vf-compras-grafico' );

	function renderCompras( mes ) {
		var pontos = series.compras || [];
		var p = partesMes( mes.mes );
		var total = somaAteMes( pontos, p.ano, p.mes );
		var totalAnt = somaAteMes( pontos, p.ano - 1, p.mes );
		elComprasTotal.textContent = total === null ? '—' : fmtEuro( total );
		// Nas compras, subir não é "bom": a seta fica neutra (sem verde).
		if ( total !== null && totalAnt ) {
			var pct = ( total - totalAnt ) / totalAnt * 100;
			elComprasTrend.className = 'ac-trend';
			elComprasTrend.textContent = ( pct >= 0 ? '↑ ' : '↓ ' ) + fmtPct( Math.abs( pct ) ) + ' que em ' + ( p.ano - 1 );
		} else {
			elComprasTrend.textContent = '';
		}
		desenharBarrasAno( elComprasGrafico, pontos, mes );
	}

	function renderVendas( mes ) {
		elVendasTotal.textContent = fmtEuro( mes.contas && mes.contas[0] ? mes.contas[0].acumulado : mes.destaques.vendas );
		var pct = mes.destaques.vendas_ano_anterior
			? ( ( mes.destaques.vendas - mes.destaques.vendas_ano_anterior ) / mes.destaques.vendas_ano_anterior * 100 )
			: 0;
		elVendasTrend.className = 'ac-trend ' + ( pct >= 0 ? 'ac-trend-up' : '' );
		elVendasTrend.textContent = ( pct >= 0 ? '↑ ' : '↓ ' ) + fmtPct( Math.abs( pct ) ) + ' que em ' + ( partesMes( mes.mes ).ano - 1 );

		desenharBarrasAno( elVendasGrafico, series.vendas || [], mes, true );

		if ( mes.clientes_top && mes.clientes_top.length ) {
			elClientes.hidden = false;
			limpar( elClientes );
			elClientes.appendChild( el( 'div', 'ac-stat-label', 'Os seus maiores clientes' ) );
			var sub = el( 'div', '', 'Peso nas vendas de janeiro a ' + NOMES_MES[ partesMes( mes.mes ).mes - 1 ] );
			sub.style.cssText = 'font-size:12.5px;color:var(--ac-muted);margin-bottom:10px';
			elClientes.appendChild( sub );
			mes.clientes_top.forEach( function ( c ) {
				var linha = el( 'div' );
				linha.style.margin = '10px 0';
				linha.appendChild( el( 'div', '', c.nome ) ).style.cssText = 'font-size:13.5px;font-weight:600';
				var barraFundo = el( 'div' );
				barraFundo.style.cssText = 'height:6px;border-radius:999px;background:var(--ac-line);margin-top:6px;position:relative';
				var barraFill = el( 'div' );
				barraFill.style.cssText = 'position:absolute;inset:0;border-radius:999px;background:var(--ac-navy);width:' + c.pct + '%';
				barraFundo.appendChild( barraFill );
				linha.appendChild( barraFundo );
				var pct2 = el( 'div', '', fmtPct( c.pct ) );
				pct2.style.cssText = 'font-size:12px;color:var(--ac-muted);margin-top:3px;text-align:right';
				linha.appendChild( pct2 );
				elClientes.appendChild( linha );
			} );
		} else {
			elClientes.hidden = true;
		}
	}

	// ─── Dinheiro / tesouraria ──────────────────────────────────────────────

	function desenharLinha( alvo, pontos, cor ) {
		limpar( alvo );
		limpar( caixaValor( alvo ) );
		listaValores( alvo, pontos.length < 2 ? [] : pontos.slice().reverse().map( function ( p ) { return [ nomeMesAno( p.mes ), fmtEuro( p.valor ) ]; } ) );
		if ( pontos.length < 2 ) return;
		var w = 600, h = 120, pad = 8;
		var vals = pontos.map( function ( p ) { return p.valor; } );
		var min = Math.min.apply( null, vals ), max = Math.max.apply( null, vals );
		var amp = ( max - min ) || 1;
		var coords = pontos.map( function ( p, i ) {
			var x = pad + ( i / ( pontos.length - 1 ) ) * ( w - pad * 2 );
			var y = h - pad - ( ( p.valor - min ) / amp ) * ( h - pad * 2 );
			return [ x, y ];
		} );
		var ult = coords[ coords.length - 1 ];
		alvo.innerHTML = '<svg viewBox="0 0 ' + w + ' ' + h + '" preserveAspectRatio="none">'
			+ '<polyline fill="none" stroke="' + cor + '" stroke-width="2.5" vector-effect="non-scaling-stroke" points="' + coords.map( function ( c ) { return c.join( ',' ); } ).join( ' ' ) + '"></polyline>'
			+ '<circle cx="' + ult[0] + '" cy="' + ult[1] + '" r="4" fill="var(--ac-gold)"></circle>'
			+ '</svg>';
		alvo.style.position = 'relative';
		coords.forEach( function ( c, i ) {
			var ponto = el( 'button', 'ac-vf-ponto' );
			ponto.type = 'button';
			ponto.style.left = ( c[0] / w * 100 ) + '%';
			ponto.style.top = ( c[1] / h * 100 ) + '%';
			var p = pontos[ i ], ant = i > 0 ? pontos[ i - 1 ].valor : null;
			var texto = nomeMesAno( p.mes ) + ': ' + fmtEuro( p.valor ) + ( ant !== null ? ' · ' + ( p.valor >= ant ? '+' : '−' ) + fmtEuro( Math.abs( p.valor - ant ) ) + ' que no mês anterior' : '' );
			ponto.setAttribute( 'aria-label', nomeMesAno( p.mes ) );
			ponto.addEventListener( 'click', function () { mostrarValor( alvo, ponto, texto, p.mes ); } );
			alvo.appendChild( ponto );
		} );
	}

	function renderTesouraria( mes ) {
		document.getElementById( 'cp-vf-tesouraria-dinheiro' ).textContent = fmtEuro( mes.destaques.dinheiro );
		var diff = mes.destaques.dinheiro - mes.destaques.dinheiro_mes_anterior;
		var trend = document.getElementById( 'cp-vf-tesouraria-trend' );
		trend.className = 'ac-trend ' + ( diff >= 0 ? 'ac-trend-up' : '' );
		trend.textContent = ( diff >= 0 ? '↑ ' : '↓ ' ) + fmtEuro( Math.abs( diff ) ) + ' desde o mês anterior';

		desenharLinha( document.getElementById( 'cp-vf-tesouraria-linha' ), series.dinheiro || [], 'var(--ac-navy)' );

		var t = mes.tesouraria || {};
		var folegoBadge = document.getElementById( 'cp-vf-tesouraria-folego-badge' );
		folegoBadge.className = 'ac-badge ' + ( t.folego_meses >= 3 ? 'ac-badge-green' : 'ac-badge-amber' );
		folegoBadge.textContent = t.folego_meses >= 3 ? 'Confortável' : 'Atenção';
		document.getElementById( 'cp-vf-tesouraria-folego' ).textContent = ( t.folego_meses !== undefined && t.folego_meses !== null ? fmtNum( t.folego_meses, t.folego_meses % 1 ? 1 : 0 ) + ' meses' : '—' );

		document.getElementById( 'cp-vf-a-receber' ).textContent = fmtEuro( t.a_receber );
		document.getElementById( 'cp-vf-pmr' ).textContent = t.pmr_dias ? 'Pagam, em média, a ' + t.pmr_dias + ' dias' : '';
		document.getElementById( 'cp-vf-a-pagar' ).textContent = fmtEuro( t.a_pagar );
		document.getElementById( 'cp-vf-pmp' ).textContent = t.pmp_dias ? 'Paga, em média, a ' + t.pmp_dias + ' dias' : '';
		var divida = t.divida_bancaria || 0;
		document.getElementById( 'cp-vf-divida' ).textContent = divida ? fmtEuro( divida ) : 'Nada';
		var liquido = ( mes.destaques.dinheiro || 0 ) - divida;
		var elLiquido = document.getElementById( 'cp-vf-liquido' );
		elLiquido.textContent = ( liquido < 0 ? '−' : '' ) + fmtEuro( Math.abs( liquido ) );
		elLiquido.classList.toggle( 'is-negativo', liquido < 0 );
		document.getElementById( 'cp-vf-liquido-nota' ).textContent = divida
			? ( liquido >= 0 ? 'O que ficaria se pagasse hoje todos os empréstimos' : 'O dinheiro ainda não chega para pagar os empréstimos' )
			: 'Sem empréstimos, é todo o dinheiro';

		// Empréstimos bancários: valor do mês, variação e evolução.
		var pontosDiv = series.divida || [];
		document.getElementById( 'cp-vf-divida-total' ).textContent = divida ? fmtEuro( divida ) : 'Sem empréstimos';
		var elDivTrend = document.getElementById( 'cp-vf-divida-trend' );
		var idxDiv = pontosDiv.findIndex( function ( p ) { return p.mes === mes.mes; } );
		var antDiv = idxDiv > 0 ? pontosDiv[ idxDiv - 1 ].valor : null;
		if ( antDiv !== null && Math.abs( antDiv - divida ) >= 0.005 ) {
			var desceu = divida < antDiv;
			elDivTrend.className = 'ac-trend ' + ( desceu ? 'ac-trend-up' : '' );
			elDivTrend.textContent = ( desceu ? '↓ ' : '↑ ' ) + fmtEuro( Math.abs( divida - antDiv ) ) + ' desde o mês anterior';
		} else {
			elDivTrend.textContent = '';
		}
		var temDivida = pontosDiv.some( function ( p ) { return Math.round( p.valor ) > 0; } );
		var elDivLinha = document.getElementById( 'cp-vf-divida-linha' );
		if ( temDivida ) desenharLinha( elDivLinha, pontosDiv, 'var(--ac-blue)' );
		else { limpar( elDivLinha ); listaValores( elDivLinha, [] ); }
		document.getElementById( 'cp-vf-juros' ).textContent = t.juros_acumulado ? 'Juros pagos este ano: ' + fmtEuro( t.juros_acumulado ) : '';
	}

	// ─── Estado, equipa, solidez ────────────────────────────────────────────

	function renderEstado( mes ) {
		var estado = mes.estado || {};
		// Um imposto pode estar a favor da empresa (ex: pagamentos por conta de
		// IRC já feitos, IVA a recuperar): vem negativo e desconta no total.
		var totalEstado = estado.total || 0;
		document.getElementById( 'cp-vf-estado-total' ).textContent = fmtEuro( Math.abs( totalEstado ) );
		var badgeEstado = document.getElementById( 'cp-vf-estado-badge' );
		if ( badgeEstado ) {
			badgeEstado.className = 'ac-badge ' + ( totalEstado < -0.005 ? 'ac-badge-green' : 'ac-badge-amber' );
			badgeEstado.textContent = totalEstado < -0.005 ? 'A favor da empresa' : 'A pagar em breve';
		}
		// Por tipo de imposto (Work 2026-11-28): IVA, Segurança Social, IRS retido…
		var tiposEl = document.getElementById( 'cp-vf-estado-tipos' );
		limpar( tiposEl );
		( estado.por_tipo || [] ).forEach( function ( t ) {
			var linha = el( 'div', 'ac-vf-estado-tipo' );
			if ( t.valor < 0 ) linha.classList.add( 'is-favor' );
			var nomeT = linha.appendChild( el( 'span', '' ) );
			nomeT.textContent = t.nome;
			if ( t.valor < 0 ) nomeT.appendChild( el( 'small', '', ' a favor' ) );
			linha.appendChild( el( 'strong', '' ) ).textContent = ( t.valor < 0 ? '−' : '' ) + fmtEuro( Math.abs( t.valor ) );
			tiposEl.appendChild( linha );
		} );

		var equipa = mes.equipa || {};
		document.getElementById( 'cp-vf-equipa-pessoas' ).textContent = ( equipa.pessoas || 0 ) + ( equipa.pessoas === 1 ? ' pessoa' : ' pessoas' );
		document.getElementById( 'cp-vf-equipa-custo' ).textContent = 'Custaram ' + fmtEuro( equipa.custo_mes ) + ' em ' + NOMES_MES[ partesMes( mes.mes ).mes - 1 ];

		var pct = mes.autonomia_pct || 0;
		document.getElementById( 'cp-vf-autonomia-val' ).textContent = fmtPct( pct );
		document.getElementById( 'cp-vf-autonomia-fill' ).style.width = Math.min( 100, pct ) + '%';
		var badge = document.getElementById( 'cp-vf-autonomia-badge' );
		badge.className = 'ac-badge ' + ( pct >= 30 ? 'ac-badge-green' : 'ac-badge-amber' );
		badge.textContent = pct >= 30 ? 'Saudável' : 'Atenção';
	}

	// ─── Blocos novos (Work WORK-198 a 201, 2026-12-16) ─────────────────────
	// Tudo vem calculado no pacote; aqui só se desenha. Cada bloco pode vir
	// null (payload antigo, bloco desligado ou sem dados): o cartão esconde-se.

	function fmtData( iso ) {
		var q = String( iso || '' ).split( '-' );
		return q.length === 3 ? { dia: String( parseInt( q[2], 10 ) ), mes: ABREV_MES[ parseInt( q[1], 10 ) - 1 ], ano: q[0] } : null;
	}

	// Régua de zonas: faixas por tom (mau/atencao/bom), marcador no valor e
	// etiquetas por baixo. r = mes.reguas.<chave>.
	function desenharRegua( alvo, r ) {
		if ( ! alvo ) return;
		limpar( alvo );
		if ( ! r ) return;
		var caixa = el( 'div', 'ac-vf-regua' );
		var faixas = el( 'div', 'ac-vf-regua-faixas' );
		var etiq = el( 'div', 'ac-vf-regua-etiq' );
		r.zonas.forEach( function ( z ) {
			var f = el( 'span', 'is-' + z.tom ); f.style.width = z.largura_pct + '%'; faixas.appendChild( f );
			var e = el( 'span', '' ); e.textContent = z.etiqueta; e.style.width = z.largura_pct + '%'; etiq.appendChild( e );
		} );
		caixa.appendChild( faixas );
		var marca = el( 'span', 'ac-vf-regua-marca' ); marca.style.left = r.posicao_pct + '%';
		marca.setAttribute( 'aria-hidden', 'true' );
		caixa.appendChild( marca );
		caixa.setAttribute( 'role', 'img' );
		caixa.setAttribute( 'aria-label', 'Zona: ' + r.zona );
		alvo.appendChild( caixa );
		alvo.appendChild( etiq );
	}

	// Pílula ▲/▼ e mini-linha nos destaques (variação já calculada na Work).
	function extraDestaque( idTrend, pct, serie, rotuloSerie ) {
		var trend = document.getElementById( idTrend );
		if ( ! trend ) return;
		var id = idTrend + '-extra';
		var extra = document.getElementById( id );
		if ( ! extra ) { extra = el( 'div', 'ac-vf-destaque-extra' ); extra.id = id; trend.parentNode.insertBefore( extra, trend.nextSibling ); }
		limpar( extra );
		if ( pct !== null && pct !== undefined ) {
			var pill = el( 'span', 'ac-vf-pilula ' + ( pct >= 0 ? 'is-sobe' : 'is-desce' ) );
			pill.textContent = ( pct >= 0 ? '▲ ' : '▼ ' ) + fmtPct( Math.abs( pct ) );
			extra.appendChild( pill );
		}
		var vals = ( serie || [] ).filter( function ( v ) { return v !== null && v !== undefined; } );
		if ( vals.length > 1 ) {
			var mn = Math.min.apply( null, vals ), mx = Math.max.apply( null, vals ), rg = ( mx - mn ) || 1;
			var pts = vals.map( function ( v, i ) { return ( i / ( vals.length - 1 ) * 120 ).toFixed( 1 ) + ',' + ( 26 - ( v - mn ) / rg * 22 ).toFixed( 1 ); } );
			var ult = pts[ pts.length - 1 ].split( ',' );
			extra.insertAdjacentHTML( 'beforeend', '<svg class="ac-vf-spark" viewBox="0 0 124 30" role="img" aria-label="' + rotuloSerie + '">'
				+ '<polyline points="' + pts.join( ' ' ) + '"></polyline><circle cx="' + ult[0] + '" cy="' + ult[1] + '" r="2.6"></circle></svg>' );
		}
		extra.hidden = ! extra.firstChild;
	}

	function renderSelo( mes ) {
		var elR = document.getElementById( 'cp-vf-revisto' );
		if ( ! elR ) return;
		var r = mes.revisto;
		if ( ! r || mes.previsto ) { elR.hidden = true; return; }
		var d = fmtData( r.em );
		elR.textContent = '✓ Revisto por ' + r.por + ( d ? ' a ' + d.dia + ' de ' + NOMES_MES[ parseInt( r.em.slice( 5, 7 ), 10 ) - 1 ] + ' de ' + d.ano : '' );
		elR.hidden = false;
	}

	function renderEmprestimos( mes ) {
		var alvo = document.getElementById( 'cp-vf-emprestimos' );
		if ( ! alvo ) return;
		limpar( alvo );
		var e = mes.emprestimos;
		alvo.hidden = ! e;
		if ( ! e ) return;
		var mx = Math.max.apply( null, e.meses.map( function ( p ) { return p.valor || 0; } ) ) || 1;
		var barras = el( 'div', 'ac-vf-emp-barras' );
		barras.setAttribute( 'role', 'img' );
		barras.setAttribute( 'aria-label', 'Dívida ao banco nos últimos ' + e.meses.length + ' meses, de ' + fmtEuro( e.meses[0].valor ) + ' para ' + fmtEuro( e.saldo ) );
		e.meses.forEach( function ( p, i ) {
			var b = el( 'span', i === e.meses.length - 1 ? 'is-atual' : '' );
			b.style.height = Math.max( 2, ( p.valor || 0 ) / mx * 56 ) + 'px';
			barras.appendChild( b );
		} );
		alvo.appendChild( barras );
		if ( e.fim_previsto ) alvo.appendChild( el( 'div', 'ac-vf-emp-fim', 'Ao ritmo atual, fica paga em <strong>' + e.fim_previsto.texto + '</strong>' ) );
	}

	// Ponte do dinheiro em cascata: barra escura no início e no fim, verde a
	// subir, laranja a descer. Scroll horizontal só dentro do cartão.
	function renderPonte( mes ) {
		var card = document.getElementById( 'cp-vf-ponte' );
		if ( ! card ) return;
		var p = mes.ponte;
		card.hidden = ! p;
		if ( ! p ) return;
		document.getElementById( 'cp-vf-ponte-frase' ).textContent = p.frase || '';
		var graf = document.getElementById( 'cp-vf-ponte-grafico' );
		limpar( graf );
		var passos = [ { nome: 'Tinha a 1 de janeiro', valor: p.inicio, tipo: 'total' } ]
			.concat( p.passos.map( function ( x ) { return { nome: x.nome, valor: x.valor, tipo: x.valor >= 0 ? 'sobe' : 'desce' }; } ) )
			.concat( [ { nome: 'Tem no fim de ' + NOMES_MES[ partesMes( mes.mes ).mes - 1 ], valor: p.fim, tipo: 'total' } ] );
		var corrida = 0, segs = [];
		passos.forEach( function ( x ) {
			if ( x.tipo === 'total' ) { segs.push( [ 0, x.valor ] ); corrida = x.valor; }
			else { segs.push( [ corrida, corrida + x.valor ] ); corrida += x.valor; }
		} );
		var lo = Math.min.apply( null, [ 0 ].concat( segs.map( function ( s ) { return Math.min( s[0], s[1] ); } ) ) );
		var hi = Math.max.apply( null, [ 0 ].concat( segs.map( function ( s ) { return Math.max( s[0], s[1] ); } ) ) );
		var amp = ( hi - lo ) || 1, H = 180;
		passos.forEach( function ( x, i ) {
			var s = segs[ i ];
			var col = el( 'div', 'ac-vf-ponte-col' );
			var area = el( 'div', 'ac-vf-ponte-area' );
			var bar = el( 'div', 'ac-vf-ponte-bar is-' + x.tipo + ( x.tipo === 'total' && x.valor < 0 ? ' is-negativo' : '' ) );
			bar.style.bottom = ( ( Math.min( s[0], s[1] ) - lo ) / amp * H ) + 'px';
			bar.style.height = Math.max( 2, Math.abs( s[1] - s[0] ) / amp * H ) + 'px';
			area.appendChild( bar );
			var val = el( 'div', 'ac-vf-ponte-val' );
			val.textContent = ( x.tipo === 'sobe' ? '+' : ( x.valor < 0 ? '−' : '' ) ) + fmtEuro( Math.abs( x.valor ) );
			col.appendChild( val );
			col.appendChild( area );
			col.appendChild( el( 'div', 'ac-vf-ponte-nome', '' ) ).textContent = x.nome;
			graf.appendChild( col );
		} );
		graf.setAttribute( 'role', 'img' );
		graf.setAttribute( 'aria-label', p.frase || 'Ponte do dinheiro' );
	}

	function renderProximos( mes ) {
		var alvo = document.getElementById( 'cp-vf-proximos' );
		if ( ! alvo ) return;
		limpar( alvo );
		var lista = mes.proximos_pagamentos || [];
		alvo.hidden = ! lista.length;
		if ( ! lista.length ) return;
		alvo.appendChild( el( 'div', 'ac-stat-label', 'Próximos pagamentos' ) );
		lista.forEach( function ( x ) {
			var d = fmtData( x.data );
			var linha = el( 'div', 'ac-vf-prox' + ( x.estimativa ? ' is-estimativa' : '' ) );
			linha.appendChild( el( 'div', 'ac-vf-prox-data', d ? '<strong>' + d.dia + '</strong><span>' + d.mes + '</span>' : '' ) );
			var corpo = el( 'div', 'ac-vf-prox-corpo' );
			var tit = el( 'div', 'ac-vf-prox-titulo' ); tit.textContent = x.titulo;
			if ( x.estimativa ) tit.appendChild( el( 'span', 'ac-vf-prox-est', 'estimativa' ) );
			corpo.appendChild( tit );
			var v = el( 'div', 'ac-vf-prox-valor' );
			v.textContent = ( x.estimativa ? 'Cerca de ' : '' ) + fmtEuro( x.valor ) + ( x.nota ? ' · ' + x.nota : '' );
			corpo.appendChild( v );
			linha.appendChild( corpo );
			alvo.appendChild( linha );
		} );
	}

	function renderSetor( mes ) {
		var secao = document.getElementById( 'cp-vf-setor-secao' );
		if ( ! secao ) return;
		var s = mes.setor, pme = mes.pme_lider;
		secao.hidden = ! s && ! pme;
		var elS = document.getElementById( 'cp-vf-setor' ), elP = document.getElementById( 'cp-vf-pme' );
		limpar( elS ); limpar( elP );
		elS.hidden = ! s; elP.hidden = ! pme;
		if ( s ) {
			elS.appendChild( el( 'div', 'ac-stat-label', 'Em comparação com a média do setor' ) );
			s.indicadores.forEach( function ( i ) {
				var linha = el( 'div', 'ac-vf-setor-linha' );
				linha.appendChild( el( 'div', 'ac-vf-setor-nome', '' ) ).textContent = i.nome;
				var eixo = el( 'div', 'ac-vf-setor-eixo' );
				var b = el( 'span', 'ac-vf-setor-bar ' + ( i.melhor ? 'is-melhor' : 'is-pior' ) );
				b.style.width = Math.max( 2, Math.min( 48, i.diferenca_pct * 0.6 ) ) + '%';
				eixo.appendChild( b );
				linha.appendChild( eixo );
				linha.appendChild( el( 'div', 'ac-vf-setor-frase', '' ) ).textContent = i.frase;
				elS.appendChild( linha );
			} );
			elS.appendChild( el( 'div', 'ac-vf-setor-fonte', '' ) ).textContent = 'Azul: melhor do que a média do setor · laranja: pior. Fonte: ' + s.fonte + '.';
		}
		if ( pme ) {
			var head = el( 'div', 'ac-vf-card-head' );
			head.appendChild( el( 'div', 'ac-stat-label', 'PME líder' ) );
			head.appendChild( el( 'span', 'ac-badge ' + ( pme.cumpre === pme.total ? 'ac-badge-green' : 'ac-badge-amber' ), pme.cumpre + ' de ' + pme.total ) );
			elP.appendChild( head );
			var ul = el( 'ul', 'ac-vf-pme' );
			pme.criterios.forEach( function ( c ) {
				var li = el( 'li', c.cumpre === true ? 'is-ok' : ( c.cumpre === false ? 'is-nao' : 'is-sem' ) );
				li.appendChild( el( 'span', 'ac-vf-pme-ic', c.cumpre === true ? '✓' : ( c.cumpre === false ? '✗' : '–' ) ) );
				li.appendChild( el( 'span', '', '' ) ).textContent = c.criterio;
				ul.appendChild( li );
			} );
			elP.appendChild( ul );
			elP.appendChild( el( 'div', 'ac-vf-setor-fonte', 'Critérios do estatuto PME Líder (IAPMEI), calculados com as contas até este mês. Indicativo: a decisão é do IAPMEI e dos bancos parceiros.' ) );
		}
	}

	function renderNovos( mes ) {
		var d = mes.destaques || {}, vp = d.variacao_pct || {}, tend = d.tendencia || {};
		extraDestaque( 'cp-vf-d-vendas-trend', vp.vendas, tend.vendas, 'Vendas dos últimos 12 meses' );
		if ( vp.vendas !== null && vp.vendas !== undefined ) {
			// A % já está na pílula: a linha de cima diz só com quê se compara.
			var q = partesMes( mes.mes ), tv = document.getElementById( 'cp-vf-d-vendas-trend' );
			tv.className = 'ac-trend ac-vf-trend-neutro';
			tv.textContent = 'vs. ' + NOMES_MES[ q.mes - 1 ] + ' de ' + ( q.ano - 1 );
		}
		extraDestaque( 'cp-vf-d-lucro-trend', vp.lucro_acumulado, tend.lucro_acumulado, 'Lucro acumulado desde janeiro' );
		extraDestaque( 'cp-vf-d-dinheiro-trend', vp.dinheiro, tend.dinheiro, 'Dinheiro nos últimos 12 meses' );
		renderSelo( mes );
		if ( mes.previsto ) return;
		var rg = mes.reguas || {};
		desenharRegua( document.getElementById( 'cp-vf-regua-folego' ), rg.folego );
		desenharRegua( document.getElementById( 'cp-vf-regua-pmr' ), rg.pmr );
		desenharRegua( document.getElementById( 'cp-vf-regua-autonomia' ), rg.autonomia );
		var barraAnt = document.getElementById( 'cp-vf-autonomia-barra' );
		if ( barraAnt ) barraAnt.hidden = !! rg.autonomia;
		renderEmprestimos( mes );
		renderPonte( mes );
		renderProximos( mes );
		renderSetor( mes );
	}

	// ─── Render geral ───────────────────────────────────────────────────────

	function render() {
		var mes = meses[ indiceAtual ];

		// No telemóvel lê-se "Outubro de 2026", com "previsão" por baixo.
		elTitulo.innerHTML = '<span class="acm-vf-nome">' + mesMaiusc( mes.mes ) + ' <span class="acm-so-movel">de </span>' + partesMes( mes.mes ).ano + '</span>'
			+ ( mes.previsto ? '<span class="acm-nao-movel"> · </span><span class="acm-vf-prev">previsão</span>' : '' );
		elEscolha.value = indiceAtual;
		btnPrev.disabled = indiceAtual === 0;
		btnNext.disabled = indiceAtual === meses.length - 1;
		atualizarBotoesMes();

		root.classList.toggle( 'is-previsao', !! mes.previsto );
		if ( mes.previsto ) {
			var nomeMes = NOMES_MES[ partesMes( mes.mes ).mes - 1 ];
			document.getElementById( 'cp-vf-pv-aviso-titulo' ).textContent = 'Os números de ' + nomeMes + ' são uma previsão';
			document.getElementById( 'cp-vf-pv-aviso-texto' ).textContent = 'Ainda não há contas fechadas de ' + nomeMes + '. Até ' + NOMES_MES[ partesMes( ultimoReal.mes ).mes - 1 ]
				+ ' os valores são reais; daí em diante é a nossa previsão, feita a partir do ritmo deste ano ou do ano passado. Serve para planear, não é uma garantia.';
		}

		var resumo = mes.resumo || {};
		document.getElementById( 'cp-vf-resumo-label' ).textContent = resumo.tipo === 'equipa' ? 'O mês em poucas palavras' : ( resumo.tipo === 'previsao' ? 'Previsão do mês' : 'Resumo automático' );
		document.getElementById( 'cp-vf-resumo-texto' ).textContent = resumo.texto || '';
		document.getElementById( 'cp-vf-resumo-assinatura' ).textContent = resumo.assinatura || '';

		var d = mes.destaques || {};
		document.getElementById( 'cp-vf-d-vendas-label' ).textContent = 'Vendas de ' + NOMES_MES[ partesMes( mes.mes ).mes - 1 ];
		document.getElementById( 'cp-vf-d-vendas-val' ).textContent = fmtEuro( d.vendas );
		var pctVendas = d.vendas_ano_anterior ? ( ( d.vendas - d.vendas_ano_anterior ) / d.vendas_ano_anterior * 100 ) : 0;
		var elTrendV = document.getElementById( 'cp-vf-d-vendas-trend' );
		elTrendV.className = 'ac-trend ' + ( pctVendas >= 0 ? 'ac-trend-up' : '' );
		elTrendV.textContent = d.vendas_ano_anterior ? ( pctVendas >= 0 ? '↑ ' : '↓ ' ) + fmtPct( Math.abs( pctVendas ) ) + ' que em ' + NOMES_MES[ partesMes( mes.mes ).mes - 1 ] + ' de ' + ( partesMes( mes.mes ).ano - 1 ) : '';

		document.getElementById( 'cp-vf-d-lucro-val' ).textContent = fmtEuro( d.lucro_acumulado );
		var diffLucro = d.lucro_acumulado - d.lucro_acumulado_ano_anterior;
		var elTrendL = document.getElementById( 'cp-vf-d-lucro-trend' );
		elTrendL.className = 'ac-trend ' + ( diffLucro >= 0 ? 'ac-trend-up' : '' );
		elTrendL.textContent = d.lucro_acumulado === null || d.lucro_acumulado === undefined || d.lucro_acumulado_ano_anterior === null || d.lucro_acumulado_ano_anterior === undefined
			? '' : ( diffLucro >= 0 ? '↑ ' : '↓ ' ) + fmtEuro( Math.abs( diffLucro ) ) + ' que no mesmo período de ' + ( partesMes( mes.mes ).ano - 1 );

		document.getElementById( 'cp-vf-d-dinheiro-label' ).textContent = 'Dinheiro no fim de ' + NOMES_MES[ partesMes( mes.mes ).mes - 1 ];
		document.getElementById( 'cp-vf-d-dinheiro-val' ).textContent = fmtEuro( d.dinheiro );
		var diffDinheiro = d.dinheiro - d.dinheiro_mes_anterior;
		var elTrendD = document.getElementById( 'cp-vf-d-dinheiro-trend' );
		elTrendD.className = 'ac-trend ' + ( diffDinheiro >= 0 ? 'ac-trend-up' : '' );
		elTrendD.textContent = ( diffDinheiro >= 0 ? '↑ ' : '↓ ' ) + fmtEuro( Math.abs( diffDinheiro ) ) + ' que no mês anterior';

		document.getElementById( 'cp-vf-d-pendentes-val' ).textContent = pendentes + ( pendentes === 1 ? ' item' : ' itens' );

		renderNovos( mes );
		renderBarras( mes );
		ajustarValores();
		renderContas( mes );
		renderCascata( mes );
		mostrarVistaContas();
		renderVendas( mes );
		// Num mês previsto o dinheiro, as compras, a tesouraria e o Estado não se
		// preveem: os blocos estão escondidos ([data-vf-so-real]).
		if ( mes.previsto ) return;
		renderCompras( mes );
		renderTesouraria( mes );
		renderEstado( mes );
	}

	render();
	// A linha do ano anterior nas vendas depende da largura das colunas.
	var tRedim = null;
	window.addEventListener( 'resize', function () {
		clearTimeout( tRedim );
		tRedim = setTimeout( function () { renderVendas( meses[ indiceAtual ] ); ajustarValores(); }, 150 );
	} );

} )();
