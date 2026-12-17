// Service worker da Área de Cliente — notificações push e página "sem
// ligação". Servido em /sw-push.js (rota hand-rolled em
// inc/area-cliente-push.php) para ficar com scope "/" e poder abrir
// qualquer página do site.
//
// Não guarda nada em cache: a página sem ligação é gerada aqui mesmo. Só
// intervém em navegações GET da Área de Cliente e do Backoffice, e só
// quando a rede falha — tudo o resto (site público, wp-admin, REST,
// formulários, ficheiros) vai direto à rede como antes.

self.addEventListener( 'install', function () {
	self.skipWaiting();
} );

self.addEventListener( 'activate', function ( event ) {
	event.waitUntil( self.clients.claim() );
} );

function eNavegacaoDaApp( pedido ) {
	if ( 'navigate' !== pedido.mode || 'GET' !== pedido.method ) return false;
	var url = new URL( pedido.url );
	if ( url.origin !== self.location.origin ) return false;
	return 0 === url.pathname.indexOf( '/area-de-cliente' ) || 0 === url.pathname.indexOf( '/backoffice' );
}

function paginaSemLigacao() {
	var html = '<!doctype html><html lang="pt-PT"><head><meta charset="utf-8">' +
		'<meta name="viewport" content="width=device-width, initial-scale=1">' +
		'<meta name="theme-color" content="#1F3752">' +
		'<title>Sem ligação — Entre Números</title><style>' +
		// Mesmas cores de assets/css/area-cliente.css (--ac-*), claro e escuro.
		':root{--bg:#F3F5F8;--card:#fff;--ink:#1F3752;--muted:#5B6B7D;--line:#E2E6EC;--gold:#C9A227}' +
		'@media (prefers-color-scheme:dark){:root{--bg:#101A27;--card:#17222F;--ink:#E7ECF4;--muted:#9FB0C7;--line:#2A3647;--gold:#D9B64C}}' +
		'*{box-sizing:border-box}html,body{height:100%;margin:0}' +
		'body{display:flex;align-items:center;justify-content:center;padding:24px;background:var(--bg);color:var(--ink);font:15px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}' +
		'.c{max-width:380px;width:100%;background:var(--card);border:1px solid var(--line);border-top:3px solid var(--gold);border-radius:16px;padding:32px 28px;text-align:center}' +
		'.m{width:56px;height:56px;margin:0 auto 18px;border-radius:14px;background:#1F3752;color:#fff;display:flex;align-items:center;justify-content:center;font:italic 24px Georgia,serif}' +
		'h1{font-size:20px;margin:0 0 8px}p{margin:0 0 22px;color:var(--muted);font-size:14px}' +
		'button{width:100%;padding:12px 16px;border:0;border-radius:10px;background:var(--ink);color:var(--card);font:600 15px system-ui,sans-serif;cursor:pointer}' +
		'small{display:block;margin-top:14px;color:var(--muted);font-size:12px}' +
		'</style></head><body><main class="c">' +
		'<div class="m" aria-hidden="true">EN</div>' +
		'<h1>Sem ligação à internet</h1>' +
		'<p>Não foi possível abrir a Área de Cliente. Verifique a ligação Wi-Fi ou os dados móveis.</p>' +
		'<button type="button" onclick="location.reload()">Tentar outra vez</button>' +
		'<small>A página volta a abrir sozinha quando a ligação regressar.</small>' +
		'</main><script>window.addEventListener("online",function(){location.reload()});</script></body></html>';

	return new Response( html, {
		status: 503,
		headers: { 'Content-Type': 'text/html; charset=utf-8', 'Cache-Control': 'no-store' },
	} );
}

self.addEventListener( 'fetch', function ( event ) {
	if ( ! eNavegacaoDaApp( event.request ) ) return;
	event.respondWith(
		fetch( event.request ).catch( function () {
			return paginaSemLigacao();
		} )
	);
} );

self.addEventListener( 'push', function ( event ) {
	var dados = {};
	try {
		dados = event.data ? event.data.json() : {};
	} catch ( e ) {
		dados = {};
	}

	var titulo = dados.titulo || 'Entre Números';
	var opcoes = {
		body: dados.corpo || '',
		icon: '/wp-content/themes/contabilidade-pro/assets/img/favicon-192.png',
		badge: '/wp-content/themes/contabilidade-pro/assets/img/favicon-32.png',
		data: { url: dados.url || '/area-de-cliente/' },
	};

	event.waitUntil( self.registration.showNotification( titulo, opcoes ) );
} );

self.addEventListener( 'notificationclick', function ( event ) {
	event.notification.close();
	var url = ( event.notification.data && event.notification.data.url ) || '/area-de-cliente/';

	event.waitUntil(
		self.clients.matchAll( { type: 'window', includeUncontrolled: true } ).then( function ( janelas ) {
			for ( var i = 0; i < janelas.length; i++ ) {
				if ( janelas[ i ].url.indexOf( url ) !== -1 && 'focus' in janelas[ i ] ) {
					return janelas[ i ].focus();
				}
			}
			if ( self.clients.openWindow ) {
				return self.clients.openWindow( url );
			}
		} )
	);
} );
