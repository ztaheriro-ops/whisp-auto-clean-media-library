jQuery( document ).ready( function ( $ ) {

	// to hold files from the last scan
	var lastScanResults = [];

	$( '#wsp-start-scan' ).on( 'click', function () {

		var $button = $( this );
		var $status = $( '#wsp-scan-status' );

		$button.prop( 'disabled', true );
		$status.text( wspAdminData.scanningText || 'Scanning...' );

		$.ajax( {
			url: wspAdminData.ajaxUrl,
			type: 'POST',
			data: {
				action: 'wsp_scan_media',
				nonce: wspAdminData.nonce
			},
			success: function ( response ) {

				$button.prop( 'disabled', false );

				if ( response.success ) {
					lastScanResults = response.data.files;
					renderScanResults( lastScanResults );
					$status.text( response.data.count + ' unused files found.' );
				} else {
					$status.text( response.data.message || 'Scan failed.' );
				}
			},
			error: function () {
				$button.prop( 'disabled', false );
				$status.text( 'An unexpected error occurred.' );
			}
		} );
	} );

	// results table
	function renderScanResults( files ) {

		var $tbody = $( '#wsp-results-body' );
		$tbody.empty();

		if ( files.length === 0 ) {
			$( '#wsp-scan-results' ).hide();
			return;
		}

		$.each( files, function ( index, file ) {

			var $row = $( '<tr></tr>' );

			var $checkboxCell = $( '<td></td>' );
			var $checkbox = $( '<input type="checkbox" class="wsp-file-checkbox" />' );
			$checkbox.val( file.id );
			$checkboxCell.append( $checkbox );

			var $titleCell = $( '<td></td>' ).text( file.title || file.file_url );
			var $typeCell = $( '<td></td>' ).text( file.mime_type );
			var $sizeCell = $( '<td></td>' ).text( formatFileSize( file.file_size ) );
			var $dateCell = $( '<td></td>' ).text( file.uploaded_at );

			$row.append( $checkboxCell, $titleCell, $typeCell, $sizeCell, $dateCell );
			$tbody.append( $row );
		} );

		$( '#wsp-scan-results' ).show();
	}

	// bulk selection
	$( document ).on( 'change', '#wsp-select-all', function () {
		var isChecked = $( this ).prop( 'checked' );
		$( '.wsp-file-checkbox' ).prop( 'checked', isChecked );
	} );

	
	$( '#wsp-quarantine-selected' ).on( 'click', function () {

		var $button = $( this );
		var selectedIds = [];

		$( '.wsp-file-checkbox:checked' ).each( function () {
			selectedIds.push( $( this ).val() );
		} );

		if ( selectedIds.length === 0 ) {
			alert( 'Please select at least one file.' );
			return;
		}

		if ( ! confirm( 'Quarantine ' + selectedIds.length + ' selected file(s)?' ) ) {
			return;
		}

		$button.prop( 'disabled', true );

		$.ajax( {
			url: wspAdminData.ajaxUrl,
			type: 'POST',
			data: {
				action: 'wsp_delete_files',
				nonce: wspAdminData.nonce,
				attachment_ids: selectedIds
			},
			success: function ( response ) {

				$button.prop( 'disabled', false );

				if ( response.success ) {
					location.reload();
				} else {
					alert( response.data.message || 'Operation failed.' );
				}
			},
			error: function () {
				$button.prop( 'disabled', false );
				alert( 'An unexpected error occurred.' );
			}
		} );
	} );

    // bytes to other formats
	function formatFileSize( bytes ) {

		if ( ! bytes ) {
			return '0 B';
		}

		var units = [ 'B', 'KB', 'MB', 'GB' ];
		var i = 0;

		while ( bytes >= 1024 && i < units.length - 1 ) {
			bytes /= 1024;
			i++;
		}

		return bytes.toFixed( 1 ) + ' ' + units[ i ];
	}
    
    // restore button
    $( document ).on( 'click', '.wsp-restore-file', function () {

        var $button = $( this );
        var attachmentId = $button.data( 'attachment-id' );

        if ( ! confirm( 'Restore this file from quarantine?' ) ) {
            return;
        }

        $button.prop( 'disabled', true );

        $.ajax( {
            url: wspAdminData.ajaxUrl,
            type: 'POST',
            data: {
                action: 'wsp_restore_file',
                nonce: wspAdminData.nonce,
                attachment_id: attachmentId
            },
            success: function ( response ) {

                if ( response.success ) {
                    location.reload();
                } else {
                    $button.prop( 'disabled', false );
                    alert( response.data.message || 'Restore failed.' );
                }
            },
            error: function () {
                $button.prop( 'disabled', false );
                alert( 'An unexpected error occurred.' );
            }
        } );
    } );

    // select all button
    $( document ).on( 'change', '#wsp-select-all-quarantine', function () {
        var isChecked = $( this ).prop( 'checked' );
        $( '.wsp-quarantine-checkbox' ).prop( 'checked', isChecked );
    } );

    // restore all button
    $( '#wsp-restore-selected' ).on( 'click', function () {

        var $button = $( this );
        var selectedIds = [];

        $( '.wsp-quarantine-checkbox:checked' ).each( function () {
            selectedIds.push( $( this ).val() );
        } );

        if ( selectedIds.length === 0 ) {
            alert( 'Please select at least one file.' );
            return;
        }

        if ( ! confirm( 'Restore ' + selectedIds.length + ' selected file(s)?' ) ) {
            return;
        }

        $button.prop( 'disabled', true );

        $.ajax( {
            url: wspAdminData.ajaxUrl,
            type: 'POST',
            data: {
                action: 'wsp_restore_files',
                nonce: wspAdminData.nonce,
                attachment_ids: selectedIds
            },
            success: function ( response ) {

                if ( response.success ) {
                    location.reload();
                } else {
                    $button.prop( 'disabled', false );
                    alert( response.data.message || 'Restore failed.' );
                }
            },
            error: function () {
                $button.prop( 'disabled', false );
                alert( 'An unexpected error occurred.' );
            }
        } );
    } );
    
    // force delete button
    $( document ).on( 'click', '.wsp-force-delete-file', function () {

        var $button = $( this );
        var attachmentId = $button.data( 'attachment-id' );

        if ( ! confirm( 'This will permanently delete the file. This cannot be undone. Continue?' ) ) {
            return;
        }

        $button.prop( 'disabled', true );

        $.ajax( {
            url: wspAdminData.ajaxUrl,
            type: 'POST',
            data: {
                action: 'wsp_force_delete_file',
                nonce: wspAdminData.nonce,
                attachment_id: attachmentId
            },
            success: function ( response ) {

                if ( response.success ) {
                    location.reload();
                } else {
                    $button.prop( 'disabled', false );
                    alert( response.data.message || 'Delete failed.' );
                }
            },
            error: function () {
                $button.prop( 'disabled', false );
                alert( 'An unexpected error occurred.' );
            }
        } );
    } );

    // delete selected files button
    $( '#wsp-delete-selected' ).on( 'click', function () {

        var $button = $( this );
        var selectedIds = [];

        $( '.wsp-quarantine-checkbox:checked' ).each( function () {
            selectedIds.push( $( this ).val() );
        } );

        if ( selectedIds.length === 0 ) {
            alert( 'Please select at least one file.' );
            return;
        }

        if ( ! confirm( 'This will permanently delete ' + selectedIds.length + ' file(s). This cannot be undone. Continue?' ) ) {
            return;
        }

        $button.prop( 'disabled', true );

        $.ajax( {
            url: wspAdminData.ajaxUrl,
            type: 'POST',
            data: {
                action: 'wsp_force_delete_files',
                nonce: wspAdminData.nonce,
                attachment_ids: selectedIds
            },
            success: function ( response ) {

                if ( response.success ) {
                    location.reload();
                } else {
                    $button.prop( 'disabled', false );
                    alert( response.data.message || 'Delete failed.' );
                }
            },
            error: function () {
                $button.prop( 'disabled', false );
                alert( 'An unexpected error occurred.' );
            }
        } );
    } );
} );