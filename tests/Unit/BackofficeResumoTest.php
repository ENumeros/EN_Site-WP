<?php

namespace ContabilidadePro\Tests\Unit;

use Brain\Monkey\Functions;

/**
 * @covers cp_bo_calc_tipo_evento
 * @covers cp_bo_calc_conversas_por_responder
 * @covers cp_bo_calc_pedidos_por_responder
 * @covers cp_bo_calc_visita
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

	public function test_matriz_junta_novidades_e_situacao_por_cliente(): void {
		$colunas  = [ 'mensagens', 'documentos', 'pendentes', 'recebimentos', 'outros' ];
		$situacao = [
			1 => [ 'nome' => 'Alfa', 'mensagens' => 1, 'documentos' => 0, 'pendentes' => 0 ],
			2 => [ 'nome' => 'Beta', 'mensagens' => 0, 'documentos' => 0, 'pendentes' => 0 ],
			3 => [ 'nome' => 'Gama', 'mensagens' => 0, 'documentos' => 2, 'pendentes' => 1 ],
		];
		$eventos = [
			self::evento( 2, 'documentos', '2026-12-03 12:00:00' ),
			self::evento( 2, 'documentos', '2026-12-03 09:00:00' ),
			self::evento( 1, 'mensagens', '2026-12-03 11:00:00' ),
			self::evento( 0, 'recebimentos', '2026-12-03 08:00:00' ),
			self::evento( 1, 'mensagens', '2026-12-02 08:00:00', 'tratado' ),
			self::evento( 1, 'coisa_nova', '2026-12-03 07:00:00' ),
		];
		$linhas = cp_bo_calc_matriz( $eventos, $situacao, [ 0 => 'Sem cliente' ], $colunas );

		// Beta (2 novas) e Alfa (2 novas, mas com algo à espera) antes; Gama
		// só aparece pela situação; Beta sem situação só aparece pelas novas.
		self::assertSame( [ 'Alfa', 'Beta', 'Sem cliente', 'Gama' ], array_column( $linhas, 'nome' ) );
		self::assertSame( [ 'novas' => 2, 'espera' => 0, 'url' => 'u-2-documentos-2026-12-03 12:00:00' ], $linhas[1]['celulas']['documentos'] );
		self::assertSame( '2026-12-03 09:00:00', $linhas[1]['desde'] );
		self::assertSame( 1, $linhas[0]['celulas']['mensagens']['novas'] );
		self::assertSame( 1, $linhas[0]['celulas']['outros']['novas'] );
		self::assertSame( 3, $linhas[3]['espera'] );

		self::assertSame( [ 'mensagens', 'documentos', 'pendentes', 'recebimentos', 'outros' ], cp_bo_calc_colunas_usadas( $linhas, $colunas ) );
		self::assertSame( [ 'documentos', 'pendentes' ], cp_bo_calc_colunas_usadas( [ $linhas[3] ], $colunas ) );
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

	public function test_primeira_visita_nao_marca_nada_como_novo(): void {
		list( $guardar, $desde ) = cp_bo_calc_visita( '', 1000 );
		self::assertSame( 1000, $desde );
		self::assertSame( [ 'anterior' => 1000, 'atual' => 1000 ], $guardar );
	}

	public function test_recarregar_dentro_da_janela_mantem_o_novo(): void {
		list( $guardar, $desde ) = cp_bo_calc_visita( [ 'anterior' => 500, 'atual' => 1000 ], 1000 + 60 );
		self::assertSame( 500, $desde );
		self::assertSame( 500, $guardar['anterior'] );
	}

	public function test_voltar_depois_da_janela_avanca_a_visita(): void {
		list( $guardar, $desde ) = cp_bo_calc_visita( [ 'anterior' => 500, 'atual' => 1000 ], 1000 + CP_BO_JANELA_VISITA + 1 );
		self::assertSame( 1000, $desde );
		self::assertSame( [ 'anterior' => 1000, 'atual' => 1000 + CP_BO_JANELA_VISITA + 1 ], $guardar );
	}
}
