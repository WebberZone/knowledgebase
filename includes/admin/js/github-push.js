/**
 * GitHub Push/Pull — meta box button handlers.
 *
 * Localised as WZKBPush = {
 *   ajaxurl, pushNonce, pullNonce,
 *   i18n: { pushButton, pushing, pushOk, unchanged, view, pushError,
 *           pullButton, pulling, pullOk, pullOkReload, pullError }
 * }.
 *
 * @package WebberZone\Knowledge_Base\Pro\GitHub
 */

/* global WZKBPush */
( function ( $ ) {
	'use strict';

	function esc( text ) {
		return $( '<span>' ).text( text ).html();
	}

	$( function () {
		var $placeholder = $( '#wzkb-github-create-after-save' );
		var data = window.wp && window.wp.data;
		if ( ! $placeholder.length || ! data || ! data.select( 'core/editor' ) ) {
			return;
		}

		var $retry = $( '<button>', { type: 'button', class: 'button button-secondary' } ).text( WZKBPush.i18n.retryCreateControls );
		var loading = false;
		var showRetry = function () {
			$placeholder.empty().append( $retry.prop( 'disabled', false ) );
		};
		var refresh = function () {
			var editor = data.select( 'core/editor' );
			var post = editor.getCurrentPost();
			if ( loading || editor.isSavingPost() || ! post.status || 'auto-draft' === post.status ) {
				return;
			}
			loading = true;
			unsubscribe();
			$retry.prop( 'disabled', true );
			$.post( WZKBPush.ajaxurl, {
				action: 'wzkb_github_refresh_create_controls',
				nonce: WZKBPush.createNonce,
				post_id: $placeholder.data( 'post-id' ),
			} ).done( function ( response ) {
				if ( response && response.success ) {
					$placeholder.replaceWith( response.data );
				} else {
					showRetry();
				}
			} ).fail( showRetry ).always( function () {
				loading = false;
			} );
		};
		$retry.on( 'click', refresh );
		var unsubscribe = data.subscribe( refresh );
		refresh();
	} );

	$( document ).on( 'change', '#wzkb-github-mapping', function () {
		var $path = $( '#wzkb-github-create-path' );
		var next = $( this ).find( ':selected' ).data( 'path' );
		var suggestedPath = $path.data( 'suggested-path' ) || $path.prop( 'defaultValue' );
		if ( $path.val() === suggestedPath ) {
			$path.val( next );
		}
		$path.data( 'suggested-path', next );
	} );

	$( document ).on( 'click', '#wzkb-github-create-btn', function () {
		if ( ! window.confirm( WZKBPush.i18n.createConfirm ) ) {
			return;
		}
		var $btn = $( this );
		var postId = $btn.data( 'post-id' );
		var $status = $( '#wzkb-github-push-status' );
		$btn.prop( 'disabled', true ).text( WZKBPush.i18n.pushing );
		$status.text( '' );
		$.post( WZKBPush.ajaxurl, {
			action: 'wzkb_github_create_post',
			nonce: WZKBPush.createNonce,
			post_id: postId,
			mapping: $( '#wzkb-github-mapping' ).val(),
			path: $( '#wzkb-github-create-path' ).val(),
		} ).done( function ( response ) {
			if ( ! response.success ) {
				$status.text( ( response.data && response.data.message ) || WZKBPush.i18n.pushError );
				$btn.prop( 'disabled', false ).text( WZKBPush.i18n.createButton );
				return;
			}
			var $controls = $( '#wzkb-github-create-controls' ).empty();
			$( '<p>' ).append( $( '<a>', { href: response.data.source_url, target: '_blank', rel: 'noopener' } ).text( response.data.path ) ).appendTo( $controls );
			$( '<button>', { type: 'button', id: 'wzkb-github-push-btn', class: 'button button-secondary' } ).attr( 'data-post-id', postId ).text( WZKBPush.i18n.pushButton ).appendTo( $controls );
			$controls.append( ' ' );
			$( '<button>', { type: 'button', id: 'wzkb-github-pull-btn', class: 'button button-secondary' } ).attr( 'data-post-id', postId ).text( WZKBPush.i18n.pullButton ).appendTo( $controls );
			$status.text( WZKBPush.i18n.pushOk );
		} ).fail( function () {
			$btn.prop( 'disabled', false ).text( WZKBPush.i18n.createButton );
			$status.text( WZKBPush.i18n.pushError );
		} );
	} );

	// Push to GitHub.
	$( document ).on( 'click', '#wzkb-github-push-btn', function () {
		var $btn    = $( this );
		var $status = $( '#wzkb-github-push-status' );
		var postId  = $btn.data( 'post-id' );

		$btn.prop( 'disabled', true ).text( WZKBPush.i18n.pushing );
		$status.html( '' );

		$.post(
			WZKBPush.ajaxurl,
			{
				action:  'wzkb_github_push_post',
				nonce:   WZKBPush.pushNonce,
				post_id: postId,
			},
			function ( response ) {
				$btn.prop( 'disabled', false ).text( WZKBPush.i18n.pushButton );

				if ( response.success ) {
					var msg;
					if ( response.data && response.data.unchanged ) {
						msg = '<span style="color:#757575;">&#8212; ' + WZKBPush.i18n.unchanged + '</span>';
					} else {
						msg = '<span style="color:#00a32a;">&#10003; ' + WZKBPush.i18n.pushOk + '</span>';
						if ( response.data && response.data.commit_url ) {
							msg += ' &mdash; <a href="' + response.data.commit_url + '" target="_blank" rel="noopener">' + WZKBPush.i18n.view + '</a>';
						}
					}
					$status.html( msg );
				} else {
					var errMsg = ( response.data && response.data.message ) ? response.data.message : '';
					$status.html( '<span style="color:#d63638;">&#10007; ' + WZKBPush.i18n.pushError + ' ' + esc( errMsg ) + '</span>' );
				}
			}
		).fail( function () {
			$btn.prop( 'disabled', false ).text( WZKBPush.i18n.pushButton );
			$status.html( '<span style="color:#d63638;">&#10007; ' + WZKBPush.i18n.pushError + '</span>' );
		} );
	} );

	// Pull from GitHub. Overwrites the post with the remote file, then reloads
	// so both the Classic and Block editors pick up the fresh content.
	$( document ).on( 'click', '#wzkb-github-pull-btn', function () {
		var $btn    = $( this );
		var $status = $( '#wzkb-github-push-status' );
		var postId  = $btn.data( 'post-id' );

		$btn.prop( 'disabled', true ).text( WZKBPush.i18n.pulling );
		$status.html( '' );

		$.post(
			WZKBPush.ajaxurl,
			{
				action:  'wzkb_github_pull_post',
				nonce:   WZKBPush.pullNonce,
				post_id: postId,
			},
			function ( response ) {
				if ( response.success ) {
					$status.html( '<span style="color:#00a32a;">&#10003; ' + WZKBPush.i18n.pullOkReload + '</span>' );
					window.location.reload();
				} else {
					$btn.prop( 'disabled', false ).text( WZKBPush.i18n.pullButton );
					var errMsg = ( response.data && response.data.message ) ? response.data.message : '';
					$status.html( '<span style="color:#d63638;">&#10007; ' + WZKBPush.i18n.pullError + ' ' + esc( errMsg ) + '</span>' );
				}
			}
		).fail( function () {
			$btn.prop( 'disabled', false ).text( WZKBPush.i18n.pullButton );
			$status.html( '<span style="color:#d63638;">&#10007; ' + WZKBPush.i18n.pullError + '</span>' );
		} );
	} );
} )( jQuery );
