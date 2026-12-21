<?php

namespace ContabilidadePro\Tests\Unit;

/**
 * Blog do site público (inc/blog.php).
 *
 * @covers cp_blog_calc_minutos_leitura
 * @covers cp_blog_calc_mostrar_atualizado
 */
final class BlogTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		self::loadThemeFile( 'inc/blog.php' );
	}

	public function test_minutos_de_leitura_arredondam_para_cima_e_nunca_zero(): void {
		self::assertSame( 1, cp_blog_calc_minutos_leitura( '' ) );
		self::assertSame( 1, cp_blog_calc_minutos_leitura( '<p>Curto.</p>' ) );
		self::assertSame( 1, cp_blog_calc_minutos_leitura( str_repeat( 'palavra ', 200 ) ) );
		self::assertSame( 2, cp_blog_calc_minutos_leitura( str_repeat( 'palavra ', 201 ) ) );
	}

	public function test_minutos_de_leitura_ignoram_html_e_entidades(): void {
		$html = '<h2>Título</h2>' . str_repeat( '<p><strong>Uma</strong>&nbsp;frase<br>curta.</p>', 100 );
		// 1 + 100 × 3 palavras = 301 → 2 min
		self::assertSame( 2, cp_blog_calc_minutos_leitura( $html ) );
	}

	public function test_atualizado_so_quando_muda_de_dia(): void {
		self::assertFalse( cp_blog_calc_mostrar_atualizado( '2026-12-28', '2026-12-28' ) );
		self::assertTrue( cp_blog_calc_mostrar_atualizado( '2026-12-28', '2027-01-03' ) );
		self::assertFalse( cp_blog_calc_mostrar_atualizado( '2026-12-28', '2026-12-27' ) );
	}
}
