/**
 * 相簿欄位：從媒體庫多選加入、拖拉排序、移除；ID 依序寫回隱藏欄位（逗號分隔）。
 */
( function ( $ ) {
	$( '.site-catalog-gallery' ).each( function () {
		const box = $( this );
		const list = box.find( '.site-catalog-gallery-list' );
		const input = box.find( 'input[type=hidden]' );
		let frame;

		const sync = () => input.val( list.children().map( ( i, el ) => $( el ).data( 'id' ) ).get().join( ',' ) );

		list.sortable( { update: sync } );

		list.on( 'click', '.site-catalog-gallery-remove', function () {
			$( this ).closest( 'li' ).remove();
			sync();
		} );

		box.on( 'click', '.site-catalog-gallery-add', () => {
			if ( ! frame ) {
				frame = wp.media( {
					title: box.data( 'title' ),
					library: { type: 'image' },
					multiple: 'add',
					button: { text: '加入' },
				} );
				frame.on( 'select', () => {
					const existing = input.val().split( ',' ).map( Number );
					frame.state().get( 'selection' ).each( ( attachment ) => {
						const { id, sizes, url, editLink } = attachment.toJSON();
						if ( existing.includes( id ) ) {
							return;
						}
						const thumb = sizes?.thumbnail?.url || url;
						const item = $( '<li>' ).attr( 'data-id', id ).data( 'id', id );
						item.append( $( '<img>' ).attr( { src: thumb, alt: '' } ) );
						item.append( $( '<a class="site-catalog-gallery-edit" target="_blank" rel="noopener">編輯</a>' ).attr( 'href', editLink ) );
						item.append( '<button type="button" class="site-catalog-gallery-remove" aria-label="移除">×</button>' );
						list.append( item );
					} );
					sync();
				} );
			}
			frame.open();
		} );
	} );
} )( jQuery );
