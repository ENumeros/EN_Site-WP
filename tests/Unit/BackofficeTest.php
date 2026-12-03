<?php

namespace ContabilidadePro\Tests\Unit;

use Brain\Monkey\Functions;

/**
 * @covers cp_backoffice_utilizador_tem_acesso
 * @covers cp_backoffice_registar_evento
 * @covers cp_backoffice_listar_eventos
 * @covers cp_bo_calc_empresa_pre_visualizacao
 * @covers cp_bo_calc_ferramentas_ativas_clientes
 */
final class BackofficeTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		self::loadThemeFile( 'inc/area-cliente-backoffice.php' );
		self::loadThemeFile( 'inc/area-cliente-backoffice-resumo.php' );
		Functions\when( 'wp_generate_uuid4' )->justReturn( 'uuid-novo' );
	}

	public function test_administrador_tem_acesso_sem_precisar_do_papel_novo(): void {
		Functions\when( 'user_can' )->alias( function ( $user_id, $capacidade ) {
			return 'manage_options' === $capacidade;
		} );

		self::assertTrue( cp_backoffice_utilizador_tem_acesso( 1 ) );
	}

	public function test_utilizador_com_papel_equipa_tem_acesso(): void {
		Functions\when( 'user_can' )->alias( function ( $user_id, $capacidade ) {
			return 'cp_backoffice' === $capacidade;
		} );

		self::assertTrue( cp_backoffice_utilizador_tem_acesso( 2 ) );
	}

	public function test_cliente_normal_nao_tem_acesso(): void {
		Functions\when( 'user_can' )->justReturn( false );

		self::assertFalse( cp_backoffice_utilizador_tem_acesso( 3 ) );
	}

	public function test_registar_evento_poe_o_mais_recente_primeiro(): void {
		Functions\when( 'get_option' )->justReturn( [
			[ 'titulo' => 'Antigo', 'corpo' => '', 'url' => '', 'empresa_id' => 0, 'criado_em' => '2024-01-01' ],
		] );
		Functions\when( 'current_time' )->justReturn( '2024-02-02' );

		Functions\expect( 'update_option' )
			->once()
			->withArgs( function ( $chave, $eventos ) {
				return 'cp_eventos_staff' === $chave
					&& 'Novo' === $eventos[0]['titulo']
					&& 'Antigo' === $eventos[1]['titulo'];
			} );

		cp_backoffice_registar_evento( 'Novo', 'corpo', 'https://exemplo.test', 5 );
	}

	// Os 100 tratados mais recentes ficam; o novo (por tratar) nunca é cortado.
	public function test_registar_evento_corta_a_100(): void {
		$existentes = [];
		for ( $i = 0; $i < 100; $i++ ) {
			$existentes[] = [ 'titulo' => "Evento $i", 'corpo' => '', 'url' => '', 'empresa_id' => 0, 'criado_em' => '2024-01-01' ];
		}
		Functions\when( 'get_option' )->justReturn( $existentes );
		Functions\when( 'current_time' )->justReturn( '2024-02-02' );

		Functions\expect( 'update_option' )
			->once()
			->withArgs( function ( $chave, $eventos ) {
				return 101 === count( $eventos ) && '' === $eventos[0]['tratado_em'] && 'uuid-novo' === $eventos[0]['id'];
			} );

		cp_backoffice_registar_evento( 'Novo', 'corpo', 'https://exemplo.test' );
	}

	public function test_listar_eventos_respeita_o_limite(): void {
		Functions\when( 'get_option' )->justReturn( [
			[ 'titulo' => '1' ], [ 'titulo' => '2' ], [ 'titulo' => '3' ],
		] );

		self::assertCount( 2, cp_backoffice_listar_eventos( 2 ) );
		self::assertCount( 3, cp_backoffice_listar_eventos( 0 ) );
	}

	public function test_pre_visualizacao_so_para_a_equipa_e_empresa_valida(): void {
		self::assertSame( 7, cp_bo_calc_empresa_pre_visualizacao( true, '7', [ 7 ] ) );
		self::assertSame( 0, cp_bo_calc_empresa_pre_visualizacao( false, 7, [ 7 ] ), 'cliente nunca entra em pré-visualização' );
		self::assertSame( 0, cp_bo_calc_empresa_pre_visualizacao( true, 8, [ 7 ] ), 'empresa inexistente/apagada' );
		self::assertSame( 0, cp_bo_calc_empresa_pre_visualizacao( true, 0, [ 0 ] ) );
	}

	public function test_ferramentas_ativas_para_pelo_menos_um_utilizador(): void {
		$empresa = [ 'documentos', 'pagamentos', 'saft' ];
		self::assertSame( [], cp_bo_calc_ferramentas_ativas_clientes( $empresa, [] ), 'sem utilizadores-cliente nada está ativo' );
		self::assertSame( $empresa, cp_bo_calc_ferramentas_ativas_clientes( $empresa, [ [ 'saft' ], null ] ), 'quem herda vê tudo' );
		self::assertSame( [ 'documentos', 'saft' ], cp_bo_calc_ferramentas_ativas_clientes( $empresa, [ [ 'saft' ], [ 'documentos', 'extratos' ] ] ), 'união, só dentro da matriz da empresa' );
		self::assertSame( [], cp_bo_calc_ferramentas_ativas_clientes( [], [ null, [ 'saft' ] ] ), 'empresa sem ferramentas' );
	}
}
