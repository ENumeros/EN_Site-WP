<?php

namespace ContabilidadePro\Tests\Unit;

use Brain\Monkey\Functions;

/**
 * Envios ao cliente (Balancetes da Work → site → email + Backoffice).
 *
 * @covers cp_ac_env_calc_nome_anexo
 * @covers cp_ac_env_calc_anexos
 * @covers cp_ac_env_calc_ja_enviado
 * @covers cp_ac_env_calc_juntar
 * @covers cp_bo_env_calc_lista
 * @covers cp_ac_env_calc_assinatura
 * @covers cp_ac_env_calc_html
 * @covers cp_ac_env_calc_contactos
 */
final class EnviosTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		if ( ! defined( 'ABSPATH' ) ) define( 'ABSPATH', __DIR__ );
		Functions\when( 'remove_accents' )->alias( function ( $t ) {
			return strtr( $t, [ 'ó' => 'o', 'ç' => 'c', 'ã' => 'a', 'é' => 'e', 'í' => 'i' ] );
		} );
		self::loadThemeFile( 'inc/area-cliente-envios.php' );
	}

	public function test_nome_do_anexo_fica_seguro_e_em_pdf(): void {
		self::assertSame( 'Balancete 002 2026-11.pdf', cp_ac_env_calc_nome_anexo( 'Balancete 002 2026-11.pdf' ) );
		self::assertSame( 'DR provisória.pdf', cp_ac_env_calc_nome_anexo( 'DR provisória' ) );
		self::assertSame( 'Pagamentos dezembro 2026 - Beta, Lda (Porto).pdf',
			cp_ac_env_calc_nome_anexo( 'Pagamentos dezembro 2026 - Beta, Lda (Porto).pdf' ) );
		self::assertSame( 'Relatório do mês março 2026 - Ação & Cia.pdf', cp_ac_env_calc_nome_anexo( 'Relatório do mês março 2026 - Ação & Cia' ) );
		self::assertSame( 'etcpasswd.pdf', cp_ac_env_calc_nome_anexo( '../../etc/passwd' ) );
		self::assertSame( 'documento.pdf', cp_ac_env_calc_nome_anexo( '' ) );
	}

	public function test_anexos_so_pdf_e_bem_codificados(): void {
		$pdf = base64_encode( "%PDF-1.7\n..." );
		$r   = cp_ac_env_calc_anexos( [ [ 'nome' => 'Balancete.pdf', 'conteudo' => $pdf ] ] );
		self::assertSame( '', $r['erro'] );
		self::assertSame( 'Balancete.pdf', $r['anexos'][0][0] );
		self::assertSame( "%PDF-1.7\n...", $r['anexos'][0][1] );

		self::assertNotSame( '', cp_ac_env_calc_anexos( [ [ 'nome' => 'x.pdf', 'conteudo' => base64_encode( 'MZ executavel' ) ] ] )['erro'], 'não é PDF' );
		self::assertNotSame( '', cp_ac_env_calc_anexos( [ [ 'nome' => 'x.pdf', 'conteudo' => '%%%' ] ] )['erro'], 'base64 inválido' );
		self::assertNotSame( '', cp_ac_env_calc_anexos( array_fill( 0, 7, [ 'nome' => 'x.pdf', 'conteudo' => $pdf ] ) )['erro'], 'demasiados' );
		self::assertSame( [ 'anexos' => [], 'erro' => '' ], cp_ac_env_calc_anexos( null ), 'sem anexos é válido' );
	}

	public function test_aceita_excel_so_com_nome_xlsx(): void {
		$xlsx = base64_encode( "PK\x03\x04resto" );
		$r    = cp_ac_env_calc_anexos( [ [ 'nome' => 'Pendentes e saldos 002 2026-11.xlsx', 'conteudo' => $xlsx ] ] );
		self::assertSame( '', $r['erro'] );
		self::assertSame( 'Pendentes e saldos 002 2026-11.xlsx', $r['anexos'][0][0] );
		self::assertNotSame( '', cp_ac_env_calc_anexos( [ [ 'nome' => 'coisa.zip', 'conteudo' => $xlsx ] ] )['erro'], 'zip sem nome .xlsx' );
		self::assertSame( 'x.pdf', cp_ac_env_calc_anexos( [ [ 'nome' => 'x.xlsx', 'conteudo' => base64_encode( '%PDF-1.7' ) ] ] )['anexos'][0][0], 'extensão vem do conteúdo' );
		self::assertSame( 'Lista.xlsx', cp_ac_env_calc_nome_anexo( 'Lista.xlsx', 'xlsx' ) );
	}

	public function test_pedido_repetido_nao_volta_a_enviar(): void {
		$envios = [
			[ 'id' => 'env_b', 'work_envio_id' => '12', 'enviados' => [] ],
			[ 'id' => 'env_a', 'work_envio_id' => '12', 'enviados' => [ 'a@x.pt' ] ],
		];
		self::assertSame( 'env_a', cp_ac_env_calc_ja_enviado( $envios, '12' )['id'], 'só conta o que chegou a sair' );
		self::assertNull( cp_ac_env_calc_ja_enviado( $envios, '13' ) );
		self::assertNull( cp_ac_env_calc_ja_enviado( $envios, '' ) );
	}

	public function test_juntar_poe_no_topo_e_corta(): void {
		$r = cp_ac_env_calc_juntar( [ [ 'id' => 1 ], [ 'id' => 2 ] ], [ 'id' => 3 ], 2 );
		self::assertSame( [ 3, 1 ], array_column( $r, 'id' ) );
	}

	public function test_lista_do_backoffice_junta_empresas_por_data(): void {
		$lista = cp_bo_env_calc_lista( [
			7 => [ '002 - Entre Números', [ [ 'id' => 'a', 'enviado_em' => '2026-12-01 10:00:00' ], [ 'id' => 'b', 'enviado_em' => '2026-11-01 10:00:00' ] ] ],
			9 => [ '010 - Outra', [ [ 'id' => 'c', 'enviado_em' => '2026-11-15 09:00:00' ], 'lixo' ] ],
		] );
		self::assertSame( [ 'a', 'c', 'b' ], array_column( $lista, 'id' ) );
		self::assertSame( '010 - Outra', $lista[1]['empresa'] );
		self::assertSame( 9, $lista[1]['empresa_id'] );
	}

	public function test_assinatura_so_png_ou_jpeg(): void {
		self::assertNull( cp_ac_env_calc_assinatura( null ) );
		self::assertNull( cp_ac_env_calc_assinatura( [ 'nome' => 'a.png', 'conteudo' => '' ] ) );
		$png = "\x89PNG\r\n\x1a\n" . 'resto';
		$r   = cp_ac_env_calc_assinatura( [ 'nome' => 'x', 'conteudo' => base64_encode( $png ) ] );
		self::assertSame( '', $r['erro'] );
		self::assertSame( 'image/png', $r['tipo'] );
		self::assertSame( 'Entre Números.png', $r['nome'] );
		self::assertSame( $png, $r['bytes'] );
		$jpg = cp_ac_env_calc_assinatura( [ 'conteudo' => base64_encode( "\xff\xd8\xff\xe0abc" ) ] );
		self::assertSame( 'image/jpeg', $jpg['tipo'] );
		self::assertNotSame( '', cp_ac_env_calc_assinatura( [ 'conteudo' => base64_encode( '<svg onload=x>' ) ] )['erro'] );
		self::assertNotSame( '', cp_ac_env_calc_assinatura( [ 'conteudo' => '%%%' ] )['erro'] );
		$grande = "\x89PNG\r\n\x1a\n" . str_repeat( 'a', CP_AC_ENV_MAX_ASSINATURA );
		self::assertNotSame( '', cp_ac_env_calc_assinatura( [ 'conteudo' => base64_encode( $grande ) ] )['erro'] );
	}

	public function test_html_escapa_o_texto_e_poe_a_imagem_no_fim(): void {
		$html = cp_ac_env_calc_html( "Bom dia,\n<b>Total</b> & resto\nCom os melhores cumprimentos," );
		self::assertStringContainsString( 'Bom dia,<br>', $html );
		self::assertStringContainsString( '&lt;b&gt;Total&lt;/b&gt; &amp; resto', $html );
		self::assertStringNotContainsString( '<b>', $html );
		self::assertStringContainsString( 'src="cid:assinatura@enumeros.pt"', $html );
		self::assertGreaterThan( strpos( $html, 'cumprimentos' ), strpos( $html, 'cid:assinatura@enumeros.pt' ) );
	}

	public function test_contactos_da_ficha_validos_e_sem_repetir(): void {
		self::assertSame( [], cp_ac_env_calc_contactos( null, [] ) );
		self::assertSame( [ 'joao@cliente.pt' ],
			cp_ac_env_calc_contactos( [ ' joao@cliente.pt ', 'nao-e-email', 'Rita@Beta.pt', 'joao@cliente.pt' ], [ 'rita@beta.pt' ] ) );
		$muitos = array_map( function ( $i ) { return "c$i@x.pt"; }, range( 1, 20 ) );
		self::assertCount( CP_AC_ENV_MAX_CONTACTOS, cp_ac_env_calc_contactos( $muitos, [] ) );
	}
}
