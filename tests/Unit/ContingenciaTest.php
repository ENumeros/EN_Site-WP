<?php

namespace ContabilidadePro\Tests\Unit;

use Brain\Monkey\Functions;

/**
 * Contingência da ligação Work → site: desligada por omissão, só nas APIs que
 * a Work usa, e nunca por cima do Authorization normal.
 *
 * @covers cp_ac_contingencia_credencial
 * @covers cp_ac_contingencia_aplicar
 * @covers cp_ac_contingencia_ligada
 */
final class ContingenciaTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Functions\when( 'get_option' )->returnArg( 2 );
		self::loadThemeFile( 'inc/area-cliente-contingencia.php' );
	}

	private function pedido( array $extra = [] ) {
		return array_merge( [
			'REQUEST_URI'           => '/wp-json/cp/v1/empresas?a=1',
			'HTTP_X_CP_AUTORIZACAO' => 'Basic ' . base64_encode( 'u:p:com dois pontos' ),
		], $extra );
	}

	public function test_le_a_credencial() {
		$this->assertSame( [ 'u', 'p:com dois pontos' ], cp_ac_contingencia_credencial( $this->pedido() ) );
		$this->assertNotNull( cp_ac_contingencia_credencial( $this->pedido( [ 'REQUEST_URI' => '/wp-json/wp/v2/media' ] ) ) );
	}

	public function test_authorization_normal_ganha() {
		$this->assertNull( cp_ac_contingencia_credencial( $this->pedido( [ 'PHP_AUTH_USER' => 'x', 'PHP_AUTH_PW' => 'y' ] ) ) );
	}

	public function test_fora_das_apis_da_work_nao_se_usa() {
		foreach ( [ '/', '/wp-admin/', '/wp-login.php', '/xmlrpc.php', '/wp-json/outro/v1/x', '/pagina?u=/wp-json/cp/v1/' ] as $uri ) {
			$this->assertNull( cp_ac_contingencia_credencial( $this->pedido( [ 'REQUEST_URI' => $uri ] ) ), $uri );
		}
	}

	public function test_cabecalho_em_falta_ou_invalido() {
		foreach ( [ '', 'Bearer abc', 'Basic ***', 'Basic ' . base64_encode( 'sem separador' ) ] as $valor ) {
			$this->assertNull( cp_ac_contingencia_credencial( $this->pedido( [ 'HTTP_X_CP_AUTORIZACAO' => $valor ] ) ), $valor );
		}
	}

	public function test_so_se_aplica_com_o_interruptor_ligado() {
		$antes   = $_SERVER;
		$_SERVER = $this->pedido();
		cp_ac_contingencia_aplicar();
		$desligada = isset( $_SERVER['PHP_AUTH_USER'] );
		Functions\when( 'get_option' )->justReturn( '1' );
		cp_ac_contingencia_aplicar();
		$ligada  = $_SERVER['PHP_AUTH_USER'] ?? null;
		$_SERVER = $antes;
		$this->assertFalse( $desligada );
		$this->assertSame( 'u', $ligada );
	}
}
