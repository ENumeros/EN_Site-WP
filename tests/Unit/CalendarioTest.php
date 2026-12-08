<?php

namespace ContabilidadePro\Tests\Unit;

/**
 * @covers cp_ac_cal_normalizar_prazos
 * @covers cp_ac_cal_por_mes
 * @covers cp_ac_cal_proximo
 * @covers cp_ac_cal_dias_ate
 * @covers cp_ac_cal_texto_dias
 * @covers cp_ac_cal_dia
 */
final class CalendarioTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		self::loadThemeFile( 'inc/area-cliente-calendario.php' );
	}

	public function test_normalizar_valida_e_ordena_por_data(): void {
		$p = cp_ac_cal_normalizar_prazos( [
			[ 'id' => '9', 'data' => '2027-01-20', 'titulo' => 'IVA Mensal – Pagamento', 'referente' => 'novembro de 2026', 'natureza' => 'pagamento' ],
			[ 'id' => '3', 'data' => '2026-12-10', 'titulo' => 'Retenções na Fonte', 'natureza' => 'ambos' ],
			[ 'id' => '4', 'data' => '10/12/2026', 'titulo' => 'data inválida' ],
			[ 'data' => '2026-12-11', 'titulo' => 'sem id' ],
			[ 'id' => '5', 'data' => '2026-12-12' ],
			'lixo',
		] );
		self::assertSame( [ '3', '9' ], array_column( $p, 'id' ) );
		self::assertSame( 'ambos', $p[0]['natureza'] );
		self::assertSame( '', $p[0]['referente'] );
		self::assertSame( 'novembro de 2026', $p[1]['referente'] );
	}

	public function test_por_mes_e_proximo(): void {
		$p = cp_ac_cal_normalizar_prazos( [
			[ 'id' => '1', 'data' => '2026-12-10', 'titulo' => 'A' ],
			[ 'id' => '2', 'data' => '2026-12-20', 'titulo' => 'B' ],
			[ 'id' => '3', 'data' => '2027-01-15', 'titulo' => 'C' ],
		] );
		self::assertSame( [ '2026-12', '2027-01' ], array_keys( cp_ac_cal_por_mes( $p ) ) );
		self::assertSame( 'B', cp_ac_cal_proximo( $p, '2026-12-11' )['titulo'] );
		self::assertSame( 'A', cp_ac_cal_proximo( $p, '2026-12-10' )['titulo'] );
		self::assertNull( cp_ac_cal_proximo( $p, '2027-01-16' ) );
		self::assertNull( cp_ac_cal_proximo( [], '2026-12-01' ) );
	}

	public function test_dias_e_texto(): void {
		self::assertSame( 0, cp_ac_cal_dias_ate( '2026-12-07', '2026-12-07' ) );
		self::assertSame( 25, cp_ac_cal_dias_ate( '2027-01-01', '2026-12-07' ) );
		self::assertSame( -2, cp_ac_cal_dias_ate( '2026-12-05', '2026-12-07' ) );
		self::assertSame( 'Hoje', cp_ac_cal_texto_dias( 0 ) );
		self::assertSame( 'Amanhã', cp_ac_cal_texto_dias( 1 ) );
		self::assertSame( 'Daqui a 5 dias', cp_ac_cal_texto_dias( 5 ) );
		self::assertSame( 'Passou', cp_ac_cal_texto_dias( -1 ) );
		self::assertSame( '07/12 · segunda', cp_ac_cal_dia( '2026-12-07' ) );
	}
}
