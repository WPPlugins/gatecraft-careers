<?php
/**
 * Plugin Name:       Gatecraft Careers
 * Description:       A careers page and hiring workflow for your own company: post jobs, take applications with a resume, and move each one through clear stages.
 * Version:           2026.1.3.4
 * Requires at least: 7.0
 * Requires PHP:      8.1
 * Author:            Gatecraft Japan
 * Author URI:        https://gatecraftjp.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       gatecraft-careers
 * Domain Path:       /languages
 */

declare(strict_types=1);

namespace GatecraftCareers;

if (!defined('ABSPATH')) exit;

// Another copy is already running from a different folder: stay switched off instead of redeclaring everything.
if (defined('GCCAREERS_VERSION')) return;

define('GCCAREERS_VERSION', '2026.1.3.4');
define('GCCAREERS_DB_VERSION', 4);
define('GCCAREERS_FILE', __FILE__);
define('GCCAREERS_DIR', plugin_dir_path(__FILE__));
define('GCCAREERS_URL', plugin_dir_url(__FILE__));

require_once GCCAREERS_DIR . 'includes/input.php';
require_once GCCAREERS_DIR . 'includes/db.php';
require_once GCCAREERS_DIR . 'includes/security.php';
require_once GCCAREERS_DIR . 'includes/roles.php';
require_once GCCAREERS_DIR . 'includes/install.php';
require_once GCCAREERS_DIR . 'includes/jobs.php';
require_once GCCAREERS_DIR . 'includes/mailer.php';
require_once GCCAREERS_DIR . 'includes/resumes.php';
require_once GCCAREERS_DIR . 'includes/applications.php';
require_once GCCAREERS_DIR . 'includes/workflow.php';
require_once GCCAREERS_DIR . 'includes/router.php';
require_once GCCAREERS_DIR . 'includes/http/admin.php';
require_once GCCAREERS_DIR . 'includes/http/hiring.php';
require_once GCCAREERS_DIR . 'includes/http/public.php';
require_once GCCAREERS_DIR . 'includes/elementor.php';

register_activation_hook(__FILE__, __NAMESPACE__ . '\\install');
register_deactivation_hook(__FILE__, __NAMESPACE__ . '\\deactivate');

