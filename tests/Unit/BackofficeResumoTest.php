<?php

namespace ContabilidadePro\Tests\Unit;

use Brain\Monkey\Functions;

/**
 * @covers cp_bo_calc_tipo_evento
 * @covers cp_bo_calc_conversas_por_responder
 * @covers cp_bo_calc_pedidos_por_responder
 */
final class BackofficeResumoTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Functions\when( 'wp_list_pluck' )->alias( function ( $lista, $campo ) {
			return array_map( function ( $item ) use ( $campo ) {
				return isset( $item[ $campo ] ) ? $item[ $campo ] : null;
			}, $lista );
		} );
		self::loadThemeFile( 'inc/area-cliente-backoffice-resumo.php' );
	}

	private static function evento( $empresa_id, $tipo, $criado_em, $tratado = '' ): array {
		return [ 'empresa_id' => $empresa_id, 'tipo' => $tipo, 'criado_em' => $criado_em, 'url' => "u-$empresa_id-$tipo-$criado_em", 'tratado_em' => $tratado, 'tratado_por' => 0 ];
	}

	public function test_eventos_antigos_sem_campo_contam_como_tratados(): void {
		self::assertFalse( cp_bo_calc_evento_por_tratar( [ 'titulo' => 'antigo' ] ) );
		self::assertTrue( cp_bo_calc_evento_por_tratar( self::evento( 1, 'mensagens', '2026-12-03 10:00:00' ) ) );
		self::assertFalse( cp_bo_calc_evento_por_tratar( self::evento( 1, 'mensagens', '2026-12-03 10:00:00', '2026-12-03 11:00:00' ) ) );
	}

	public function test_aparar_nunca_corta_os_por_tratar(): void {
		$eventos = [];
		for ( $i = 0; $i < 5; $i++ ) $eventos[] = self::evento( 1, 'mensagens', "t$i", 'x' );
		$eventos[] = self::evento( 1, 'mensagens', 'por-tratar' );
		$aparados  = cp_bo_calc_aparar_eventos( $eventos, 2 );
		self::assertSame( [ 't0', 't1', 'por-tratar' ], array_column( $aparados, 'criado_em' ) );
	}

	public function test_marcar_tratados_so_mexe_na_empresa_e_tipo_pedidos(): void {
		$eventos = [
			self::evento( 1, 'mensagens', 'a' ),
			self::evento( 1, 'documentos', 'b' ),
			self::evento( 2, 'mensagens', 'c' ),
			self::evento( 1, 'mensagens', 'd', 'antes' ),
		];
		list( $depois, $n ) = cp_bo_calc_marcar_tratados( $eventos, 1, 'mensagens', 7, 'agora' );
		self::assertSame( 1, $n );
		self::assertSame( [ 'agora', '', '', 'antes' ], array_column( $depois, 'tratado_em' ) );
		self::assertSame( 7, $depois[0]['tratado_por'] );

		list( $depois, $n ) = cp_bo_calc_marcar_tratados( $eventos, 1, '', 7, 'agora' );
		self::assertSame( 2, $n );
	}

	public function test_estado_do_quadrado_igual_ao_da_work(): void {
		self::assertSame( 'cinzento', cp_bo_calc_estado_pendente( 0, 0 ) );
		self::assertSame( 'vermelho', cp_bo_calc_estado_pendente( 3, 0 ) );
		self::assertSame( 'amarelo', cp_bo_calc_estado_pendente( 3, 1 ) );
		self::assertSame( 'verde', cp_bo_calc_estado_pendente( 3, 3 ) );
	}

	public function test_matriz_junta_por_tratar_e_pendentes_por_cliente(): void {
		$vazio = [ 'meses' => [], 'sem_mes' => [ 0, 0 ] ];
		$meses = [
			1 => $vazio,
			3 => [ 'meses' => [ 11 => [ 'doc' => [ 2, 1 ], 'banco' => [ 0, 0 ] ] ], 'sem_mes' => [ 0, 0 ] ],
		];
		$nomes   = [ 0 => 'Sem cliente', 1 => '001 · Alfa', 2 => '002 · Beta', 3 => '003 · Gama' ];
		$eventos = [
			self::evento( 2, 'documentos', '2026-12-03 12:00:00' ),
			self::evento( 2, 'documentos', '2026-12-03 09:00:00' ),
			self::evento( 2, 'mensagens', '2026-12-03 10:00:00' ),
			self::evento( 0, 'recebimentos', '2026-12-03 08:00:00' ),
			self::evento( 1, 'mensagens', '2026-12-02 08:00:00', 'tratado' ),
		];
		$linhas = cp_bo_calc_matriz( $eventos, $meses, $nomes );

		// Mais por tratar primeiro; depois pelo nome (código).
		// Os recebimentos não entram (têm linha própria no Resumo).
		self::assertSame( [ '002 · Beta', '001 · Alfa', '003 · Gama' ], array_column( $linhas, 'nome' ) );
		self::assertSame( 3, $linhas[0]['n'] );
		self::assertSame( [ 'n' => 2, 'url' => 'u-2-documentos-2026-12-03 12:00:00' ], $linhas[0]['por_tratar']['documentos'] );
		self::assertSame( '2026-12-03 09:00:00', $linhas[0]['desde'] );
		self::assertFalse( $linhas[0]['tem_pedidos'] );
		self::assertSame( [], $linhas[1]['por_tratar'] );
		self::assertFalse( $linhas[1]['tem_pedidos'] );
		self::assertTrue( $linhas[2]['tem_pedidos'] );
		self::assertSame( [ 2, 1 ], $linhas[2]['meses'][11]['doc'] );
	}

	public function test_normalizar_matriz_so_empresas_do_site_e_12_meses(): void {
		$linhas = [
			[ 'work_id' => '5', 'meses' => [ '11' => [ 'doc' => [ 3, 1 ], 'banco' => [ '2', '2' ] ] ], 'sem_mes' => [ 1, 0 ] ],
			[ 'work_id' => '99', 'meses' => [] ],
			'lixo',
		];
		$saida = cp_bo_calc_normalizar_matriz( $linhas, [ '5' => 50 ] );
		self::assertSame( [ 50 ], array_keys( $saida ) );
		self::assertCount( 12, $saida[50]['meses'] );
		self::assertSame( [ 'doc' => [ 3, 1 ], 'banco' => [ 2, 2 ] ], $saida[50]['meses'][11] );
		self::assertSame( [ 'doc' => [ 0, 0 ], 'banco' => [ 0, 0 ] ], $saida[50]['meses'][1] );
		self::assertSame( [ 1, 0 ], $saida[50]['sem_mes'] );
	}

	public function test_tipo_guardado_tem_prioridade(): void {
		self::assertSame( 'mensagens', cp_bo_calc_tipo_evento( [ 'tipo' => 'mensagens', 'titulo' => 'Novo documento' ] ) );
	}

	public function test_tipo_dos_eventos_antigos_vem_do_titulo(): void {
		self::assertSame( 'documentos', cp_bo_calc_tipo_evento( [ 'titulo' => 'Novo documento de cliente' ] ) );
		self::assertSame( 'mensagens', cp_bo_calc_tipo_evento( [ 'titulo' => 'Nova mensagem de cliente — IVA' ] ) );
		self::assertSame( 'lembretes', cp_bo_calc_tipo_evento( [ 'titulo' => 'Lembrete concluído pelo cliente' ] ) );
		self::assertSame( 'pendentes', cp_bo_calc_tipo_evento( [ 'titulo' => 'Nova resposta de cliente' ] ) );
		self::assertSame( 'outros', cp_bo_calc_tipo_evento( [ 'titulo' => 'Outra coisa' ] ) );
	}

	public function test_conversa_so_espera_se_a_ultima_mensagem_e_do_cliente(): void {
		$conversas = [
			[ 'id' => 'a', 'assunto' => 'IVA' ],
			[ 'id' => 'b', 'assunto' => 'Salários' ],
			[ 'id' => 'c', 'assunto' => 'Arquivada', 'arquivada' => true ],
			[ 'id' => 'd', 'assunto' => 'Vazia' ],
		];
		$mensagens = [
			[ 'conversa_id' => 'a', 'autor_tipo' => 'equipa', 'enviado_em' => '2026-11-10 10:00:00' ],
			[ 'conversa_id' => 'a', 'autor_tipo' => 'cliente', 'enviado_em' => '2026-11-10 11:00:00' ],
			[ 'conversa_id' => 'b', 'autor_tipo' => 'cliente', 'enviado_em' => '2026-11-09 09:00:00' ],
			[ 'conversa_id' => 'b', 'autor_tipo' => 'equipa', 'enviado_em' => '2026-11-09 12:00:00' ],
			[ 'conversa_id' => 'c', 'autor_tipo' => 'cliente', 'enviado_em' => '2026-11-08 09:00:00' ],
		];

		$espera = cp_bo_calc_conversas_por_responder( $conversas, $mensagens );

		self::assertSame( [ 'a' ], array_column( $espera, 'id' ) );
		self::assertSame( '2026-11-10 11:00:00', $espera[0]['em'] );
	}

	public function test_pedidos_por_responder_ignoram_os_ja_respondidos(): void {
		$documentos = [
			[ 'id' => 'd1', 'pedido_em' => '2026-11-05' ],
			[ 'id' => 'd2', 'pedido_em' => '2026-11-01' ],
			[ 'id' => 'd3', 'pedido_em' => '' ],
		];
		$movimentos = [ [ 'id' => 'm1' ], [ 'id' => 'm2' ] ];
		$respostas  = [ [ 'item_id' => 'd2' ], [ 'item_id' => 'm1' ] ];

		$r = cp_bo_calc_pedidos_por_responder( $documentos, $movimentos, $respostas );

		self::assertSame( 2, $r['documentos'] );
		self::assertSame( 1, $r['movimentos'] );
		self::assertSame( '2026-11-05', $r['desde'] );
	}
}
