// Correspondência entre ficheiros e documentos em falta. Correr com:
//   node tests/js/ac-pc.test.js
const assert = require( 'node:assert/strict' );
const { pontos, corresponder } = require( '../../assets/js/ac-pc.js' );

const docs = [
	{ numero: 'FT 2026/123', nome: 'EDP Comercial, S.A.', nif: '503504564', valor: '84.20', data: '2026-10-03' },
	{ numero: 'FT 2026/1234', nome: 'EDP Comercial, S.A.', nif: '503504564', valor: '91.00', data: '2026-11-03' },
	{ numero: 'FR 004/000789', nome: 'Papelaria Fernandes Lda', nif: '500111222', valor: '1234.50', data: '2026-10-10' },
	{ numero: 'FAC A2026/55871', nome: 'Galp Energia', nif: '504499777', valor: '60.00', data: '2026-10-12' },
	{ numero: '7', nome: 'Café Central', nif: '509999999', valor: '7.00', data: '2026-10-12' },
];
const liga = ( ...f ) => corresponder( f, docs );

// Pelo número, escrito de várias maneiras.
assert.deepEqual( liga( 'FT 2026-123.pdf' ), { 0: 0 } );
assert.deepEqual( liga( 'ft2026_1234.PDF' ), { 0: 1 } );
assert.deepEqual( liga( 'Fatura_FR004-789.pdf' ), { 0: 2 } );
assert.deepEqual( liga( '2026_123.pdf' ), { 0: 0 } );
assert.deepEqual( liga( 'galp 55871.jpg' ), { 0: 3 } );
// Pelo valor e fornecedor, ou NIF e data.
assert.deepEqual( liga( 'papelaria fernandes 1.234,50.pdf' ), { 0: 2 } );
assert.deepEqual( liga( '503504564_20261103.pdf' ), { 0: 1 } );
// Na dúvida não liga: só o fornecedor, só o ano, número curto, nada.
assert.deepEqual( liga( 'EDP Comercial.pdf', '503504564.pdf', 'fatura 2026.pdf', '7.pdf', 'scan0001.pdf', 'IMG_20261012_101010.jpg' ), {} );
// Um ficheiro por documento: fica o que tem mais certeza.
assert.deepEqual( liga( '2026-123.pdf', 'FT 2026-123.pdf' ), { 1: 0 } );
// Vários de uma vez.
assert.deepEqual( liga( 'FT 2026-1234.pdf', 'x.pdf', 'FT 2026-123.pdf' ), { 0: 1, 2: 0 } );
// Dados em falta não rebentam.
assert.equal( pontos( 'a.pdf', {} ), 0 );
assert.deepEqual( corresponder( [ 'a.pdf' ], [] ), {} );
console.log( 'ok' );
