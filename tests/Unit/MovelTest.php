<?php

namespace ContabilidadePro\Tests\Unit;

/**
 * @covers cp_ac_calc_hubs
 * @covers cp_ac_calc_hub_da_vista
 * @covers cp_ac_calc_lugar_mais
 * @covers cp_ac_calc_guias_a_pagar
 * @covers cp_ac_calc_guias_tratadas
 * @covers cp_ac_calc_cc_por_liquidar
 * @covers cp_ac_calc_resumo_nomes
 * @covers cp_ac_calc_para_tratar
 * @covers cp_ac_calc_vendas_6_meses
 * @covers cp_ac_calc_comparacao
 * @covers cp_ac_calc_frase_inicio
 * @covers cp_ac_calc_atalhos
 * @covers cp_ac_calc_recente
 * @covers cp_ac_calc_pag_ecra
 * @covers cp_ac_calc_cc_por_mes
 * @covers cp_ac_calc_cc_titulo
 * @covers cp_ac_calc_filtro_mes
 * @covers cp_ac_calc_lembretes
 * @covers cp_ac_calc_iniciais
 * @covers cp_ac_calc_quando
 * @covers cp_ac_calc_conversas_respondidas
 * @covers cp_ac_calc_lembretes_por_empresa
 * @covers cp_ac_calc_aba_empresa
 * @covers cp_ac_calc_equipa_saudacao
 * @covers cp_ac_calc_equipa_frase
 * @covers cp_ac_calc_equipa_lista_meses
 * @covers cp_ac_calc_equipa_em_falta
 * @covers cp_ac_calc_equipa_etiqueta
 * @covers cp_ac_calc_equipa_rever
 * @covers cp_ac_calc_equipa_por_mes
 */
final class MovelTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		self::loadThemeFile( 'inc/area-cliente.php' );
		self::loadThemeFile( 'inc/area-cliente-calendario.php' );
		self::loadThemeFile( 'inc/area-cliente-movel.php' );
		self::loadThemeFile( 'inc/area-cliente-movel-ecras.php' );
		self::loadThemeFile( 'inc/area-cliente-movel-pagar.php' );
		self::loadThemeFile( 'inc/area-cliente-movel-docs.php' );
	}

	public function test_filtro_de_mes(): void {
		$itens = [ [ 'id' => 'a', 'mes' => '2026-10' ], [ 'id' => 'b', 'mes' => '' ], [ 'id' => 'c', 'mes' => '2026-11' ] ];
		$r     = cp_ac_calc_filtro_mes( $itens, '2026-10' );
		self::assertSame( [ [ '2026-11', '2026-10' ], '2026-10', [ 'a' ] ], [ $r['meses'], $r['mes'], array_column( $r['itens'], 'id' ) ] );
		$r = cp_ac_calc_filtro_mes( $itens, '2025-01' );
		self::assertSame( [ '', 3 ], [ $r['mes'], count( $r['itens'] ) ] );
	}

	public function test_lembretes_ativos_primeiro(): void {
		$t     = function ( $id, $em, $feito ) { return [ 'id' => $id, 'criado_em' => $em, 'concluido' => $feito ]; };
		$lista = [ $t( 'a', '2026-12-01', false ), $t( 'b', '2026-12-05', true ), $t( 'c', '2026-12-03', false ) ];
		self::assertSame( [ 'c', 'a' ], array_column( cp_ac_calc_lembretes( $lista, false ), 'id' ) );
		self::assertSame( [ 'c', 'a', 'b' ], array_column( cp_ac_calc_lembretes( $lista, true ), 'id' ) );
	}

	public function test_iniciais(): void {
		self::assertSame( 'AS', cp_ac_calc_iniciais( '  ana  silva ' ) );
		self::assertSame( 'AD', cp_ac_calc_iniciais( 'admin' ) );
		self::loadThemeFile( 'inc/area-cliente-movel-conversas.php' );
		self::loadThemeFile( 'inc/area-cliente-backoffice-resumo.php' );
		self::loadThemeFile( 'inc/area-cliente-recebimentos.php' );
		self::loadThemeFile( 'inc/area-cliente-movel-equipa.php' );
	}

	public function test_todas_as_ferramentas_se_alcancam(): void {
		$todas = array_keys( cp_ac_ferramentas() );
		// Fora da barra de propósito: Lembretes (início) e Mensagens (topo).
		$nos_hubs = array_merge( ...array_values( cp_ac_hubs_mapa() ) );
		$esperado = array_diff( $todas, [ 'tarefas', 'mensagens' ] );
		sort( $nos_hubs );
		sort( $esperado );
		self::assertSame( $esperado, $nos_hubs, 'ferramenta nova: acrescentar a cp_ac_hubs_mapa()' );
	}

	public function test_hubs_nenhuma_uma_algumas(): void {
		self::assertSame( [], cp_ac_calc_hubs( [] ) );
		self::assertSame( [], cp_ac_calc_hubs( [ 'tarefas', 'mensagens' ] ) );

		$h = cp_ac_calc_hubs( [ 'recibos_vencimento' ] );
		self::assertCount( 1, $h );
		self::assertTrue( $h[0]['unica'] );
		self::assertSame( 'recibos_vencimento', $h[0]['destino'], 'uma só ferramenta abre logo' );

		$h = cp_ac_calc_hubs( [ 'documentos', 'colaboradores', 'visao_financeira', 'extratos' ], [ 'documentos' => 0 ] );
		self::assertSame( [ 'docs', 'empresa' ], array_column( $h, 'id' ) );
		self::assertSame( [ 'extratos', 'documentos' ], $h[0]['vistas'], 'ordem do mapa, não a da matriz' );
		self::assertSame( 'empresa', $h[1]['destino'] );
	}

	public function test_hub_abre_a_vista_com_coisas_por_tratar(): void {
		$h = cp_ac_calc_hubs( [ 'documentos_em_falta', 'extratos', 'saft' ], [ 'documentos_em_falta' => 0, 'extratos' => 2, 'saft' => 1 ] );
		self::assertSame( 'extratos', $h[0]['destino'] );
		self::assertSame( 3, $h[0]['n'] );
		self::assertSame( 'documentos_em_falta', cp_ac_calc_hubs( [ 'documentos_em_falta', 'extratos' ] )[0]['destino'] );
	}

	public function test_hub_da_vista(): void {
		$h = cp_ac_calc_hubs( [ 'pagamentos', 'visao_financeira', 'mapas_gestao' ] );
		self::assertSame( 'pagar', cp_ac_calc_hub_da_vista( $h, 'pagamentos' )['id'] );
		self::assertSame( 'empresa', cp_ac_calc_hub_da_vista( $h, 'empresa' )['id'] );
		self::assertNull( cp_ac_calc_hub_da_vista( $h, 'mensagens' ) );
		self::assertNull( cp_ac_calc_hub_da_vista( $h, '' ) );
	}

	public function test_lugar_do_mais(): void {
		self::assertSame( [ 2, 50.0 ], cp_ac_calc_lugar_mais( 4 ), 'barra completa: ao centro' );
		self::assertSame( [ 2, 62.5 ], cp_ac_calc_lugar_mais( 3 ) );
		self::assertSame( [ 1, 50.0 ], cp_ac_calc_lugar_mais( 2 ) );
		self::assertSame( [ 1, 75.0 ], cp_ac_calc_lugar_mais( 1 ) );
	}

	private function guia( string $id, string $data, array $mais = [] ): array {
		return $mais + [ 'id' => $id, 'data_limite' => $data, 'montante' => 10.0, 'pago' => false, 'cliente_pago_em' => '' ];
	}

	public function test_guias_a_pagar_so_dentro_do_prazo(): void {
		$meses = [
			'2026-12' => [ 'guias' => [
				$this->guia( 'b', '2026-12-28' ), $this->guia( 'a', '2026-12-22' ), $this->guia( 'sem', '' ),
				$this->guia( 'paga', '2026-12-28', [ 'pago' => true ] ), $this->guia( 'indicada', '2026-12-28', [ 'cliente_pago_em' => '2026-12-20' ] ),
			] ],
			'2026-11' => [ 'guias' => [ $this->guia( 'velha', '2026-11-20' ), $this->guia( 'velha-sem', '' ) ] ],
			'2026-10' => [],
		];
		self::assertSame( [ 'a', 'b', 'sem' ], array_column( cp_ac_calc_guias_a_pagar( $meses, '2026-12-22' ), 'id' ), 'o próprio dia ainda conta; prazo passado não' );
		self::assertSame( [], cp_ac_calc_guias_a_pagar( [], '2026-12-22' ) );
	}

	public function test_guias_tratadas_so_com_certeza(): void {
		$paga = $this->guia( 'p', '2026-12-20', [ 'cliente_pago_em' => '2026-12-18' ] );
		self::assertTrue( cp_ac_calc_guias_tratadas( [ '2026-12' => [ 'guias' => [ $paga ] ] ], '2026-12-22' ) );
		self::assertFalse( cp_ac_calc_guias_tratadas( [ '2026-12' => [ 'guias' => [ $paga, $this->guia( 'x', '2026-12-20' ) ] ] ], '2026-12-22' ), 'prazo passado sem indicação: não se afirma que está pago' );
		self::assertFalse( cp_ac_calc_guias_tratadas( [ '2026-11' => [ 'guias' => [ $this->guia( 'v', '2026-11-20', [ 'pago' => true ] ) ] ] ], '2026-12-22' ), 'meses antigos não contam' );
		self::assertFalse( cp_ac_calc_guias_tratadas( [], '2026-12-22' ) );
	}

	public function test_conta_corrente_por_liquidar(): void {
		self::assertSame( 2, cp_ac_calc_cc_por_liquidar( [
			[ 'estado' => 'Por pagar', 'por_pagar' => 0.0 ],
			[ 'estado' => 'Por pagar', 'por_pagar' => 246.0 ],
			[ 'estado' => 'Paga' ], [ 'estado' => 'Pago' ], [ 'estado' => 'Crédito' ], [ 'estado' => '' ],
		] ) );
	}

	public function test_para_tratar(): void {
		self::assertSame( [], cp_ac_calc_para_tratar( [], [], [], [] ) );
		$l = cp_ac_calc_para_tratar(
			[ [ 'nome' => 'Papelaria' ], [ 'nome' => 'Oficina' ], [ 'nome' => '', 'titulo' => 'Fatura da luz' ], [ 'nome' => 'Oficina' ] ],
			[ [ 'descricao' => 'Transferência' ] ],
			[ [ 'mes' => '2026-11' ], [ 'mes' => '2026-11' ] ],
			[ [ 'mes' => '2026-11' ], [ 'mes' => '2026-10' ] ]
		);
		self::assertSame( [ 'documentos_em_falta', 'movimentos_a_esclarecer', 'extratos', 'saft' ], array_column( $l, 0 ) );
		self::assertSame( [ 4, '4 documentos em falta', 'Papelaria, Oficina e mais 1' ], array_slice( $l[0], 1 ) );
		self::assertSame( [ 1, '1 movimento por esclarecer', 'Transferência' ], array_slice( $l[1], 1 ) );
		self::assertSame( [ 2, '2 extratos bancários', 'novembro de 2026' ], array_slice( $l[2], 1 ) );
		self::assertSame( [ 2, '2 ficheiros SAF-T', 'outubro de 2026, novembro de 2026' ], array_slice( $l[3], 1 ) );
	}

	public function test_vendas_6_meses(): void {
		$serie = [];
		foreach ( [ '2025-10', '2026-04', '2026-05', '2026-06', '2026-07', '2026-08', '2026-09', '2026-10', '2026-11' ] as $i => $m ) $serie[] = [ 'mes' => $m, 'valor' => 100 + $i ];
		$r = cp_ac_calc_vendas_6_meses( array_reverse( $serie ), '2026-10' );
		self::assertSame( [ '2026-05', '2026-06', '2026-07', '2026-08', '2026-09', '2026-10' ], array_column( $r, 0 ) );
		self::assertSame( 100.0, $r[5][2], 'mesmo mês do ano anterior' );
		self::assertNull( $r[0][2] );
		self::assertSame( [], cp_ac_calc_vendas_6_meses( [], '2026-10' ) );
	}

	public function test_comparacao(): void {
		self::assertSame( '8,1% acima de outubro de 2025', cp_ac_calc_comparacao( 48300, 44700, 'outubro de 2025' ) );
		self::assertSame( '50,0% abaixo de X', cp_ac_calc_comparacao( 50, 100, 'X' ) );
		self::assertSame( 'Igual a X', cp_ac_calc_comparacao( 100, 100, 'X' ) );
		self::assertSame( '', cp_ac_calc_comparacao( 100, null, 'X' ) );
		self::assertSame( '', cp_ac_calc_comparacao( 100, 0, 'X' ) );
	}

	public function test_frase_do_inicio(): void {
		self::assertSame( 'Tem 3 pagamentos e 1 pedido nosso por tratar.', cp_ac_calc_frase_inicio( 3, 1, true ) );
		self::assertSame( 'Tem 1 pagamento por fazer.', cp_ac_calc_frase_inicio( 1, 0, true ) );
		self::assertSame( 'Tem 2 pedidos nossos por tratar.', cp_ac_calc_frase_inicio( 0, 2, true ) );
		self::assertSame( 'Nada por tratar de momento.', cp_ac_calc_frase_inicio( 0, 0, true ) );
		self::assertSame( 'Esta é a sua Área de Cliente.', cp_ac_calc_frase_inicio( 0, 0, false ) );
	}

	public function test_atalhos_so_com_poucas_ferramentas(): void {
		self::assertSame( [ 'documentos', 'mensagens' ], cp_ac_calc_atalhos( [ 'tarefas', 'conta_corrente', 'documentos', 'mensagens' ], [ 'conta_corrente' ] ) );
		self::assertSame( [], cp_ac_calc_atalhos( [ 'pagamentos', 'conta_corrente', 'documentos', 'mensagens', 'saft' ], [] ) );
		self::assertSame( [], cp_ac_calc_atalhos( [ 'tarefas' ], [] ) );
	}

	public function test_recente(): void {
		self::assertTrue( cp_ac_calc_recente( '2026-12-22 10:00:00', '2026-12-22' ) );
		self::assertTrue( cp_ac_calc_recente( '2026-11-07', '2026-12-22' ), '45 dias' );
		self::assertFalse( cp_ac_calc_recente( '2026-11-06', '2026-12-22' ) );
		self::assertFalse( cp_ac_calc_recente( '2026-12-23', '2026-12-22' ) );
		self::assertFalse( cp_ac_calc_recente( '', '2026-12-22' ) );
	}

	public function test_fila_junta_os_pedidos_num_so_item(): void {
		$fila = cp_ac_calc_fila_vistas( [ 'documentos_em_falta', 'extratos', 'saft', 'movimentos_a_esclarecer', 'documentos' ], [ 'extratos' => 2, 'saft' => 1, 'movimentos_a_esclarecer' => 4 ] );
		self::assertCount( 3, $fila );
		self::assertSame( [ 'vistas' => [ 'documentos_em_falta', 'extratos', 'saft' ], 'destino' => 'extratos', 'n' => 3 ], $fila[0] );
		self::assertSame( [ 'movimentos_a_esclarecer', 4 ], [ $fila[1]['destino'], $fila[1]['n'] ] );
		self::assertCount( 1, cp_ac_calc_fila_vistas( [ 'extratos', 'saft' ] ), 'só pedidos: não há fila a mostrar' );
		self::assertCount( 3, cp_ac_calc_fila_vistas( [ 'pagamentos', 'conta_corrente', 'calendario_fiscal' ] ), 'os outros não se juntam' );
	}

	public function test_pedidos_filtro_e_mes(): void {
		$i     = function ( $id, $mes, $estado ) { return [ 'id' => $id, 'mes' => $mes, 'estado' => $estado ]; };
		$itens = [ $i( 'a', '2026-10', 'pendente' ), $i( 'b', '2026-11', 'pendente' ), $i( 'c', '2026-11', 'enviado' ), $i( 'd', '', 'pendente' ), $i( 'e', '2026-09', 'sem_dados' ) ];
		$ids   = function ( $p ) { return array_column( $p['itens'], 'id' ); };
		$p     = cp_ac_calc_pedidos( $itens, 'inventado', '' );
		self::assertSame( [ 'enviar', 3, [ '2026-11', '2026-10' ] ], [ $p['filtro'], $p['por_enviar'], $p['meses'] ] );
		self::assertSame( [ 'b', 'a', 'd' ], $ids( $p ), 'recente primeiro, sem mês no fim' );
		self::assertSame( [ 'c', 'e' ], $ids( cp_ac_calc_pedidos( $itens, 'entregues', '' ) ) );
		self::assertSame( [ 'a' ], $ids( cp_ac_calc_pedidos( $itens, 'enviar', '2026-10' ) ) );
		$p = cp_ac_calc_pedidos( $itens, 'enviar', '2026-09' );
		self::assertSame( [ '', 3 ], [ $p['mes'], count( $p['itens'] ) ], 'mês sem nada no filtro conta como todos' );
	}

	public function test_pagamentos_separa_o_atual_dos_meses_anteriores(): void {
		$g = function ( $id, $data, $extra = [] ) { return $extra + [ 'id' => $id, 'data_limite' => $data, 'montante' => 10 ]; };
		$r = cp_ac_calc_pag_ecra( [
			'2027-01' => [ 'guias' => [] ],
			'2026-12' => [ 'guias' => [ $g( 'sem', '' ), $g( 'fim', '2026-12-31' ), $g( 'passou', '2026-12-15' ), $g( 'paga', '2026-12-15', [ 'cliente_pago_em' => '2026-12-14' ] ) ] ],
			'2026-11' => [ 'guias' => [ $g( 'velha', '2026-11-20' ), $g( 'ainda', '2026-12-28' ) ] ],
			'2026-10' => [ 'guias' => [] ],
		], '2026-12-22' );
		$this->assertSame( [ '2026-12-15', '2026-12-28', '2026-12-31', '9999' ], array_map( 'strval', array_keys( $r['datas'] ) ) );
		$this->assertSame( [ '2026-11', '2026-10' ], array_keys( $r['anteriores'] ) );
		$this->assertSame( [ 'velha' ], array_column( $r['anteriores']['2026-11'], 'id' ) );
		$this->assertSame( [ 'passou' ], array_column( $r['atrasadas'], 'id' ) );
		$this->assertSame( [ '2027-01' ], $r['vazios'] );
		$this->assertEquals( [ '2026-12' => 40, '2026-11' => 20 ], $r['totais'] );
	}

	public function test_conta_corrente_por_mes_mais_recente_primeiro(): void {
		$m = cp_ac_calc_cc_por_mes( [ [ 'data' => '2026-11-02', 'id' => 'a' ], [ 'data' => '', 'id' => 's' ], [ 'data' => '2026-12-01', 'id' => 'b' ], [ 'data' => '2026-11-30', 'id' => 'c' ] ] );
		$this->assertSame( [ '2026-12', '2026-11', '' ], array_keys( $m ) );
		$this->assertSame( [ 'c', 'a' ], array_column( $m['2026-11'], 'id' ) );
	}

	public function test_titulo_de_documento_da_conta_corrente(): void {
		$this->assertSame( 'Fatura FT 1', cp_ac_calc_cc_titulo( [ 'tipo' => 'Fatura', 'documento' => 'FT 1' ] ) );
		$this->assertSame( 'Nota credito NC 2', cp_ac_calc_cc_titulo( [ 'tipo' => 'nota_credito', 'documento' => 'NC 2' ] ) );
		$this->assertSame( 'Fatura 3', cp_ac_calc_cc_titulo( [ 'tipo' => 'fatura', 'documento' => 'Fatura 3' ] ) );
		$this->assertSame( 'Documento', cp_ac_calc_cc_titulo( [] ) );
	}

	public function test_quando(): void {
		$q = function ( $data ) { return cp_ac_calc_quando( $data, '2026-12-22 00:30:00' ); };
		self::assertSame( [ 'agora', 'há 10 min', 'ontem', '', '' ], array_map( $q, [ '2026-12-22 00:30:10', '2026-12-22 00:20:00', '2026-12-21 23:59:00', '2026-12-20 23:59:00', '' ] ) );
		self::assertSame( 'há 2 h', cp_ac_calc_quando( '2026-12-22 09:00:00', '2026-12-22 11:59:00' ) );
	}

	public function test_conversas_respondidas(): void {
		$c     = function ( $id, $x = [] ) { return $x + [ 'id' => $id, 'assunto' => $id, 'criado_em' => '2026-12-01 09:00:00' ]; };
		$dados = [
			1 => [ 'nome' => 'A', 'conversas' => [ $c( 'espera' ), $c( 'velha' ), $c( 'arq', [ 'arquivada' => true ] ) ], 'mensagens' => [ [ 'conversa_id' => 'velha', 'enviado_em' => '2026-12-10 09:00:00' ], [ 'enviado_em' => '2026-12-21 09:00:00' ] ] ],
			2 => [ 'nome' => 'B', 'conversas' => [ $c( 'nova' ), $c( 'vazia' ) ], 'mensagens' => [ [ 'conversa_id' => 'nova', 'enviado_em' => '2026-12-20 09:00:00' ] ] ],
		];
		list( $lista, $total ) = cp_ac_calc_conversas_respondidas( $dados, [ 'espera' ], 2 );
		self::assertSame( [ [ 'nova', 'velha' ], 3 ], [ array_column( $lista, 'id' ), $total ], 'recentes primeiro, com limite, sem as arquivadas nem as à espera' );
		self::assertSame( [ 2, 'B', '2026-12-20 09:00:00' ], [ $lista[0]['empresa_id'], $lista[0]['empresa'], $lista[0]['em'] ] );
	}

	public function test_lembretes_por_empresa(): void {
		$t = function ( $id, $dia, $feito = false ) { return [ 'id' => $id, 'criado_em' => "2026-12-$dia 09:00:00", 'concluido' => $feito ]; };
		$g = cp_ac_calc_lembretes_por_empresa( [ 1 => [ $t( 'a', '01' ), $t( 'b', '05' ) ], 2 => [ $t( 'c', '09', true ) ], 3 => [ $t( 'd', '07' ) ] ] );
		self::assertSame( [ 3, 1 ], array_keys( $g ), 'só empresas com lembretes em aberto' );
		self::assertSame( [ 'b', 'a' ], array_column( $g[1], 'id' ) );
	}

	public function test_aba_da_empresa(): void {
		self::assertSame( 'mensagens', cp_ac_calc_aba_empresa( [ 'empresa_id' => '1' ] ) );
		self::assertSame( 'mensagens', cp_ac_calc_aba_empresa( [ 'conversa_id' => 'x', 'de' => 'lembretes' ] ) );
		foreach ( [ [ 'cp_lembretes' => 'todos' ], [ 'cp_sucesso' => 'tarefa_criada' ], [ 'cp_erro' => 'tarefa_invalida' ], [ 'de' => 'lembretes' ] ] as $get ) {
			self::assertSame( 'lembretes', cp_ac_calc_aba_empresa( $get ) );
		}
	}

	public function test_equipa_saudacao_e_frase(): void {
		self::assertSame( [ 'Boa noite', 'Bom dia', 'Bom dia', 'Boa tarde', 'Boa tarde', 'Boa noite' ], array_map( 'cp_ac_calc_equipa_saudacao', [ 5, 6, 11, 12, 19, 20 ] ) );
		self::assertSame( '7 assuntos por tratar, 3 recibos por emitir.', cp_ac_calc_equipa_frase( 7, 3 ) );
		self::assertSame( '1 assunto por tratar.', cp_ac_calc_equipa_frase( 1, 0 ) );
		self::assertSame( '1 recibo por emitir.', cp_ac_calc_equipa_frase( 0, 1 ) );
		self::assertSame( 'Nada por tratar de momento.', cp_ac_calc_equipa_frase( 0, 0 ) );
	}

	public function test_equipa_em_falta_em_palavras(): void {
		$m = function ( $dt, $dr, $bt = 0, $br = 0 ) { return [ 'doc' => [ $dt, $dr ], 'banco' => [ $bt, $br ] ]; };
		self::assertSame( 'Novembro sem resposta, outubro e setembro incompletos', cp_ac_calc_equipa_em_falta( [ 8 => $m( 3, 3, 1, 1 ), 9 => $m( 4, 2, 1, 1 ), 10 => $m( 4, 2, 2, 1 ), 11 => $m( 2, 0, 2, 1 ), 12 => $m( 0, 0 ) ], [ 1, 0 ] ) );
		self::assertSame( 'Março incompleto', cp_ac_calc_equipa_em_falta( [ 3 => $m( 0, 0, 2, 1 ) ] ) );
		self::assertSame( 'Maio, abril e mais 2 meses sem resposta', cp_ac_calc_equipa_em_falta( [ 2 => $m( 1, 0 ), 3 => $m( 1, 0 ), 4 => $m( 1, 0 ), 5 => $m( 1, 0 ) ] ) );
		self::assertSame( '2 pedidos sem mês por responder', cp_ac_calc_equipa_em_falta( [ 1 => $m( 1, 1 ) ], [ 3, 1 ] ) );
		self::assertSame( '', cp_ac_calc_equipa_em_falta( [ 1 => $m( 1, 1 ), 2 => $m( 0, 0 ) ], [ 1, 1 ] ) );
		self::assertSame( '', cp_ac_calc_equipa_em_falta( [] ) );
	}

	public function test_equipa_etiqueta_do_cliente(): void {
		$e = function ( $meses, $sem_mes = [ 0, 0 ] ) { return cp_ac_calc_equipa_etiqueta( $meses, $sem_mes )[0]; };
		self::assertSame( 'Sem resposta', $e( [ 10 => [ 'doc' => [ 4, 2 ] ], 11 => [ 'doc' => [ 2, 2 ], 'banco' => [ 1, 0 ] ] ] ) );
		self::assertSame( 'Incompleto', $e( [ 10 => [ 'doc' => [ 4, 2 ], 'banco' => [ 1, 1 ] ] ], [ 1, 0 ] ), 'os sem mês não mudam a etiqueta quando há meses em falta' );
		self::assertSame( 'Completo', $e( [ 10 => [ 'doc' => [ 4, 4 ], 'banco' => [ 0, 0 ] ] ], [ 1, 1 ] ) );
		self::assertSame( 'Sem resposta', $e( [ 10 => [ 'doc' => [ 4, 4 ] ] ], [ 2, 0 ] ) );
		self::assertSame( 'Incompleto', $e( [], [ 3, 1 ] ) );
	}

	public function test_equipa_recebimento_para_rever(): void {
		$item = [ 'estado' => 'novo', 'valor' => 246.0, 'pagador' => 'ANA', 'aviso' => '', 'sugestao' => 'verde', 'alocacao' => [ [ 'ext_poc_cab_id' => '9', 'valor' => 246.0 ] ], 'resultado' => null ];
		$f    = [ [ 'ext_poc_cab_id' => '9', 'documento' => 'FT 1', 'por_pagar' => 246.0 ] ];
		self::assertSame( '', cp_ac_calc_equipa_rever( $item, true, $f ), 'pronto' );
		self::assertSame( 'Pagador: ANA', cp_ac_calc_equipa_rever( $item, false, [] ) );
		self::assertSame( 'Já paga', cp_ac_calc_equipa_rever( [ 'estado' => 'erro', 'resultado' => [ 'mensagem' => 'Já paga.' ] ] + $item, true, $f ) );
		self::assertSame( 'Não foi emitido', cp_ac_calc_equipa_rever( [ 'estado' => 'erro' ] + $item, true, $f ) );
		self::assertSame( 'Dois clientes possíveis', cp_ac_calc_equipa_rever( [ 'aviso' => 'Dois clientes possíveis' ] + $item, true, $f ) );
		self::assertSame( 'Escolha pelo menos uma fatura', cp_ac_calc_equipa_rever( [ 'alocacao' => [] ] + $item, true, $f ) );
		self::assertStringContainsString( 'As faturas somam', cp_ac_calc_equipa_rever( [ 'valor' => 300.0 ] + $item, true, $f ), 'alocação incompleta' );
		self::assertNotSame( '', cp_ac_calc_equipa_rever( [ 'sugestao' => 'amarelo' ] + $item, true, $f ) );
	}

	public function test_equipa_conta_por_mes(): void {
		$r = cp_ac_calc_equipa_por_mes( [ [ 'data' => '2026-11-14', 'n' => 1 ], [ 'data' => '', 'n' => 2 ], [ 'data' => '2026-12-02', 'n' => 3 ], [ 'data' => '2026-11-03', 'n' => 4 ] ] );
		self::assertSame( [ '2026-12', '2026-11', '' ], array_map( 'strval', array_keys( $r ) ) );
		self::assertSame( [ 1, 4 ], array_column( $r['2026-11'], 'n' ) );
	}
}
