<?php

namespace ContabilidadePro\Tests\Unit;

use Brain\Monkey\Functions;

/**
 * @covers cp_ac_calc_pc_menu
 * @covers cp_ac_calc_por_mes
 * @covers cp_ac_calc_respostas_prontas
 * @covers cp_ac_calc_grelha_ano
 * @covers cp_ac_calc_recibos_por_mes
 * @covers cp_ac_vista_documentos_em_falta
 * @covers cp_ac_pendente_gravar_resposta
 * @covers cp_ac_pedidos_itens
 * @covers cp_ac_movel_pedido
 */
final class AreaClientePcTest extends TestCase {

	private $metas = [];

	protected function setUp(): void {
		parent::setUp();
		foreach ( [ 'area-cliente', 'area-cliente-calendario', 'area-cliente-documentos', 'area-cliente-vistas', 'area-cliente-movel', 'area-cliente-movel-ecras', 'area-cliente-pc' ] as $f ) {
			self::loadThemeFile( "inc/$f.php" );
		}
		Functions\when( 'cp_ac_empresa_ativa' )->justReturn( 5 );
		Functions\when( 'cp_ac_exigir_ferramenta' )->justReturn( null );
		Functions\when( 'get_post_meta' )->alias( fn( $id, $chave ) => $this->metas[ $chave ] ?? '' );
		Functions\when( 'update_post_meta' )->alias( function ( $id, $chave, $valor ) { $this->metas[ $chave ] = $valor; return true; } );
		Functions\when( 'wp_cache_delete' )->justReturn( true );
		Functions\when( 'current_time' )->justReturn( '2026-12-30 10:00:00' );
		$GLOBALS['wpdb'] = new class() {
			public $pedidos = [];
			public function prepare( $sql, ...$a ) { return $sql; }
			public function get_var( $sql ) { $this->pedidos[] = $sql; return 1; }
		};
	}

	protected function tearDown(): void {
		unset( $GLOBALS['wpdb'] );
		$_POST = $_GET = $_FILES = [];
		parent::tearDown();
	}

	public function test_menu_primeiro_o_que_pede_acao_e_soma_extratos_com_saft(): void {
		self::assertSame(
			[
				[ 'tratar', [ [ [ 'documentos_em_falta' ], 4 ], [ [ 'extratos', 'saft' ], 3 ] ] ],
				[ 'pagar', [ [ [ 'pagamentos' ], 0 ] ] ],
			],
			cp_ac_calc_pc_menu( [ 'tarefas', 'pagamentos', 'saft', 'extratos', 'documentos_em_falta' ], [ 'documentos_em_falta' => 4, 'extratos' => 2, 'saft' => 1 ] )
		);
		self::assertSame( [ [ 'tratar', [ [ [ 'saft' ], 0 ] ] ] ], cp_ac_calc_pc_menu( [ 'saft', 'mensagens' ] ) );
		self::assertSame( [], cp_ac_calc_pc_menu( [] ) );
	}

	public function test_documentos_por_mes(): void {
		$g = cp_ac_calc_por_mes( [
			[ 'id' => '1', 'mes' => '2026-09', 'data' => '' ],
			[ 'id' => '2', 'mes' => '2026-10', 'data' => '2026-10-20' ],
			[ 'id' => '3', 'mes' => '2026-10', 'data' => '2026-10-02' ],
			[ 'id' => '4' ],
			[ 'id' => '5', 'mes' => '2026-09', 'data' => '2026-09-01' ],
		] );
		self::assertSame( [ '2026-10', '2026-09', '' ], array_keys( $g ) );
		self::assertSame( [ '3', '2' ], array_column( $g['2026-10'], 'id' ) );
		self::assertSame( [ '5', '1' ], array_column( $g['2026-09'], 'id' ) );
	}

	public function test_respostas_prontas_conforme_o_sinal(): void {
		self::assertContains( 'Despesa pessoal', cp_ac_calc_respostas_prontas( -10.0 ) );
		self::assertNotContains( 'Despesa pessoal', cp_ac_calc_respostas_prontas( 10.0 ) );
	}

	public function test_grelha_do_ano(): void {
		$g = cp_ac_calc_grelha_ano( [
			[ 'linha' => 'BPI', 'mes' => '2026-03', 'estado' => 'recebido' ],
			[ 'linha' => 'BPI', 'mes' => '2025-04', 'estado' => 'pendente' ],
			[ 'linha' => 'SAF-T', 'mes' => '2026-12', 'estado' => 'pendente' ],
		], 2026 );
		self::assertSame( [ 'BPI', 'SAF-T' ], array_keys( $g ) );
		self::assertSame( 'recebido', $g['BPI'][3]['estado'] );
		self::assertNull( $g['BPI'][4] );
		self::assertSame( 'pendente', $g['SAF-T'][12]['estado'] );
	}

	public function test_recibos_por_mes(): void {
		$r = cp_ac_calc_recibos_por_mes( [
			[ 'ano' => 2026, 'mes' => 9, 'nome_emp' => 'Rui' ],
			[ 'ano' => 2026, 'mes' => 10, 'nome_emp' => 'Rui' ],
			[ 'ano' => 2026, 'mes' => 10, 'nome_emp' => 'ana' ],
		] );
		self::assertSame( [ '2026-10', '2026-09' ], array_keys( $r ) );
		self::assertSame( [ 'ana', 'Rui' ], array_column( $r['2026-10'], 'nome_emp' ) );
	}

	public function test_vista_documentos_em_falta(): void {
		$this->metas = [
			'_cp_pendentes_documentos'          => [
				[ 'id' => '1', 'titulo' => 'Fatura setembro', 'mes' => '2026-09' ],
				[ 'id' => '2', 'titulo' => 'Fatura outubro', 'mes' => '2026-10' ],
				[ 'id' => '4', 'titulo' => 'Fatura respondida', 'mes' => '2026-10' ],
			],
			'_cp_pendentes_documentos_tratados' => [ [ 'id' => '3', 'titulo' => 'Tratada agosto', 'mes' => '2026-08', 'estado' => 'tratado' ] ],
			'_cp_pendentes_respostas'           => [ [ 'item_id' => '4', 'tipo' => 'documento', 'motivo' => 'sem_fatura' ] ],
		];
		foreach ( [ 'esc_url', 'esc_attr', 'esc_html', 'admin_url', 'wp_convert_hr_to_bytes' ] as $fn ) Functions\when( $fn )->returnArg( 1 );
		foreach ( [ 'wp_create_nonce', 'get_the_title', 'date_i18n' ] as $fn ) Functions\when( $fn )->justReturn( 'x' );
		Functions\when( 'cp_ac_envio_limites' )->justReturn( [ 'ficheiro' => 1, 'pedido' => 1 ] );
		Functions\when( 'number_format_i18n' )->alias( fn( $v, $c = 0 ) => number_format( $v, $c, ',', '' ) );
		Functions\when( '_n' )->alias( fn( $um, $varios, $n ) => 1 === $n ? $um : $varios );
		Functions\when( 'cp_ac_vista_url' )->justReturn( '/x' );
		Functions\when( 'add_query_arg' )->alias( fn( $k, $v, $u ) => "$u&$k=$v" );

		$html = $this->vista();
		self::assertStringContainsString( 'Fatura outubro', $html );
		self::assertLessThan( strpos( $html, 'Fatura setembro' ), strpos( $html, 'Fatura outubro' ) );
		self::assertStringNotContainsString( 'Fatura respondida', $html );
		self::assertStringNotContainsString( 'data-acp-motivo', $html, 'Sem a Work saber dos motivos não se oferecem.' );

		$this->metas['_cp_pendentes_aceita_motivos'] = 1;
		self::assertStringContainsString( 'data-acp-motivo="sem_fatura"', $this->vista() );

		$_GET = [ 'filtro' => 'tratados' ];
		$html = $this->vista();
		self::assertStringContainsString( 'Tratada agosto', $html );
		self::assertStringContainsString( 'Não tenho esta fatura', $html );
		self::assertStringNotContainsString( 'Fatura outubro', $html );
	}

	private function vista(): string {
		ob_start();
		cp_ac_vista_documentos_em_falta();
		return ob_get_clean();
	}

	public function test_motivos_no_telemovel(): void {
		$this->metas = [
			'_cp_pendentes_documentos' => [ [ 'id' => '1', 'titulo' => 'Por enviar' ], [ 'id' => '2', 'titulo' => 'Respondida' ] ],
			'_cp_pendentes_respostas'  => [ [ 'item_id' => '2', 'tipo' => 'documento', 'motivo' => 'pessoal' ] ],
		];
		foreach ( [ 'esc_url', 'esc_attr', 'esc_html', 'admin_url' ] as $fn ) Functions\when( $fn )->returnArg( 1 );
		Functions\when( 'cp_ac_envio_limites' )->justReturn( [ 'ficheiro' => 1, 'pedido' => 1 ] );
		Functions\when( 'wp_nonce_field' )->justReturn( '' );
		Functions\when( 'size_format' )->justReturn( '1 MB' );
		Functions\when( 'wp_json_encode' )->alias( 'json_encode' );
		$html = function ( $item, $com_motivos ) { ob_start(); cp_ac_movel_pedido( $item, $com_motivos ); return ob_get_clean(); };

		list( $falta, $respondida ) = cp_ac_pedidos_itens( 5, [ 'documentos_em_falta' ] );
		self::assertSame( 3, substr_count( $html( $falta, true ), 'name="motivo"' ) );
		self::assertStringNotContainsString( 'name="motivo"', $html( $falta, false ), 'Sem a Work saber dos motivos não se oferecem.' );
		self::assertStringNotContainsString( 'name="motivo"', $html( [ 'tipo' => 'extrato' ] + $falta, true ) );
		self::assertStringContainsString( 'É uma despesa pessoal', $html( $respondida, true ) );
		self::assertStringContainsString( 'Respondido', $html( $respondida, true ) );
	}

	public function test_motivo_so_em_documentos_e_com_a_work_a_saber(): void {
		foreach ( [ 'wp_unslash', 'sanitize_text_field', 'sanitize_textarea_field', 'sanitize_key' ] as $fn ) Functions\when( $fn )->returnArg( 1 );
		Functions\when( 'wp_list_pluck' )->alias( 'array_column' );
		$this->metas = [
			'_cp_pendentes_documentos'  => [ [ 'id' => '1', 'titulo' => 'F' ] ],
			'_cp_pendentes_movimentos'  => [ [ 'id' => '9', 'data' => '', 'descricao' => 'x', 'valor' => 1, 'pergunta' => '' ] ],
			'_cp_pendentes_respostas'   => [ [ 'item_id' => '1', 'tipo' => 'documento' ], [ 'item_id' => '7', 'tipo' => 'documento' ] ],
		];
		$_POST = [ 'tipo' => 'documento', 'item_id' => '1', 'motivo' => 'sem_fatura' ];
		self::assertSame( 'pendente_invalido', cp_ac_pendente_gravar_resposta( 5 ) );

		$this->metas['_cp_pendentes_aceita_motivos'] = 1;
		self::assertSame( '', cp_ac_pendente_gravar_resposta( 5 ) );
		$r = $this->metas['_cp_pendentes_respostas'];
		self::assertSame( [ '7', '1' ], array_column( $r, 'item_id' ), 'Substitui a anterior e não perde as outras.' );
		self::assertSame( [ 'sem_fatura', 'enviado' ], [ $r[1]['motivo'], $r[1]['estado'] ] );

		$_POST['motivo'] = 'outro';
		self::assertSame( 'pendente_invalido', cp_ac_pendente_gravar_resposta( 5 ) );
		$_POST = [ 'tipo' => 'movimento', 'item_id' => '9', 'motivo' => 'pessoal' ];
		self::assertSame( 'pendente_invalido', cp_ac_pendente_gravar_resposta( 5 ) );
		$_POST = [ 'tipo' => 'movimento', 'item_id' => '9', 'texto' => '' ];
		self::assertSame( 'resposta_vazia', cp_ac_pendente_gravar_resposta( 5 ) );
		$_POST = [ 'tipo' => 'documento', 'item_id' => '99', 'texto' => 'x' ];
		self::assertSame( 'pendente_invalido', cp_ac_pendente_gravar_resposta( 5 ) );
	}
}
