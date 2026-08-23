<?php
 /* 
 Plugin Name:       Whisp - Auto Clean Media Library
 Description:       Automatically removes unused media files to keep your WordPress library light, organized, and clutter‑free
 Version:           1.0.0
 Requires at least: 5.8
 Requires PHP:      7.4
 Author:            Z. Taheri
 Author URI:        https://profiles.wordpress.org/ztwpdeveloper
 License:           GPL v2 or later
 License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 Text Domain:       whisp-auto-clean-media-library
 Domain Path:       /languages
 */

defined('ABSPATH') || exit('No Access !!!');

// constants
define('WSP_VERSION', '1.0.0');
define('WSP_PLUGIN_FILE', __FILE__);
define('WSP_PLUGIN_DIR', plugin_dir_path( __FILE__ ));
define('WSP_PLUGIN_URL', plugin_dir_url( __FILE__ ));
define('WSP_PLUGIN_BASENAME', plugin_basename( __FILE__ ));

// loading autoloader
require_once WSP_PLUGIN_DIR . 'inc/wsp-autoloader.php';

$wsp_autoloader = new WSP_Autoloader();
$wsp_autoloader->register();


register_activation_hook( __FILE__, array( 'WSP_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'WSP_Deactivator', 'deactivate' ) );

WSP_Plugin::instance()->run();