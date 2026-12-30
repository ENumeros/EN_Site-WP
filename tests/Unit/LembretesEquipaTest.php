<?php

namespace ContabilidadePro\Tests\Unit;

use Brain\Monkey\Functions;

/**
 * @covers cp_lembretes_equipa_calc_juntar
 * @covers cp_lembretes_equipa_calc_a_avisar
 * @covers cp_lembretes_equipa_calc_proximo
 * @covers cp_lembretes_equipa_calc_abertos
 * @covers cp_lembretes_equipa_rest_sincronizar
 */
final class LembretesEquipaTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		// Os verdadeiros primeiro: um stub não pode chegar antes do ficheiro.
		self::loadThemeFile( 'inc/area-cliente-push.php' );
		self::loadThemeFile( 'inc/area-cliente-backoffice.php' );
		self::loadThemeFile( 'inc/area-cliente-lembretes-equipa.php' );
	}

	private static function novo( string $chave, int $quando ): array {
		return [ 'chave' => $chave, 'titulo' => 'T', 'texto' => '', 'link' => '', 'quando' => $quando ];
	}

	public function test_juntar_mantem_feito_e_avisado_e_tira_o_que_nao_vem(): void {
		$a = cp_lembretes_equipa_calc_juntar( [], 'redes', [ self::novo( 'a', 100 ), self::novo( 'b', 200 ) ] );
		$a['redes|a']['avisado']  = 101;
		$a['redes|a']['feito_em'] = 102;
		$a['outra|x'] = array_merge( self::novo( 'x', 5 ), [ 'origem' => 'outra', 'avisado' => 0, 'feito_em' => 0, 'feito_por' => 0 ] );

		$b = cp_lembretes_equipa_calc_juntar( $a, 'redes', [ self::novo( 'a', 100 ) ] );

		self::assertSame( [ 'outra|x', 'redes|a' ], array_keys( $b ) );
		self::assertSame( [ 101, 102 ], [ $b['redes|a']['avisado'], $b['redes|a']['feito_em'] ] );
	}

	public function test_hora_nova_volta_a_avisar(): void {
		$a = cp_lembretes_equipa_calc_juntar( [], 'redes', [ self::novo( 'a', 100 ) ] );
		$a['redes|a']['avisado'] = 101;
		$b = cp_lembretes_equipa_calc_juntar( $a, 'redes', [ self::novo( 'a', 900 ) ] );
		self::assertSame( 0, $b['redes|a']['avisado'] );
	}

	public function test_avisa_so_o_que_chegou_a_hora_e_nao_e_velho(): void {
		$agora = 1000000;
		$l = cp_lembretes_equipa_calc_juntar( [], 'redes', [
			self::novo( 'agora', $agora ), self::novo( 'depois', $agora + 60 ), self::novo( 'velho', $agora - CP_LEMBRETE_EQUIPA_ATRASO - 1 ),
			self::novo( 'feito', $agora - 5 ), self::novo( 'avisado', $agora - 5 ), self::novo( 'mais_tarde', $agora + 90 ),
		] );
		$l['redes|feito']['feito_em']  = 1;
		$l['redes|avisado']['avisado'] = 1;
		self::assertSame( [ 'redes|agora' ], cp_lembretes_equipa_calc_a_avisar( $l, $agora ) );
		self::assertSame( $agora + 60, cp_lembretes_equipa_calc_proximo( $l, $agora ) );
		self::assertSame( 0, cp_lembretes_equipa_calc_proximo( [], $agora ) );
		self::assertSame( [ 'redes|velho', 'redes|avisado', 'redes|agora', 'redes|depois', 'redes|mais_tarde' ], array_keys( cp_lembretes_equipa_calc_abertos( $l ) ) );
	}

	public function test_pedido_da_work_grava_avisa_uma_vez_e_devolve_o_estado(): void {
		$opcao = [];
		$envios = [];
		$agendado = [];
		Functions\when( 'get_option' )->alias( function ( $n, $d = false ) use ( &$opcao ) { return $opcao[ $n ] ?? $d; } );
		Functions\when( 'update_option' )->alias( function ( $n, $v ) use ( &$opcao ) { $opcao[ $n ] = $v; return true; } );
		Functions\when( 'wp_clear_scheduled_hook' )->alias( function () use ( &$agendado ) { $agendado = []; } );
		Functions\when( 'wp_schedule_single_event' )->alias( function ( $t ) use ( &$agendado ) { $agendado[] = $t; } );
		Functions\when( 'esc_url_raw' )->returnArg( 1 );
		Functions\when( 'rest_ensure_response' )->returnArg( 1 );
		Functions\when( 'wp_json_encode' )->alias( 'json_encode' );
		Functions\when( 'home_url' )->justReturn( 'https://site/backoffice/' );
		Functions\when( 'add_query_arg' )->justReturn( 'https://site/backoffice/?vista=empresa' );
		Functions\when( 'get_users' )->justReturn( [ (object) [ 'ID' => 1 ], (object) [ 'ID' => 2 ] ] );
		Functions\when( 'cp_backoffice_utilizador_tem_acesso' )->alias( function ( $id ) { return 1 === $id; } );
		Functions\when( 'cp_push_subscricoes_utilizador' )->justReturn( [ [ 'endpoint' => 'tel' ] ] );
		Functions\when( 'cp_push_enviar_subscricao' )->alias( function ( $u, $s, $p, $urgencia ) use ( &$envios ) { $envios[] = [ $u, json_decode( $p, true )['titulo'], $urgencia ]; return true; } );

		$futuro = time() + 600;
		$pedido = new class( $futuro ) {
			private $f;
			public function __construct( $f ) { $this->f = $f; }
			public function get_param( $n ) {
				return 'origem' === $n ? 'redes' : [ [ 'chave' => 'story-1', 'titulo' => 'Agora', 'quando' => time() - 5 ], [ 'chave' => 'story-2', 'titulo' => 'Depois', 'quando' => $this->f ] ];
			}
		};
		$r = cp_lembretes_equipa_rest_sincronizar( $pedido );
		self::assertSame( [ [ 1, 'Agora', 'high' ] ], $envios, 'só a equipa, só o que chegou à hora' );
		self::assertSame( [ $futuro ], $agendado );
		self::assertSame( 1, $r['dispositivos'] );
		self::assertGreaterThan( 0, $r['lembretes'][0]['avisado'] );

		$opcao['cp_lembretes_equipa']['redes|story-1']['feito_em'] = 77;
		$r = cp_lembretes_equipa_rest_sincronizar( $pedido );
		self::assertCount( 1, $envios, 'não repete' );
		self::assertSame( 77, $r['lembretes'][0]['feito_em'] );
	}
}
