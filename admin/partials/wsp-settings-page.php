<?php

defined('ABSPATH') || exit('No Access !!!');

$settings_manager = new WSP_Settings();
$settings         = $settings_manager->get_all();

// نمایش پیام‌های موفقیت/خطا (همون‌هایی که با add_settings_error ثبت شدن)
settings_errors( 'wsp_settings' );
?>

<div class="wrap wsp-settings-page">

	<h1><?php esc_html_e( 'Whisp Settings', 'whisp-auto-clean-media-library' ); ?></h1>

	<form method="post" action="">

		<?php
		// nonce field: تولید یه فیلد مخفی حاوی nonce برای بررسی امنیتی هنگام ارسال فرم
		wp_nonce_field( 'wsp_save_settings', 'wsp_settings_nonce' );
		?>

		<table class="form-table" role="presentation">

			<tr>
				<th scope="row">
					<label for="wsp_scan_frequency"><?php esc_html_e( 'Scan Frequency', 'whisp-auto-clean-media-library' ); ?></label>
				</th>
				<td>
					<select name="scan_frequency" id="wsp_scan_frequency">
						<option value="daily" <?php selected( $settings['scan_frequency'], 'daily' ); ?>>
							<?php esc_html_e( 'Daily', 'whisp-auto-clean-media-library' ); ?>
						</option>
						<option value="weekly" <?php selected( $settings['scan_frequency'], 'weekly' ); ?>>
							<?php esc_html_e( 'Weekly', 'whisp-auto-clean-media-library' ); ?>
						</option>
					</select>
					<p class="description">
						<?php esc_html_e( 'How often the plugin automatically scans the media library.', 'whisp-auto-clean-media-library' ); ?>
					</p>
				</td>
			</tr>

			<tr>
				<th scope="row">
					<label for="wsp_quarantine_days"><?php esc_html_e( 'Quarantine Period (days)', 'whisp-auto-clean-media-library' ); ?></label>
				</th>
				<td>
					<input
						type="number"
						name="quarantine_days"
						id="wsp_quarantine_days"
						value="<?php echo esc_attr( $settings['quarantine_days'] ); ?>"
						min="1"
						max="90"
						class="small-text"
					/>
					<p class="description">
						<?php esc_html_e( 'Number of days a file stays in quarantine before permanent deletion.', 'whisp-auto-clean-media-library' ); ?>
					</p>
				</td>
			</tr>

			<tr>
				<th scope="row">
					<?php esc_html_e( 'Auto-Delete', 'whisp-auto-clean-media-library' ); ?>
				</th>
				<td>
					<label for="wsp_auto_delete">
						<input
							type="checkbox"
							name="auto_delete"
							id="wsp_auto_delete"
							value="1"
							<?php checked( $settings['auto_delete'], true ); ?>
						/>
						<?php esc_html_e( 'Automatically quarantine files found during scheduled scans (without manual review).', 'whisp-auto-clean-media-library' ); ?>
					</label>
				</td>
			</tr>

			<tr>
				<th scope="row">
					<label for="wsp_excluded_folders"><?php esc_html_e( 'Excluded Folders', 'whisp-auto-clean-media-library' ); ?></label>
				</th>
				<td>
					<textarea
						name="excluded_folders[]"
						id="wsp_excluded_folders"
						rows="4"
						class="large-text"
					><?php echo esc_textarea( implode( "\n", $settings['excluded_folders'] ) ); ?></textarea>
					<p class="description">
						<?php esc_html_e( 'One folder path per line. Files inside these folders will never be scanned or deleted.', 'whisp-auto-clean-media-library' ); ?>
					</p>
				</td>
			</tr>

		</table>

		<?php submit_button( __( 'Save Settings', 'whisp-auto-clean-media-library' ) ); ?>

	</form>

</div>