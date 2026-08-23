<?php

defined('ABSPATH') || exit('No Access !!!');
$logger        = new WSP_Logger();
$recent_logs   = $logger->get_logs( 10 );
$quarantine    = new WSP_Quarantine();
$quarantined   = $quarantine->get_quarantined_files();
?>

<div class="wrap wsp-dashboard">

	<h1><?php esc_html_e( 'Whisp - Auto Clean Media Library', 'whisp-auto-clean-media-library' ); ?></h1>

	<div class="wsp-dashboard-intro">
		<p><?php esc_html_e( 'Scan your media library to find unused files. Files found will be quarantined before permanent deletion, giving you time to review them.', 'whisp-auto-clean-media-library' ); ?></p>
	</div>

	<div class="wsp-scan-controls">
		<button type="button" id="wsp-start-scan" class="button button-primary">
			<?php esc_html_e( 'Start Scan', 'whisp-auto-clean-media-library' ); ?>
		</button>
		<span id="wsp-scan-status" class="wsp-scan-status"></span>
	</div>

	<div id="wsp-scan-results" class="wsp-scan-results" style="display:none;">

		<h2><?php esc_html_e( 'Unused Files Found', 'whisp-auto-clean-media-library' ); ?></h2>

		<table class="wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<th class="check-column">
						<input type="checkbox" id="wsp-select-all" />
					</th>
					<th><?php esc_html_e( 'File', 'whisp-auto-clean-media-library' ); ?></th>
					<th><?php esc_html_e( 'Type', 'whisp-auto-clean-media-library' ); ?></th>
					<th><?php esc_html_e( 'Size', 'whisp-auto-clean-media-library' ); ?></th>
					<th><?php esc_html_e( 'Uploaded', 'whisp-auto-clean-media-library' ); ?></th>
				</tr>
			</thead>
			<tbody id="wsp-results-body">
				<!-- ردیف‌ها با جاوااسکریپت و AJAX اینجا اضافه می‌شن -->
			</tbody>
		</table>

		<div class="wsp-bulk-actions">
			<button type="button" id="wsp-quarantine-selected" class="button button-secondary">
				<?php esc_html_e( 'Quarantine Selected', 'whisp-auto-clean-media-library' ); ?>
			</button>
		</div>
	</div>

	<hr />

    <div class="wsp-quarantine-section">
        <h2>
            <?php
            printf(
                /* translators: %d: number of quarantined files */
                esc_html__( 'Currently Quarantined (%d)', 'whisp-auto-clean-media-library' ),
                count( $quarantined )
            );
            ?>
        </h2>

        <?php if ( empty( $quarantined ) ) : ?>
            <p><?php esc_html_e( 'No files are currently in quarantine.', 'whisp-auto-clean-media-library' ); ?></p>
        <?php else : ?>

            <div class="wsp-quarantine-bulk-controls">
                <label>
                    <input type="checkbox" id="wsp-select-all-quarantine" />
                    <?php esc_html_e( 'Select All', 'whisp-auto-clean-media-library' ); ?>
                </label>
                <button type="button" id="wsp-restore-selected" class="button button-secondary">
                    <?php esc_html_e( 'Restore Selected', 'whisp-auto-clean-media-library' ); ?>
                </button>
                <button type="button" id="wsp-delete-selected" class="button button-link-delete">
                    <?php esc_html_e( 'Delete Selected Now', 'whisp-auto-clean-media-library' ); ?>
                </button>
            </div>

            <ul class="wsp-quarantine-list">
                <?php foreach ( $quarantined as $attachment ) : ?>
                    <li>
                        <span>
                            <input type="checkbox" class="wsp-quarantine-checkbox" value="<?php echo esc_attr( $attachment->ID ); ?>" />
                            <?php echo esc_html( get_the_title( $attachment->ID ) ); ?>
                            <span class="wsp-file-path"><?php echo esc_html( get_attached_file( $attachment->ID ) ); ?></span>
                        </span>
                        <span class="wsp-quarantine-actions">
                            <button
                                type="button"
                                class="button wsp-restore-file"
                                data-attachment-id="<?php echo esc_attr( $attachment->ID ); ?>"
                            >
                                <?php esc_html_e( 'Restore', 'whisp-auto-clean-media-library' ); ?>
                            </button>
                            <button
                                type="button"
                                class="button button-link-delete wsp-force-delete-file"
                                data-attachment-id="<?php echo esc_attr( $attachment->ID ); ?>"
                            >
                                <?php esc_html_e( 'Delete Now', 'whisp-auto-clean-media-library' ); ?>
                            </button>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>

        <?php endif; ?>
    </div>

	<hr />

	<div class="wsp-recent-logs">
		<h2><?php esc_html_e( 'Recent Activity', 'whisp-auto-clean-media-library' ); ?></h2>

		<?php if ( empty( $recent_logs ) ) : ?>
			<p><?php esc_html_e( 'No activity yet.', 'whisp-auto-clean-media-library' ); ?></p>
		<?php else : ?>
			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'File Path', 'whisp-auto-clean-media-library' ); ?></th>
						<th><?php esc_html_e( 'Size', 'whisp-auto-clean-media-library' ); ?></th>
						<th><?php esc_html_e( 'Action', 'whisp-auto-clean-media-library' ); ?></th>
						<th><?php esc_html_e( 'Date', 'whisp-auto-clean-media-library' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $recent_logs as $log ) : ?>
						<tr>
							<td><?php echo esc_html( $log->file_path ); ?></td>
							<td><?php echo esc_html( size_format( $log->file_size ) ); ?></td>
							<td><?php echo esc_html( ucfirst( $log->action ) ); ?></td>
							<td><?php echo esc_html( $log->created_at ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>

</div>