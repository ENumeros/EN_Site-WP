<?php

namespace ContabilidadePro\Tests\Unit;

use Brain\Monkey\Functions;

/**
 * @covers cp_push_base64url_encode
 * @covers cp_push_base64url_decode
 * @covers cp_push_guardar_subscricao
 * @covers cp_push_remover_subscricao
 * @covers cp_push_calc_subscricoes_sem_equipa
 * @covers cp_push_calc_resumo_entrega
 * @covers cp_push_calc_endpoint_do_utilizador
 * @covers cp_push_calc_resumo_equipa
 * @covers cp_push_calc_eventos_por_avisar
 * @covers cp_push_calc_ids_avisados
 * @covers cp_push_der_para_raw_ecdsa
 * @covers cp_push_hkdf_expand
 * @covers cp_pwa_calc_screenshots
 *
 * A entrega real de uma notificação (cifra aes128gcm + pedido HTTP ao
 * serviço de push do browser) depende de criptografia e de um endpoint
 * real — não é testável aqui. Ver tests/README.md.
 */
final class PushTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		self::loadThemeFile( 'inc/area-cliente-push.php' );
	}

	public function test_base64url_faz_round_trip_em_vários_tamanhos(): void {
		foreach ( [ '', 'a', 'ab', 'abc', random_bytes( 65 ) ] as $original ) {
			$codificado = cp_push_base64url_encode( $original );
			self::assertStringNotContainsString( '+', $codificado );
			self::assertStringNotContainsString( '/', $codificado );
			self::assertStringNotContainsString( '=', $codificado );
			self::assertSame( $original, cp_push_base64url_decode( $codificado ) );
		}
	}

	public function test_guardar_subscricao_rejeita_dados_incompletos(): void {
		self::assertFalse( cp_push_guardar_subscricao( 1, [ 'endpoint' => 'https://exemplo.test/x' ] ) );
	}

	public function test_guardar_subscricao_substitui_a_anterior_com_o_mesmo_endpoint(): void {
		$existente = [ 'endpoint' => 'https://exemplo.test/mesmo', 'keys' => [ 'p256dh' => 'antigo', 'auth' => 'antigo' ], 'criada_em' => '2024-01-01' ];
		Functions\when( 'get_user_meta' )->justReturn( [ $existente ] );
		Functions\when( 'current_time' )->justReturn( '2024-02-02' );

		Functions\expect( 'update_user_meta' )
			->once()
			->withArgs( function ( $user_id, $chave, $subscricoes ) {
				return 1 === $user_id
					&& 'cp_push_subscricoes' === $chave
					&& 1 === count( $subscricoes )
					&& 'novo' === $subscricoes[0]['keys']['p256dh'];
			} );

		cp_push_guardar_subscricao( 1, [ 'endpoint' => 'https://exemplo.test/mesmo', 'keys' => [ 'p256dh' => 'novo', 'auth' => 'novo' ] ] );
	}

	public function test_remover_subscricao_tira_só_a_do_endpoint_indicado(): void {
		Functions\when( 'get_user_meta' )->justReturn( [
			[ 'endpoint' => 'https://exemplo.test/a', 'keys' => [ 'p256dh' => '1', 'auth' => '1' ] ],
			[ 'endpoint' => 'https://exemplo.test/b', 'keys' => [ 'p256dh' => '2', 'auth' => '2' ] ],
		] );

		Functions\expect( 'update_user_meta' )
			->once()
			->withArgs( function ( $user_id, $chave, $subscricoes ) {
				return 1 === count( $subscricoes ) && 'https://exemplo.test/b' === $subscricoes[0]['endpoint'];
			} );

		cp_push_remover_subscricao( 1, 'https://exemplo.test/a' );
	}

	public function test_subscricoes_de_cliente_sem_os_browsers_da_equipa(): void {
		$subscricoes = [
			[ 'endpoint' => 'https://exemplo.test/telemovel-cliente' ],
			[ 'endpoint' => 'https://exemplo.test/pc-equipa' ],
			[ 'keys' => [] ],
		];
		$ficam = cp_push_calc_subscricoes_sem_equipa( $subscricoes, [ 'https://exemplo.test/pc-equipa' ] );
		self::assertSame( [ 'https://exemplo.test/telemovel-cliente', null ], array_map( function ( $s ) { return $s['endpoint'] ?? null; }, $ficam ) );
		self::assertSame( $subscricoes, cp_push_calc_subscricoes_sem_equipa( $subscricoes, [] ) );
	}

	public function test_resumo_de_entrega_conta_utilizadores_e_aparelhos(): void {
		self::assertSame( [ 'utilizadores' => 0, 'recebido_por' => 0, 'dispositivos' => 0 ], cp_push_calc_resumo_entrega( [] ) );
		self::assertSame( [ 'utilizadores' => 3, 'recebido_por' => 2, 'dispositivos' => 3 ], cp_push_calc_resumo_entrega( [ 2, 0, 1 ] ) );
	}

	public function test_endpoint_do_utilizador_só_se_estiver_nas_suas_subscricoes(): void {
		$subscricoes = [ [ 'endpoint' => 'https://exemplo.test/a' ], [ 'keys' => [] ] ];
		self::assertTrue( cp_push_calc_endpoint_do_utilizador( $subscricoes, 'https://exemplo.test/a' ) );
		self::assertFalse( cp_push_calc_endpoint_do_utilizador( $subscricoes, 'https://exemplo.test/b' ) );
		self::assertFalse( cp_push_calc_endpoint_do_utilizador( $subscricoes, '' ) );
		self::assertFalse( cp_push_calc_endpoint_do_utilizador( [], 'https://exemplo.test/a' ) );
	}

	public function test_aviso_em_bloco_da_equipa_junta_por_cliente(): void {
		self::loadThemeFile( 'inc/area-cliente-backoffice-resumo.php' );
		$rotulos = [ 'mensagens' => 'Mensagens', 'documentos' => 'Documentos', 'recebimentos' => 'Recebimentos' ];
		$nomes   = [ 0 => 'Sem cliente', 1 => 'Alfa', 2 => 'Beta' ];
		self::assertNull( cp_push_calc_resumo_equipa( [], $nomes, $rotulos ) );

		$aviso = cp_push_calc_resumo_equipa( [
			[ 'empresa_id' => 2, 'tipo' => 'documentos' ],
			[ 'empresa_id' => 1, 'tipo' => 'mensagens' ],
			[ 'empresa_id' => 1, 'tipo' => 'mensagens' ],
			[ 'empresa_id' => 1, 'tipo' => 'documentos' ],
		], $nomes, $rotulos );
		self::assertSame( '4 novidades em 2 clientes', $aviso['titulo'] );
		self::assertSame( 'Alfa: mensagens (2), documentos (1) · Beta: documentos (1)', $aviso['corpo'] );

		$muitos = [];
		foreach ( [ 1, 2, 3, 4, 5 ] as $id ) $muitos[] = [ 'empresa_id' => $id, 'tipo' => 'mensagens' ];
		$aviso = cp_push_calc_resumo_equipa( $muitos, [ 1 => 'A', 2 => 'B', 3 => 'C', 4 => 'D', 5 => 'E' ], $rotulos );
		self::assertSame( '5 novidades em 5 clientes', $aviso['titulo'] );
		self::assertStringEndsWith( ' · e mais 2', $aviso['corpo'] );

		$um = cp_push_calc_resumo_equipa( [ [ 'empresa_id' => 0, 'tipo' => 'recebimentos' ] ], $nomes, $rotulos );
		self::assertSame( '1 novidade em 1 cliente', $um['titulo'] );
		self::assertSame( 'Sem cliente: recebimentos (1)', $um['corpo'] );
	}

	public function test_aviso_em_bloco_nao_perde_novidades_do_mesmo_segundo(): void {
		self::loadThemeFile( 'inc/area-cliente-backoffice-resumo.php' );
		$ev = function ( $id, $tratado = '' ) {
			return [ 'id' => $id, 'tipo' => 'recebimentos', 'empresa_id' => 0, 'criado_em' => '2026-12-04 08:00:01', 'tratado_em' => $tratado ];
		};
		// Três recebimentos no mesmo segundo: o aviso imediato levou o "a".
		$feed = [ $ev( 'c' ), $ev( 'b' ), $ev( 'a' ), $ev( 'x', '2026-12-04 09:00:00' ) ];
		$avisados = cp_push_calc_ids_avisados( $feed, [ $ev( 'a' ) ], [ 'velho-fora-do-feed' ] );
		self::assertSame( [ 'a' ], $avisados );
		self::assertSame( [ 'c', 'b' ], array_column( cp_push_calc_eventos_por_avisar( $feed, $avisados ), 'id' ) );
		// Os tratados entretanto e os sem id (antigos) não avisam.
		self::assertSame( [], cp_push_calc_eventos_por_avisar( [ $ev( 'x', '2026-12-04 09:00:00' ), [ 'tipo' => 'x', 'tratado_em' => '' ] ], [] ) );
	}

	public function test_der_para_raw_ecdsa_remove_padding_de_sinal_e_repoe_zeros_a_esquerda(): void {
		// r "real" tem só 16 bytes (os outros 16 são zero à esquerda, que o
		// DER omite por serem desnecessários) — a função tem de os repor.
		$r_real = '';
		for ( $i = 1; $i <= 16; $i++ ) $r_real .= chr( $i );
		$r_der = "\x02" . chr( strlen( $r_real ) ) . $r_real; // sem 0x00 — primeiro byte (0x01) já é < 0x80.

		// s "real" tem 32 bytes e começa com um byte ≥ 0x80 — o DER tem de
		// o prefixar com 0x00 para não ser lido como negativo; a função
		// tem de remover esse 0x00.
		$s_real = chr( 0x80 ) . str_repeat( chr( 0xAA ), 31 );
		$s_der  = "\x02" . chr( 1 + strlen( $s_real ) ) . "\x00" . $s_real;

		$conteudo = $r_der . $s_der;
		$der      = "\x30" . chr( strlen( $conteudo ) ) . $conteudo;

		$raw = cp_push_der_para_raw_ecdsa( $der, 32 );

		self::assertSame( 64, strlen( $raw ) );
		self::assertSame( str_repeat( "\x00", 16 ) . $r_real, substr( $raw, 0, 32 ) );
		self::assertSame( $s_real, substr( $raw, 32, 32 ) );
	}

	public function test_hkdf_expand_devolve_sempre_um_prefixo_do_mesmo_valor(): void {
		$prk  = random_bytes( 32 );
		$info = 'Content-Encoding: aes128gcm' . "\x00";

		$curto  = cp_push_hkdf_expand( $prk, $info, 12 );
		$longo  = cp_push_hkdf_expand( $prk, $info, 32 );

		self::assertSame( 12, strlen( $curto ) );
		self::assertSame( 32, strlen( $longo ) );
		self::assertSame( $curto, substr( $longo, 0, 12 ) );
	}

	public function test_hkdf_extract_usa_o_salt_como_chave_hmac(): void {
		$salt = random_bytes( 16 );
		$ikm  = random_bytes( 32 );

		self::assertSame( hash_hmac( 'sha256', $ikm, $salt, true ), cp_push_hkdf_extract( $salt, $ikm ) );
	}

	public function test_screenshots_do_manifesto_sao_lidas_do_nome_e_do_ficheiro(): void {
		$pasta = sys_get_temp_dir() . '/cp-pwa-' . uniqid();
		mkdir( $pasta );
		// PNG 1x1 válido: getimagesize lê as dimensões do cabeçalho.
		$png = base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=' );
		foreach ( [ 'telemovel-2.png', 'telemovel-1.png', 'computador-1.png', 'outro.png' ] as $nome ) {
			file_put_contents( $pasta . '/' . $nome, $png );
		}
		file_put_contents( $pasta . '/telemovel-3.png', 'não é imagem' );

		$saida = cp_pwa_calc_screenshots( glob( $pasta . '/*.png' ), 'https://exemplo.test/pwa/' );

		array_map( 'unlink', glob( $pasta . '/*' ) );
		rmdir( $pasta );

		self::assertSame(
			[ 'https://exemplo.test/pwa/computador-1.png', 'https://exemplo.test/pwa/telemovel-1.png', 'https://exemplo.test/pwa/telemovel-2.png' ],
			array_column( $saida, 'src' )
		);
		self::assertSame( [ 'wide', 'narrow', 'narrow' ], array_column( $saida, 'form_factor' ) );
		self::assertSame( '1x1', $saida[0]['sizes'] );
	}

	public function test_screenshots_usam_o_rotulo_dado(): void {
		$pasta = sys_get_temp_dir() . '/cp-pwa-' . uniqid();
		mkdir( $pasta );
		file_put_contents( $pasta . '/telemovel-1.png', base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=' ) );

		$saida = cp_pwa_calc_screenshots( glob( $pasta . '/*.png' ), 'https://exemplo.test/pwa/equipa/', 'Backoffice Entre Números' );

		array_map( 'unlink', glob( $pasta . '/*' ) );
		rmdir( $pasta );

		self::assertSame( 'Backoffice Entre Números', $saida[0]['label'] );
		self::assertSame( 'https://exemplo.test/pwa/equipa/telemovel-1.png', $saida[0]['src'] );
	}

	public function test_screenshots_sem_ficheiros_da_lista_vazia(): void {
		self::assertSame( [], cp_pwa_calc_screenshots( [], 'https://exemplo.test/pwa/' ) );
	}
}
