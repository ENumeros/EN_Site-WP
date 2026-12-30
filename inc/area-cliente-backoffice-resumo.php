<?php
/**
 * Backoffice — Resumo da Área de Cliente (SITE-009).
 *
 * Página inicial do Backoffice para a equipa: o que os clientes fizeram no
 * site e o que está à nossa espera. Só lê dados que já vivem no WordPress
 * (documentos, conversas, pendentes, lembretes, feed de eventos, contas) —
 * as tarefas internas ficam na Work e nunca entram aqui.
 *
 * As funções `cp_bo_calc_*` recebem arrays e não tocam no WordPress, para
 * poderem ser testadas sem base de dados (tests/Unit/BackofficeResumoTest.php).
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// Contas sem entrar há mais do que isto contam como inativas.
const CP_BO_DIAS_INATIVO = 30;

// ─── Cálculos puros ─────────────────────────────────────────────────────────

// Tipo de um evento do feed: o guardado (eventos novos) ou, nos antigos, o
// deduzido do título — os títulos são os de cp_push_notificar_equipa().
function cp_bo_calc_tipo_evento( array $evento ) {
	if ( ! empty( $evento['tipo'] ) ) return $evento['tipo'];
	$titulo = isset( $evento['titulo'] ) ? (string) $evento['titulo'] : '';
	if ( false !== stripos( $titulo, 'documento' ) ) return 'documentos';
	if ( false !== stripos( $titulo, 'mensagem' ) ) return 'mensagens';
	if ( false !== stripos( $titulo, 'lembrete' ) ) return 'lembretes';
	if ( false !== stripos( $titulo, 'resposta' ) || false !== stripos( $titulo, 'pendente' ) ) return 'pendentes';
	return 'outros';
}

// Conversas ativas cuja última mensagem é do cliente — estão à nossa espera.
// $conversas: as de cp_ac_conversas_raw(); $mensagens: as de cp_ac_mensagens().
function cp_bo_calc_conversas_por_responder( array $conversas, array $mensagens ) {
	$ultima = [];
	foreach ( $mensagens as $mensagem ) {
		if ( empty( $mensagem['conversa_id'] ) ) continue;
		$id = $mensagem['conversa_id'];
		if ( ! isset( $ultima[ $id ] ) || strcmp( $mensagem['enviado_em'], $ultima[ $id ]['enviado_em'] ) >= 0 ) {
			$ultima[ $id ] = $mensagem;
		}
	}
	$resultado = [];
	foreach ( $conversas as $conversa ) {
		if ( ! empty( $conversa['arquivada'] ) || ! isset( $ultima[ $conversa['id'] ] ) ) continue;
		if ( 'cliente' !== $ultima[ $conversa['id'] ]['autor_tipo'] ) continue;
		$resultado[] = [
			'id'      => $conversa['id'],
			'assunto' => $conversa['assunto'],
			'em'      => $ultima[ $conversa['id'] ]['enviado_em'],
		];
	}
	usort( $resultado, function ( $a, $b ) { return strcmp( $a['em'], $b['em'] ); } );
	return $resultado;
}

// O que pedimos ao cliente e ele ainda não respondeu: documentos em falta e
// movimentos a esclarecer sem resposta guardada. 'desde' = o pedido mais
// antigo com data conhecida (os movimentos não trazem data de pedido).
function cp_bo_calc_pedidos_por_responder( array $documentos, array $movimentos, array $respostas ) {
	$respondidos = array_flip( array_map( 'strval', wp_list_pluck( $respostas, 'item_id' ) ) );
	$docs = array_values( array_filter( $documentos, function ( $d ) use ( $respondidos ) {
		return ! isset( $respondidos[ (string) $d['id'] ] );
	} ) );
	$movs = array_values( array_filter( $movimentos, function ( $m ) use ( $respondidos ) {
		return ! isset( $respondidos[ (string) $m['id'] ] );
	} ) );
	$datas = array_filter( wp_list_pluck( $docs, 'pedido_em' ) );
	sort( $datas );
	return [
		'documentos' => count( $docs ),
		'movimentos' => count( $movs ),
		'desde'      => $datas ? reset( $datas ) : '',
	];
}

// ─── Novidades por tratar e matriz (2026-12-03) ─────────────────────────────

// Colunas da matriz, pela ordem em que aparecem: tipo do evento => rótulo.
function cp_bo_colunas_matriz() {
	return [
		'mensagens'     => __( 'Mensagens', 'contabilidade-pro' ),
		'documentos'    => __( 'Documentos', 'contabilidade-pro' ),
		'pendentes'     => __( 'Pendentes', 'contabilidade-pro' ),
		'lembretes'     => __( 'Lembretes', 'contabilidade-pro' ),
		'pagamentos'    => __( 'Pagamentos', 'contabilidade-pro' ),
		'pedir_faturas' => __( 'Faturas', 'contabilidade-pro' ),
		'colaboradores' => __( 'Colaboradores', 'contabilidade-pro' ),
		'recebimentos'  => __( 'Recebimentos', 'contabilidade-pro' ),
		'outros'        => __( 'Outros', 'contabilidade-pro' ),
	];
}

// Tipos de evento que não entram na matriz (nem na do site, nem na da Work):
// os recebimentos têm a sua própria linha "Recibos por emitir" no Resumo.
function cp_bo_calc_fora_da_matriz( array $evento ) {
	return 'recebimentos' === cp_bo_calc_tipo_evento( $evento );
}

// Por tratar = tem o campo 'tratado_em' e está vazio. Os eventos anteriores
// a 2026-12-03 não o têm e contam como tratados (não reaparecem).
function cp_bo_calc_evento_por_tratar( array $evento ) {
	return array_key_exists( 'tratado_em', $evento ) && '' === (string) $evento['tratado_em'];
}

// Os por tratar ficam todos; dos tratados, só até completar $max.
function cp_bo_calc_aparar_eventos( array $eventos, $max = 100 ) {
	$saida    = [];
	$tratados = 0;
	foreach ( $eventos as $evento ) {
		if ( cp_bo_calc_evento_por_tratar( $evento ) ) {
			$saida[] = $evento;
		} elseif ( $tratados < $max ) {
			$saida[] = $evento;
			$tratados++;
		}
	}
	return $saida;
}

// Devolve [ eventos, quantos mudaram ]. $tipo '' = todos os tipos.
function cp_bo_calc_marcar_tratados( array $eventos, $empresa_id, $tipo, $user_id, $quando ) {
	$n = 0;
	foreach ( $eventos as &$evento ) {
		if ( ! cp_bo_calc_evento_por_tratar( $evento ) ) continue;
		if ( (int) ( $evento['empresa_id'] ?? 0 ) !== (int) $empresa_id ) continue;
		if ( '' !== $tipo && cp_bo_calc_tipo_evento( $evento ) !== $tipo ) continue;
		$evento['tratado_em']  = $quando;
		$evento['tratado_por'] = (int) $user_id;
		$n++;
	}
	unset( $evento );
	return [ $eventos, $n ];
}

// Cor de um quadrado da matriz (a mesma regra da Work,
// estado_matriz_pendentes): cinzento / vermelho / amarelo / verde.
function cp_bo_calc_estado_pendente( $total, $respondidos ) {
	$total = (int) $total;
	if ( ! $total ) return 'cinzento';
	if ( (int) $respondidos >= $total ) return 'verde';
	return (int) $respondidos ? 'amarelo' : 'vermelho';
}

// Linhas da matriz partilhada com a Work (2026-12-03): uma por cliente, com
// o que está por tratar (por área) e os 12 meses de pendentes D/B que a Work
// envia (POST /cp/v1/matriz). $meses: [ empresa_id => [ 'meses' => [ m =>
// [ 'doc' => [t, r], 'banco' => [t, r] ] ], 'sem_mes' => [t, r] ] ];
// $nomes: [ empresa_id => "código · nome" ] (0 = sem cliente). Ordem: mais
// por tratar primeiro, depois o nome (que começa pelo código, como na Work).
function cp_bo_calc_matriz( array $eventos, array $meses, array $nomes ) {
	$linhas = [];
	$linha  = function ( $id ) use ( &$linhas, $meses, $nomes ) {
		if ( ! isset( $linhas[ $id ] ) ) {
			$m   = $meses[ $id ] ?? null;
			$tem = false;
			if ( $m ) {
				foreach ( (array) ( $m['meses'] ?? [] ) as $cel ) {
					if ( ! empty( $cel['doc'][0] ) || ! empty( $cel['banco'][0] ) ) $tem = true;
				}
				if ( ! empty( $m['sem_mes'][0] ) ) $tem = true;
			}
			$linhas[ $id ] = [
				'empresa_id'  => (int) $id,
				'nome'        => $nomes[ $id ] ?? '',
				'por_tratar'  => [],
				'n'           => 0,
				'desde'       => '',
				'meses'       => $m ? (array) ( $m['meses'] ?? [] ) : [],
				'sem_mes'     => $m ? (array) ( $m['sem_mes'] ?? [ 0, 0 ] ) : [ 0, 0 ],
				'tem_pedidos' => $tem,
			];
		}
		return $id;
	};
	foreach ( array_keys( $meses ) as $id ) $linha( $id );
	foreach ( $eventos as $evento ) {
		if ( ! cp_bo_calc_evento_por_tratar( $evento ) || cp_bo_calc_fora_da_matriz( $evento ) ) continue;
		$tipo = cp_bo_calc_tipo_evento( $evento );
		$id   = $linha( (int) ( $evento['empresa_id'] ?? 0 ) );
		// Os eventos vêm do mais recente: o link é o da última.
		if ( ! isset( $linhas[ $id ]['por_tratar'][ $tipo ] ) ) {
			$linhas[ $id ]['por_tratar'][ $tipo ] = [ 'n' => 0, 'url' => (string) ( $evento['url'] ?? '' ) ];
		}
		$linhas[ $id ]['por_tratar'][ $tipo ]['n']++;
		$linhas[ $id ]['n']++;
		if ( ! $linhas[ $id ]['desde'] || $evento['criado_em'] < $linhas[ $id ]['desde'] ) $linhas[ $id ]['desde'] = $evento['criado_em'];
	}
	$linhas = array_values( $linhas );
	usort( $linhas, function ( $a, $b ) {
		return [ $b['n'], $a['nome'] ] <=> [ $a['n'], $b['nome'] ];
	} );
	return $linhas;
}

// Normaliza as linhas que a Work envia em POST /cp/v1/matriz: só as das
// empresas que existem no site ($mapa: work_id => empresa_id), meses 1..12
// e contagens [total, respondidos] inteiras.
function cp_bo_calc_normalizar_matriz( array $linhas, array $mapa ) {
	$par = function ( $v ) {
		$v = is_array( $v ) ? array_values( $v ) : [];
		return [ max( 0, (int) ( $v[0] ?? 0 ) ), max( 0, (int) ( $v[1] ?? 0 ) ) ];
	};
	$saida = [];
	foreach ( $linhas as $l ) {
		if ( ! is_array( $l ) ) continue;
		$work_id = (string) ( $l['work_id'] ?? '' );
		if ( ! isset( $mapa[ $work_id ] ) ) continue;
		$meses = [];
		for ( $m = 1; $m <= 12; $m++ ) {
			$cel = $l['meses'][ $m ] ?? ( $l['meses'][ (string) $m ] ?? [] );
			$meses[ $m ] = [ 'doc' => $par( $cel['doc'] ?? [] ), 'banco' => $par( $cel['banco'] ?? [] ) ];
		}
		$saida[ $mapa[ $work_id ] ] = [ 'meses' => $meses, 'sem_mes' => $par( $l['sem_mes'] ?? [] ) ];
	}
	return $saida;
}

// Matriz guardada (a que a Work enviou), ou vazia.
function cp_bo_matriz_guardada() {
	$m = get_option( 'cp_matriz_pendentes' );
	return is_array( $m ) ? $m + [ 'ano' => 0, 'gerado_em' => '', 'empresas' => [] ] : [ 'ano' => 0, 'gerado_em' => '', 'empresas' => [] ];
}

// ─── Último acesso dos clientes ─────────────────────────────────────────────
// Começa a contar a partir desta versão: quem não entrou desde então aparece
// como "sem entrada registada".

function cp_bo_registar_ultimo_acesso( $user_login, $user ) {
	if ( $user instanceof WP_User ) {
		update_user_meta( $user->ID, '_cp_ultimo_acesso', current_time( 'mysql' ) );
	}
}
add_action( 'wp_login', 'cp_bo_registar_ultimo_acesso', 10, 2 );

// ─── Recolha dos dados ──────────────────────────────────────────────────────

function cp_bo_clientes_do_site() {
	$clientes = [];
	foreach ( get_users( [ 'meta_key' => 'cp_empresas', 'meta_compare' => 'EXISTS' ] ) as $utilizador ) {
		if ( cp_backoffice_utilizador_tem_acesso( $utilizador->ID ) ) continue;
		$empresas = cp_ac_user_empresas( $utilizador->ID );
		if ( empty( $empresas ) ) continue;
		$clientes[] = [
			'id'       => $utilizador->ID,
			'empresas' => $empresas,
			'acesso'   => (string) get_user_meta( $utilizador->ID, '_cp_ultimo_acesso', true ),
		];
	}
	return $clientes;
}

function cp_bo_resumo() {
	$clientes = cp_bo_clientes_do_site();
	$acesso_por_empresa = [];
	foreach ( $clientes as $cliente ) {
		foreach ( $cliente['empresas'] as $empresa_id ) {
			if ( $cliente['acesso'] && ( ! isset( $acesso_por_empresa[ $empresa_id ] ) || $cliente['acesso'] > $acesso_por_empresa[ $empresa_id ] ) ) {
				$acesso_por_empresa[ $empresa_id ] = $cliente['acesso'];
			}
		}
	}

	$r = [
		'documentos' => 0, 'documentos_desde' => '', 'documentos_empresas' => 0,
		'mensagens'  => 0, 'mensagens_desde' => '',
		'respostas'  => 0, 'respostas_empresas' => 0,
		'lembretes'  => 0,
		'empresas'   => [], 'conversas' => [], 'lembretes_lista' => [], 'pedidos' => [],
	];

	$empresas = cp_ac_ordenar_empresas( get_posts( [ 'post_type' => 'cp_empresa', 'posts_per_page' => -1, 'post_status' => 'publish', 'orderby' => 'title', 'order' => 'ASC' ] ) );
	foreach ( $empresas as $empresa ) {
		$id   = $empresa->ID;
		$nome = $empresa->post_title;

		$docs = array_values( array_filter( cp_ac_documentos( $id ), function ( $anexo ) {
			return ! cp_ac_documento_recebido_work( $anexo->ID );
		} ) );
		$docs_desde = $docs ? end( $docs )->post_date : '';

		$conversas = cp_bo_calc_conversas_por_responder( cp_ac_conversas_raw( $id ), cp_ac_mensagens( $id ) );

		$respostas = cp_ac_pendentes_respostas( $id );
		$pedidos   = cp_bo_calc_pedidos_por_responder(
			cp_ac_empresa_tem_ferramenta( $id, 'documentos_em_falta' ) ? cp_ac_pendentes_documentos( $id ) : [],
			cp_ac_empresa_tem_ferramenta( $id, 'movimentos_a_esclarecer' ) ? cp_ac_pendentes_movimentos( $id ) : [],
			$respostas
		);

		$lembretes = array_values( array_filter( cp_ac_tarefas( $id ), function ( $t ) { return empty( $t['concluido'] ); } ) );

		$r['documentos'] += count( $docs );
		if ( $docs ) {
			$r['documentos_empresas']++;
			if ( ! $r['documentos_desde'] || $docs_desde < $r['documentos_desde'] ) $r['documentos_desde'] = $docs_desde;
		}
		$r['mensagens'] += count( $conversas );
		foreach ( $conversas as $c ) {
			$c['empresa_id'] = $id;
			$c['empresa']    = $nome;
			$r['conversas'][] = $c;
			if ( ! $r['mensagens_desde'] || $c['em'] < $r['mensagens_desde'] ) $r['mensagens_desde'] = $c['em'];
		}
		$r['respostas'] += count( $respostas );
		if ( $respostas ) $r['respostas_empresas']++;
		$r['lembretes'] += count( $lembretes );
		foreach ( $lembretes as $l ) {
			$r['lembretes_lista'][] = [ 'titulo' => $l['titulo'], 'empresa_id' => $id, 'empresa' => $nome, 'por' => $l['criado_por'], 'em' => $l['criado_em'] ];
		}
		if ( $pedidos['documentos'] || $pedidos['movimentos'] ) {
			$r['pedidos'][] = array_merge( $pedidos, [ 'empresa_id' => $id, 'empresa' => $nome ] );
		}

		if ( $docs || $conversas || $respostas ) {
			$r['empresas'][] = [
				'id'         => $id,
				'nome'       => $nome,
				'documentos' => count( $docs ),
				'mensagens'  => count( $conversas ),
				'respostas'  => count( $respostas ),
				'acesso'     => isset( $acesso_por_empresa[ $id ] ) ? $acesso_por_empresa[ $id ] : '',
			];
		}
	}

	// Lembretes da equipa (sem empresa): contam quando chega a hora.
	foreach ( cp_lembretes_equipa_calc_abertos( cp_lembretes_equipa() ) as $l ) {
		if ( $l['quando'] > time() ) continue;
		$r['lembretes']++;
		$r['lembretes_lista'][] = [ 'titulo' => $l['titulo'], 'empresa_id' => 0, 'empresa' => __( 'Equipa', 'contabilidade-pro' ), 'por' => 'equipa', 'em' => wp_date( 'Y-m-d H:i:s', $l['quando'] ) ];
	}

	// Ordem pela ação: mensagens primeiro, depois quem tem mais à espera.
	usort( $r['empresas'], function ( $a, $b ) {
		return [ $b['mensagens'], $b['documentos'] + $b['respostas'] ] <=> [ $a['mensagens'], $a['documentos'] + $a['respostas'] ];
	} );
	usort( $r['conversas'], function ( $a, $b ) { return strcmp( $a['em'], $b['em'] ); } );
	usort( $r['lembretes_lista'], function ( $a, $b ) { return strcmp( $b['em'], $a['em'] ); } );
	usort( $r['pedidos'], function ( $a, $b ) {
		return strcmp( $a['desde'] ?: '9999', $b['desde'] ?: '9999' );
	} );

	$limite_inativo = gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - CP_BO_DIAS_INATIVO * DAY_IN_SECONDS );
	$r['contas'] = [
		'total'        => count( $clientes ),
		'sem_registo'  => count( array_filter( $clientes, function ( $c ) { return '' === $c['acesso']; } ) ),
		'inativas'     => count( array_filter( $clientes, function ( $c ) use ( $limite_inativo ) { return '' !== $c['acesso'] && $c['acesso'] < $limite_inativo; } ) ),
	];
	$matriz = cp_bo_matriz_guardada();
	$nomes  = [ 0 => __( 'Sem cliente', 'contabilidade-pro' ) ];
	foreach ( $empresas as $empresa ) {
		$codigo = (string) get_post_meta( $empresa->ID, '_cp_codigo', true );
		$nomes[ $empresa->ID ] = ( '' !== $codigo ? $codigo . ' · ' : '' ) . $empresa->post_title;
	}
	$r['matriz']     = cp_bo_calc_matriz( cp_backoffice_listar_eventos( 0 ), (array) $matriz['empresas'], $nomes );
	$r['matriz_ano'] = (int) $matriz['ano'];
	$r['matriz_em']  = (string) $matriz['gerado_em'];
	$r['por_tratar'] = array_sum( array_column( $r['matriz'], 'n' ) );

	$r['work_recolha'] = (string) get_option( 'cp_work_ultima_recolha', '' );
	$r['recibos']      = cp_rec_calc_por_emitir( cp_rec_itens() );

	return $r;
}

// ─── Apresentação ───────────────────────────────────────────────────────────

function cp_bo_ha( $mysql ) {
	if ( ! $mysql ) return '';
	/* translators: %s: há quanto tempo, ex. "3 horas" */
	return sprintf( __( 'há %s', 'contabilidade-pro' ), human_time_diff( strtotime( $mysql ), current_time( 'timestamp' ) ) );
}

function cp_bo_url_empresa( $empresa_id, $ancora = 'cp-backoffice-tarefas', $extra = [] ) {
	if ( ! $empresa_id ) return add_query_arg( 'vista', 'empresa', get_permalink() ) . '#' . $ancora;
	return add_query_arg( array_merge( [ 'empresa_id' => (int) $empresa_id ], $extra ), get_permalink() ) . '#' . $ancora;
}

function cp_bo_plural( $n, $um, $varios ) {
	return sprintf( 1 === (int) $n ? $um : $varios, (int) $n );
}

// Nome de uma área "por tratar", em minúsculas (ex. "mensagens").
function cp_bo_rotulo_por_tratar( $tipo ) {
	$rotulos = cp_bo_colunas_matriz();
	return mb_strtolower( $rotulos[ $tipo ] ?? $tipo );
}

// Matriz partilhada com a Work (Portal do cliente › Pendentes): por cliente,
// o que está por tratar (link para a última + ✓ "tratado" para toda a
// equipa) e os 12 meses de pendentes D/B que a Work envia. É para aqui que
// o aviso em bloco da equipa aponta (#cp-bo-matriz).
function cp_bo_render_matriz( array $r ) {
	$linhas = array_values( array_filter( $r['matriz'], function ( $l ) { return $l['n'] || $l['tem_pedidos']; } ) );
	$ano    = $r['matriz_ano'] ?: (int) current_time( 'Y' );
	$mes_at = $ano === (int) current_time( 'Y' ) ? (int) current_time( 'n' ) : 13;
	$meses  = [ 'Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez' ];
	$tratar = function ( $empresa_id, $tipo, $rotulo, $titulo ) {
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
			<input type="hidden" name="action" value="cp_bo_tratar">
			<input type="hidden" name="empresa_id" value="<?php echo (int) $empresa_id; ?>">
			<input type="hidden" name="tipo" value="<?php echo esc_attr( $tipo ); ?>">
			<?php wp_nonce_field( 'cp_bo_tratar' ); ?>
			<button type="submit" class="ac-bo-tratar" title="<?php echo esc_attr( $titulo ); ?>"><?php echo esc_html( $rotulo ); ?></button>
		</form>
		<?php
	};
	$quadrado = function ( $letra, $nome, $mes_nome, $cel ) use ( $ano ) {
		$t      = (int) ( $cel[0] ?? 0 );
		$resp   = (int) ( $cel[1] ?? 0 );
		$estado = cp_bo_calc_estado_pendente( $t, $resp );
		$dica   = $nome . ' · ' . $mes_nome . ' ' . $ano . ': ' . ( $t ? sprintf( __( '%1$d de %2$d respondidos', 'contabilidade-pro' ), $resp, $t ) : __( 'sem pedidos', 'contabilidade-pro' ) );
		echo '<span class="ac-pm-q ac-pm-' . esc_attr( $estado ) . '" title="' . esc_attr( $dica ) . '" aria-label="' . esc_attr( $dica ) . '">' . esc_html( $letra ) . '</span>';
	};
	?>
	<section class="ac-card ac-bo-matriz" style="padding:22px" id="cp-bo-matriz">
		<div class="ac-sec-head" style="margin-bottom:8px">
			<div>
				<h2 style="font-size:18px"><?php echo esc_html( sprintf( __( 'Por tratar e pendentes de %d', 'contabilidade-pro' ), $ano ) ); ?></h2>
				<div class="ac-sec-sub">
					<?php
					echo esc_html( $r['por_tratar']
						? sprintf( __( '%s por tratar · ✓ marca como tratado para toda a equipa (também na Work)', 'contabilidade-pro' ), number_format_i18n( $r['por_tratar'] ) )
						: __( 'Nada por tratar.', 'contabilidade-pro' ) );
					if ( $r['matriz_em'] ) {
						echo ' · ' . esc_html( sprintf( __( 'pendentes atualizados pela Work %s', 'contabilidade-pro' ), cp_bo_ha( $r['matriz_em'] ) ) );
					}
					?>
				</div>
			</div>
			<div class="ac-pm-legenda" aria-label="<?php esc_attr_e( 'Legenda', 'contabilidade-pro' ); ?>">
				<span><i class="ac-pm-q ac-pm-cinzento"></i><?php esc_html_e( 'sem pedidos', 'contabilidade-pro' ); ?></span>
				<span><i class="ac-pm-q ac-pm-vermelho"></i><?php esc_html_e( 'sem resposta', 'contabilidade-pro' ); ?></span>
				<span><i class="ac-pm-q ac-pm-amarelo"></i><?php esc_html_e( 'parcial', 'contabilidade-pro' ); ?></span>
				<span><i class="ac-pm-q ac-pm-verde"></i><?php esc_html_e( 'tudo recebido', 'contabilidade-pro' ); ?></span>
			</div>
		</div>
		<?php if ( empty( $linhas ) ) : ?>
			<div class="ac-sec-sub" style="padding:10px 0"><?php esc_html_e( 'Nenhum cliente com nada por tratar nem pendentes este ano.', 'contabilidade-pro' ); ?></div>
		<?php else : ?>
			<div class="ac-bo-matriz-wrap">
				<table class="ac-table ac-bo-matriz-tabela">
					<thead>
						<tr>
							<th scope="col" class="ac-pm-cliente"><?php esc_html_e( 'Cliente', 'contabilidade-pro' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Por tratar', 'contabilidade-pro' ); ?></th>
							<?php foreach ( $meses as $i => $m ) : ?><th scope="col" class="ac-pm-mes<?php echo $i + 1 > $mes_at ? ' ac-pm-futuro' : ''; ?>"><?php echo esc_html( $m ); ?></th><?php endforeach; ?>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $linhas as $l ) : $id = $l['empresa_id']; ?>
							<tr<?php echo $l['n'] ? ' class="tem-por-tratar"' : ''; ?>>
								<th scope="row" class="ac-pm-cliente">
									<?php if ( $id ) : ?>
										<a href="<?php echo esc_url( cp_bo_url_empresa( $id ) ); ?>"><?php echo esc_html( $l['nome'] ); ?></a>
									<?php else : ?>
										<?php echo esc_html( $l['nome'] ); ?>
									<?php endif; ?>
									<?php if ( $l['n'] ) : ?><div class="ac-sec-sub"><?php echo esc_html( sprintf( __( 'desde %s', 'contabilidade-pro' ), cp_bo_ha( $l['desde'] ) ) ); ?></div><?php endif; ?>
								</th>
								<td class="ac-pm-por-tratar">
									<?php if ( ! $l['n'] ) : ?><span class="ac-pm-vazio">—</span><?php endif; ?>
									<?php foreach ( $l['por_tratar'] as $tipo => $p ) : ?>
										<span class="ac-pm-chip">
											<?php if ( $p['url'] ) : ?><a href="<?php echo esc_url( $p['url'] ); ?>"><?php endif; ?>
											<?php echo esc_html( cp_bo_rotulo_por_tratar( $tipo ) . ' (' . $p['n'] . ')' ); ?>
											<?php if ( $p['url'] ) : ?></a><?php endif; ?>
											<?php $tratar( $id, $tipo, '✓', __( 'Marcar como tratado', 'contabilidade-pro' ) ); ?>
										</span>
									<?php endforeach; ?>
									<?php if ( count( $l['por_tratar'] ) > 1 ) $tratar( $id, '', __( 'tudo ✓', 'contabilidade-pro' ), __( 'Marcar tudo deste cliente como tratado', 'contabilidade-pro' ) ); ?>
								</td>
								<?php for ( $m = 1; $m <= 12; $m++ ) : $cel = $l['meses'][ $m ] ?? []; ?>
									<td class="ac-pm-celula<?php echo $m > $mes_at ? ' ac-pm-futuro' : ''; ?>">
										<?php $quadrado( 'D', __( 'Documentos', 'contabilidade-pro' ), $meses[ $m - 1 ], $cel['doc'] ?? [ 0, 0 ] ); ?>
										<?php $quadrado( 'B', __( 'Banco', 'contabilidade-pro' ), $meses[ $m - 1 ], $cel['banco'] ?? [ 0, 0 ] ); ?>
									</td>
								<?php endfor; ?>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</section>
	<?php
}

// Recibos por emitir numa linha própria, antes da matriz: é trabalho nosso,
// não algo que veio dos clientes, por isso fica fora da grelha de cartões.
// Vermelho se algum não foi emitido, âmbar se há por emitir, verde discreto
// quando não há nada (a linha fica sempre, como atalho para os recibos).
function cp_bo_render_recibos_linha( array $rec ) {
	$partes = [];
	if ( $rec['total'] ) {
		$partes[] = cp_rec_euros( $rec['valor'] );
		if ( $rec['erros'] ) $partes[] = cp_bo_plural( $rec['erros'], __( '%d não emitido', 'contabilidade-pro' ), __( '%d não emitidos', 'contabilidade-pro' ) );
		if ( $rec['desde'] ) $partes[] = sprintf( __( 'o mais antigo %s', 'contabilidade-pro' ), cp_bo_ha( $rec['desde'] ) );
	}
	if ( $rec['pedidos'] ) $partes[] = cp_bo_plural( $rec['pedidos'], __( '%d pedido à Work', 'contabilidade-pro' ), __( '%d pedidos à Work', 'contabilidade-pro' ) );

	$cor    = $rec['erros'] ? 'red' : ( $rec['total'] ? 'amber' : 'green' );
	$titulo = $rec['total']
		? cp_bo_plural( $rec['total'], __( '%d recibo por emitir', 'contabilidade-pro' ), __( '%d recibos por emitir', 'contabilidade-pro' ) )
		: __( 'Nada por emitir nos recibos', 'contabilidade-pro' );
	$acao   = $rec['erros'] ? __( 'Ver erros →', 'contabilidade-pro' ) : ( $rec['total'] ? __( 'Emitir recibos →', 'contabilidade-pro' ) : __( 'Abrir recibos →', 'contabilidade-pro' ) );
	?>
	<a class="ac-bo-recibos <?php echo esc_attr( $cor ); ?>" href="<?php echo esc_url( cp_rec_url() ); ?>">
		<span class="ac-bo-recibos-icon" aria-hidden="true">
			<?php if ( 'green' === $cor ) : ?>
				<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5 9.5 17 19 7.5"></path></svg>
			<?php else : ?>
				<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"></path><path d="M9 8h6M9 12h6"></path></svg>
			<?php endif; ?>
		</span>
		<span class="ac-bo-recibos-texto"><strong><?php echo esc_html( $titulo ); ?></strong><?php foreach ( $partes as $p ) : ?><span class="ac-bo-recibos-sep"> · </span><?php echo esc_html( $p ); ?><?php endforeach; ?></span>
		<span class="ac-bo-recibos-acao"><?php echo esc_html( $acao ); ?></span>
	</a>
	<?php
}

function cp_bo_render_resumo( $r = null ) {
	$r = $r ?: cp_bo_resumo();

	cp_bo_movel_resumo( $r );
	?>
	<div class="acm-so-computador">
	<div>
		<h1 style="font-size:23px"><?php esc_html_e( 'Resumo da Área de Cliente', 'contabilidade-pro' ); ?></h1>
		<div style="color:var(--ac-muted);font-size:14px;margin-top:6px"><?php esc_html_e( 'O que os clientes fizeram no site e o que está à nossa espera.', 'contabilidade-pro' ); ?></div>
	</div>

	<?php cp_bo_render_recibos_linha( $r['recibos'] ); ?>

	<?php cp_bo_render_matriz( $r ); ?>

	<div class="ac-stats-grid ac-bo-kpis">
		<?php
		$cartoes = [
			[ __( 'Documentos por recolher', 'contabilidade-pro' ), $r['documentos'], '',
				$r['documentos'] ? sprintf( __( '%1$s · o mais antigo %2$s', 'contabilidade-pro' ), cp_bo_plural( $r['documentos_empresas'], __( '%d empresa', 'contabilidade-pro' ), __( '%d empresas', 'contabilidade-pro' ) ), cp_bo_ha( $r['documentos_desde'] ) ) : __( 'Nada à espera da Work', 'contabilidade-pro' ), '#cp-bo-matriz' ],
			[ __( 'Mensagens por responder', 'contabilidade-pro' ), $r['mensagens'], $r['mensagens'] ? 'var(--ac-badge-amber-fg)' : '',
				$r['mensagens'] ? sprintf( __( 'a mais antiga %s', 'contabilidade-pro' ), cp_bo_ha( $r['mensagens_desde'] ) ) : __( 'Tudo respondido', 'contabilidade-pro' ), '#cp-bo-conversas' ],
			[ __( 'Pendentes respondidos', 'contabilidade-pro' ), $r['respostas'], '',
				$r['respostas'] ? sprintf( __( '%s · por confirmar na Work', 'contabilidade-pro' ), cp_bo_plural( $r['respostas_empresas'], __( '%d empresa', 'contabilidade-pro' ), __( '%d empresas', 'contabilidade-pro' ) ) ) : __( 'Nenhuma resposta por tratar', 'contabilidade-pro' ), '#cp-bo-matriz' ],
			[ __( 'Lembretes em aberto', 'contabilidade-pro' ), $r['lembretes'], '',
				$r['lembretes'] ? __( 'entre todas as empresas', 'contabilidade-pro' ) : __( 'Nenhum lembrete em aberto', 'contabilidade-pro' ), '#cp-bo-lembretes' ],
		];
		foreach ( $cartoes as $c ) :
			?>
			<a class="ac-card ac-bo-kpi" href="<?php echo esc_attr( $c[4] ); ?>">
				<div class="ac-stat-label"><?php echo esc_html( $c[0] ); ?></div>
				<?php if ( $c[1] ) : ?>
					<div class="ac-bo-kpi-num"<?php echo $c[2] ? ' style="color:' . esc_attr( $c[2] ) . '"' : ''; ?>><?php echo esc_html( number_format_i18n( $c[1] ) ); ?></div>
					<div class="ac-sec-sub"><?php echo esc_html( $c[3] ); ?></div>
				<?php else : ?>
					<div class="ac-stat-vazio is-ok" style="margin-top:12px"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5 9.5 17 19 7.5"></path></svg><span><?php echo esc_html( $c[3] ); ?></span></div>
				<?php endif; ?>
			</a>
		<?php endforeach; ?>
	</div>

	<div class="ac-dashboard-cols">
		<div class="ac-dashboard-main">
			<section class="ac-card" style="padding:22px">
				<div class="ac-sec-head" style="margin-bottom:4px">
					<h2 style="font-size:18px"><?php esc_html_e( 'Pedidos ao cliente por responder', 'contabilidade-pro' ); ?></h2>
					<span class="ac-sec-sub"><?php esc_html_e( 'o que pedimos e ainda não chegou', 'contabilidade-pro' ); ?></span>
				</div>
				<?php if ( empty( $r['pedidos'] ) ) : ?>
					<div class="ac-sec-sub" style="padding:10px 0"><?php esc_html_e( 'Os clientes responderam a tudo o que pedimos.', 'contabilidade-pro' ); ?></div>
				<?php endif; ?>
				<?php foreach ( array_slice( $r['pedidos'], 0, 6 ) as $p ) :
					$partes = [];
					if ( $p['documentos'] ) $partes[] = cp_bo_plural( $p['documentos'], __( '%d documento em falta', 'contabilidade-pro' ), __( '%d documentos em falta', 'contabilidade-pro' ) );
					if ( $p['movimentos'] ) $partes[] = cp_bo_plural( $p['movimentos'], __( '%d movimento por esclarecer', 'contabilidade-pro' ), __( '%d movimentos por esclarecer', 'contabilidade-pro' ) );
					?>
					<div class="ac-req-row" style="align-items:center">
						<div>
							<div style="font-size:14px;font-weight:600"><?php echo esc_html( implode( ' · ', $partes ) ); ?></div>
							<div class="ac-sec-sub"><?php echo esc_html( $p['empresa'] ); ?></div>
						</div>
						<?php if ( $p['desde'] ) : ?>
							<span class="ac-badge ac-badge-amber"><?php echo esc_html( sprintf( __( 'pedido %s', 'contabilidade-pro' ), cp_bo_ha( $p['desde'] ) ) ); ?></span>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</section>

		</div>

		<div class="ac-dashboard-side">
			<section class="ac-card" style="padding:22px" id="cp-bo-conversas">
				<h2 style="font-size:17px;margin-bottom:4px"><?php esc_html_e( 'Conversas à espera', 'contabilidade-pro' ); ?></h2>
				<?php if ( empty( $r['conversas'] ) ) : ?>
					<div class="ac-sec-sub" style="padding:8px 0"><?php esc_html_e( 'Nenhum cliente à espera de resposta.', 'contabilidade-pro' ); ?></div>
				<?php endif; ?>
				<?php foreach ( array_slice( $r['conversas'], 0, 5 ) as $c ) : ?>
					<a class="ac-req-row" style="color:inherit;align-items:center" href="<?php echo esc_url( cp_bo_url_empresa( $c['empresa_id'], 'cp-backoffice-mensagens', [ 'conversa_id' => $c['id'] ] ) ); ?>">
						<div>
							<div style="font-size:13.5px;font-weight:600"><?php echo esc_html( $c['assunto'] ); ?></div>
							<div class="ac-sec-sub"><?php echo esc_html( $c['empresa'] . ' · ' . cp_bo_ha( $c['em'] ) ); ?></div>
						</div>
						<span class="ac-badge ac-badge-amber"><?php esc_html_e( 'Responder', 'contabilidade-pro' ); ?></span>
					</a>
				<?php endforeach; ?>
			</section>

			<section class="ac-card" style="padding:22px" id="cp-bo-lembretes">
				<h2 style="font-size:17px;margin-bottom:4px"><?php esc_html_e( 'Lembretes em aberto', 'contabilidade-pro' ); ?></h2>
				<?php if ( empty( $r['lembretes_lista'] ) ) : ?>
					<div class="ac-sec-sub" style="padding:8px 0"><?php esc_html_e( 'Nenhum lembrete em aberto.', 'contabilidade-pro' ); ?></div>
				<?php endif; ?>
				<?php foreach ( array_slice( $r['lembretes_lista'], 0, 5 ) as $l ) : ?>
					<a class="ac-req-row" style="color:inherit" href="<?php echo esc_url( cp_bo_url_empresa( $l['empresa_id'] ) ); ?>">
						<div>
							<div style="font-size:13.5px;font-weight:600"><?php echo esc_html( $l['titulo'] ); ?></div>
							<div class="ac-sec-sub"><?php echo esc_html( $l['empresa'] . ' · ' . ( 'cliente' === $l['por'] ? __( 'criado pelo cliente', 'contabilidade-pro' ) : __( 'criado por nós', 'contabilidade-pro' ) ) ); ?></div>
						</div>
					</a>
				<?php endforeach; ?>
			</section>

			<section class="ac-card" style="padding:22px">
				<h2 style="font-size:17px;margin-bottom:4px"><?php esc_html_e( 'Contas no site', 'contabilidade-pro' ); ?></h2>
				<div class="ac-req-row"><span style="font-size:13.5px;font-weight:600"><?php esc_html_e( 'Clientes com acesso', 'contabilidade-pro' ); ?></span><span style="font-size:13.5px;font-weight:600"><?php echo esc_html( ( $r['contas']['total'] ? number_format_i18n( $r['contas']['total'] ) : __( 'Nenhum', 'contabilidade-pro' ) ) ); ?></span></div>
				<div class="ac-req-row"><div><div style="font-size:13.5px;font-weight:600"><?php esc_html_e( 'Sem entrada registada', 'contabilidade-pro' ); ?></div><div class="ac-sec-sub"><?php esc_html_e( 'conta-se a partir de 16/11/2026', 'contabilidade-pro' ); ?></div></div><span class="ac-badge ac-badge-blue"><?php echo esc_html( ( $r['contas']['sem_registo'] ? number_format_i18n( $r['contas']['sem_registo'] ) : __( 'Nenhum', 'contabilidade-pro' ) ) ); ?></span></div>
				<div class="ac-req-row"><span style="font-size:13.5px;font-weight:600"><?php echo esc_html( sprintf( __( 'Sem entrar há mais de %d dias', 'contabilidade-pro' ), CP_BO_DIAS_INATIVO ) ); ?></span><span class="ac-badge ac-badge-blue"><?php echo esc_html( ( $r['contas']['inativas'] ? number_format_i18n( $r['contas']['inativas'] ) : __( 'Nenhum', 'contabilidade-pro' ) ) ); ?></span></div>
			</section>
		</div>
	</div>
	</div>
	<?php
}
