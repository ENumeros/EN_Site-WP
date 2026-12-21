<?php

namespace ContabilidadePro\Tests\Unit;

/**
 * SEO dos artigos do blog (inc/seo.php).
 *
 * @covers cp_seo_calc_faq
 * @covers cp_seo_calc_resumo
 * @covers cp_seo_calc_tem_marca
 */
final class SeoTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		self::loadThemeFile( 'inc/seo.php' );
	}

	public function test_faq_no_formato_da_work(): void {
		$html = "<p>Introdução.</p>\n<h2>O que muda</h2>\n<p>Texto.</p>\n"
			. "<h2>Perguntas frequentes</h2>\n"
			. "<p><strong>Quanto é o salário mínimo em 2027?</strong><br>São 920 &euro; por mês.</p>\n"
			. "<p><strong>Aplica-se aos part-time?</strong><br>Sim, na proporção<br>das horas.</p>\n"
			. "<h2>Conclusão</h2>\n<p><strong>Nota:</strong><br>Isto já não é FAQ.</p>";
		self::assertSame( [
			[ 'pergunta' => 'Quanto é o salário mínimo em 2027?', 'resposta' => 'São 920 € por mês.' ],
			[ 'pergunta' => 'Aplica-se aos part-time?', 'resposta' => 'Sim, na proporção das horas.' ],
		], cp_seo_calc_faq( $html ) );
	}

	public function test_faq_com_resposta_no_paragrafo_seguinte_e_br_xhtml(): void {
		$html = '<h2 class="x">Perguntas Frequentes:</h2><p><strong>A?</strong></p><p>Resposta A.</p>'
			. '<p><b>B?</b><br />Resposta <em>B</em>.</p><p>Parágrafo solto.</p>';
		self::assertSame( [
			[ 'pergunta' => 'A?', 'resposta' => 'Resposta A.' ],
			[ 'pergunta' => 'B?', 'resposta' => 'Resposta B.' ],
		], cp_seo_calc_faq( $html ) );
	}

	public function test_sem_secao_de_perguntas_nao_ha_faq(): void {
		self::assertSame( [], cp_seo_calc_faq( '<p><strong>Pergunta?</strong><br>Resposta</p>' ) );
		self::assertSame( [], cp_seo_calc_faq( '<h3>Perguntas frequentes</h3><p><strong>P?</strong><br>R</p>' ) );
		self::assertSame( [], cp_seo_calc_faq( '' ) );
	}

	public function test_resumo_numa_linha_e_cortado_numa_palavra(): void {
		self::assertSame( 'Um texto com quebra.', cp_seo_calc_resumo( "<p>Um texto<br>com\n quebra.</p>" ) );
		$longo = str_repeat( 'palavra ', 40 );
		$r     = cp_seo_calc_resumo( $longo );
		self::assertLessThanOrEqual( 160, mb_strlen( $r ) );
		self::assertStringEndsWith( 'palavra…', $r );
	}

	public function test_titulo_com_marca(): void {
		self::assertTrue( cp_seo_calc_tem_marca( 'Salário mínimo 2027 | Entre Números' ) );
		self::assertTrue( cp_seo_calc_tem_marca( 'entre numeros explica' ) );
		self::assertFalse( cp_seo_calc_tem_marca( 'Salário mínimo 2027: o que muda' ) );
	}
}
