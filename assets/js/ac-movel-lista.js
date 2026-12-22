// Procura nas listas de telemóvel (cp_ac_movel_procura()): filtra os
// [data-procura] do seletor em data-acm-procura, sem acentos nem maiúsculas.
// Um grupo ([data-acm-grupo]) sem resultados esconde-se; [data-acm-nada]
// aparece quando não sobra nenhum.
( function () {
	'use strict';
	function simples( t ) {
		return t.toLowerCase().normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' );
	}
	Array.prototype.forEach.call( document.querySelectorAll( '[data-acm-procura]' ), function ( campo ) {
		var lista = document.querySelector( campo.getAttribute( 'data-acm-procura' ) );
		if ( ! lista ) return;
		var itens = lista.querySelectorAll( '[data-procura]' );
		function filtrar() {
			var palavras = simples( campo.value ).split( /\s+/ ).filter( Boolean );
			var visiveis = 0;
			Array.prototype.forEach.call( itens, function ( item ) {
				var texto = simples( item.getAttribute( 'data-procura' ) );
				item.hidden = ! palavras.every( function ( p ) { return texto.indexOf( p ) !== -1; } );
				if ( ! item.hidden ) visiveis++;
			} );
			Array.prototype.forEach.call( lista.querySelectorAll( '[data-acm-grupo]' ), function ( grupo ) {
				grupo.hidden = ! grupo.querySelector( '[data-procura]:not([hidden])' );
			} );
			var nada = lista.querySelector( '[data-acm-nada]' );
			if ( nada ) nada.hidden = visiveis > 0;
		}
		campo.addEventListener( 'input', filtrar );
		if ( campo.value ) filtrar();
	} );
} )();
