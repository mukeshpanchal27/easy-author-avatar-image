/**
 * Default avatar picker on Settings > Discussion.
 *
 * WordPress saves the choice when the user presses "Save Changes".
 */
( function () {
	'use strict';

	var button = document.getElementById( 'eaai-default-avatar-choose' );
	var input = document.getElementById( 'eaai-default-avatar-id' );
	var radio = document.getElementById( 'avatar_eaai_local' );
	var frame;

	if ( ! button || ! input || ! window.wp || ! wp.media ) {
		return;
	}

	button.addEventListener( 'click', function ( event ) {
		// The button sits inside the radio button's label.
		event.preventDefault();

		if ( ! frame ) {
			frame = wp.media( {
				title: eaaiDefaultAvatar.title,
				library: { type: 'image' },
				button: { text: eaaiDefaultAvatar.button },
				multiple: false,
			} );

			frame.on( 'select', function () {
				var attachment = frame.state().get( 'selection' ).first().toJSON();
				var sizes = attachment.sizes || {};
				var preview = button.closest( 'label' ).querySelector( 'img' );
				var url = ( sizes.thumbnail || sizes.full || attachment ).url;

				input.value = attachment.id;
				button.textContent = eaaiDefaultAvatar.change;

				if ( preview ) {
					preview.src = url;
					preview.removeAttribute( 'srcset' );
				}

				// Choosing an image selects this default avatar.
				if ( radio ) {
					radio.checked = true;
				}
			} );
		}

		frame.open();
	} );
} )();
