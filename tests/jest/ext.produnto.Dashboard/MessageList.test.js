'use strict';

const { mount } = require( '@vue/test-utils' );
const MessageList = require( '../../../resources/ext.produnto.Dashboard/MessageList.vue' );

describe( 'MessageList', () => {
	it( 'renders multiple messages as a list', () => {
		const wrapper = mount( MessageList, {
			props: {
				messages: [ 'first', 'second' ],
				type: 'warning'
			}
		} );

		const items = wrapper.findAll( 'li' );
		expect( items.map( ( item ) => item.text() ) ).toEqual( [ 'first', 'second' ] );
	} );
} );
