<?php

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || ((int)($_SERVER['SERVER_PORT'] ?? 0) === 443);

    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $isHttps
    ]);
    session_start();
}

function e($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function base_url($path = '') {
    static $base = null;
    if ($base === null) {
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $scriptFile = str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME'] ?? '');
        $appRoot = str_replace('\\', '/', realpath(__DIR__ . '/..') ?: '');
        if ($appRoot && $scriptFile && stripos($scriptFile, $appRoot) === 0) {
            $rel = substr($scriptFile, strlen($appRoot));
            if ($rel !== '' && strcasecmp(substr($scriptName, -strlen($rel)), $rel) === 0) {
                $base = rtrim(substr($scriptName, 0, -strlen($rel)), '/');
            } else {
                $base = '';
            }
        } else {
            $base = '';
        }
    }
    return $base . '/' . ltrim($path, '/');
}

function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf() {
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token) && hash_equals(csrf_token(), $token);
}

function allowed_languages() {
    return ['en', 'ta', 'si'];
}

function normalize_language($lang) {
    return in_array($lang, allowed_languages(), true) ? $lang : 'en';
}

function logged_in() {
    return !empty($_SESSION['user_id']);
}

function is_admin() {
    return logged_in() && (($_SESSION['role'] ?? '') === 'admin');
}

function require_admin($pdo) {
    require_login();
    $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$_SESSION['user_id']]);
    $role = $stmt->fetchColumn();
    if ($role !== 'admin') {
        $_SESSION['role'] = $role ?: 'user';
        http_response_code(403);
        die(e(t('admin_access_only')));
    }
    $_SESSION['role'] = 'admin';
}

function require_login() {
    if (!logged_in()) {
        header('Location: ' . base_url('login.php'));
        exit;
    }
}

/* Language settings */

function current_language() {
    return normalize_language($_SESSION['language'] ?? 'en');
}

/* Translation dictionary */

function t($key) {

    $translations = [

        'en' => [
            'home' => 'Home',
            'map' => 'Map',
            'analytics' => 'Analytics',
            'dashboard' => 'Dashboard',
            'notifications' => 'Notifications',
            'login' => 'Login',
            'register' => 'Register',
            'logout' => 'Logout',
            'admin' => 'Admin',
            'choose_language' => 'Choose Your Language',
            'language_description' => 'Select your preferred language to continue.',
            'continue' => 'Continue',
            'community' => 'COMMUNITY POWER MONITORING',
            'stay_informed' => 'Stay Informed.',
            'stay_connected' => 'Stay Connected.',
            'hero_description' => 'Monitor unexpected electricity interruptions, explore affected areas and receive community-based updates through one simple platform.',
            'get_started' => 'Get Started',
            'explore_map' => 'Explore Map',
            'community_platform' => 'Community-powered information platform',
            'community_data' => 'COMMUNITY DATA',
            'electricity_updates' => 'Electricity Updates',
            'area_updates' => 'Stay updated about reported interruptions in your preferred areas.',
            'area_monitoring' => 'Area monitoring',
            'available' => 'Available',
            'area_tracking' => 'Area Tracking',
            'community_map' => 'Explore the community map',
            'total_reports' => 'Total Reports',
            'active_reports' => 'Active Reports',
            'monitored_areas' => 'Monitored Areas',
            'our_features' => 'OUR FEATURES',
            'everything' => 'Everything You Need',
            'one_platform' => 'In One Platform',
            'feature_description' => 'Useful tools to understand and follow electricity interruption information.',
            'area_monitoring_title' => 'Area Monitoring',
            'area_monitoring_desc' => 'Select your preferred areas and follow their electricity updates.',
            'explore' => 'Explore',
            'report_title' => 'Report Interruption',
            'report_desc' => 'Submit unexpected electricity interruption reports in your area.',
            'report_now' => 'Report Now',
            'map_title' => 'Interactive Map',
            'map_desc' => 'View community-reported affected areas using an interactive map.',
            'view_map' => 'View Map',
            'notifications_title' => 'Notifications',
            'notifications_desc' => 'Receive in-app notifications about updates in your followed areas.',
            'view_updates' => 'View Updates',
            'analytics_title' => 'Area Analytics',
            'analytics_desc' => 'Explore statistics based on community-submitted reports.',
            'view_analytics' => 'View Analytics',
            'community_updates' => 'Community Updates',
            'community_desc' => 'Follow incident status updates shared by the community.',
            'learn_more' => 'Learn More',
            'simple_process' => 'SIMPLE PROCESS',
            'how_it_works' => 'How PowerWatch Works',
            'three_steps' => 'Three simple steps to stay informed.',
            'create_account' => 'Create Account',
            'create_desc' => 'Register and choose your preferred language and areas.',
            'follow_updates' => 'Follow Updates',
            'follow_desc' => 'View community reports and affected areas on the map.',
            'stay_updated' => 'Stay Informed',
            'updated_desc' => 'Receive in-app updates about incidents in your followed areas.',
            'join_community' => 'JOIN THE COMMUNITY',
            'your_area' => 'Your Area.',
            'join_desc' => 'Create your account and start following electricity interruption updates.',
            'join_powerwatch' => 'Join PowerWatch',
            'important' => 'Important Information',
            'disclaimer' => 'PowerWatch is an independent community-based information platform. Reports and restoration updates are based on information submitted by users and platform administrators. This platform is not officially connected to CEB and does not independently detect electricity supply status.',
            'site_title' => 'PowerWatch | Electricity Monitoring System',
            'language_page_title' => 'PowerWatch - Choose Language',
            'language_footer' => 'PowerWatch - Electricity Monitoring System',
            'select_language' => 'Select language',
            'footer_text' => 'PowerWatch · Community information only · Not affiliated with CEB',
            'invalid_request' => 'Invalid request. Please try again.',
            'welcome_back' => 'Welcome back',
            'email' => 'Email',
            'password' => 'Password',
            'invalid_credentials' => 'Incorrect email or password.',
            'create_your_account' => 'Create your account',
            'choose_language_first' => 'Choose your language first.',
            'preferred_language' => 'Preferred language',
            'full_name' => 'Full name',
            'password_min_label' => 'Password (8+ characters)',
            'registration_failed' => 'Email already registered or registration failed.',
            'invalid_registration' => 'Enter valid details. Password must contain at least 8 characters.',
            'interruption_map' => 'Interruption Map',
            'community_interruption_map' => 'Community interruption map',
            'map_disclaimer' => 'Pins show approximate area locations based on community reports, not live grid sensors or official CEB data.',
            'community_report_analytics' => 'Community Report Analytics',
            'analytics_subtitle' => 'Reports submitted by community members.',
            'area' => 'Area',
            'hello_user' => 'Hello',
            'followed_areas' => 'Followed areas',
            'no_areas_selected' => 'No areas selected yet',
            'report_interruption' => 'Report interruption',
            'edit_preferences' => 'Edit preferences',
            'latest_updates' => 'Latest updates in your areas',
            'updated' => 'Updated',
            'no_area_reports' => 'No reports in your followed areas yet.',
            'my_notifications' => 'My Notifications',
            'no_notifications' => 'No notifications available yet.',
            'my_preferences' => 'My preferences',
            'language' => 'Language',
            'follow_your_areas' => 'Follow your areas',
            'save_preferences' => 'Save preferences',
            'report_page_title' => 'Report',
            'report_heading' => 'Report an interruption',
            'report_privacy_note' => 'Do not enter your home address. Choose the general area only.',
            'what_happened' => 'What happened?',
            'report_placeholder' => 'Describe what you observed...',
            'submit_report' => 'Submit report',
            'invalid_area' => 'Please select a valid area.',
            'description_required' => 'Please describe the interruption.',
            'confirmation_added' => 'Your confirmation was added to the existing incident.',
            'report_submitted' => 'Report submitted successfully.',
            'admin_dashboard' => 'Admin dashboard',
            'admin_access_only' => 'Admin access only.',
            'admin_disclaimer' => 'Admin review manages platform reports; it does not verify the electricity network.',
            'invalid_incident_status' => 'Invalid incident or status.',
            'incident_not_found' => 'Incident not found.',
            'incident_status_updated' => 'Incident status updated.',
            'update_status' => 'Update status',
            'no_incidents' => 'No incidents reported yet.',
            'status_reported' => 'reported',
            'status_investigating' => 'investigating',
            'status_possible_restoration' => 'possible restoration',
            'status_community_restored' => 'community restored',
            'status_resolved' => 'resolved',
            'notif_new_report' => 'A new interruption report was submitted for an area you follow.',
            'notif_status_updated' => 'An incident status was updated to:',
            'unread_notifications' => 'Unread notifications',
            'confirmation_singular' => '1 confirmation',
            'confirmation_plural' => '%d confirmations',
            'confidence_low' => 'Single report — check your breaker/fuse first',
            'confidence_medium' => 'Multiple reports in area',
            'confidence_high' => 'Confirmed community outage',
            'still_no_power' => 'Still No Power',
            'power_is_back' => 'Power Is Back',
            'your_vote' => 'Your vote',
            'vote_outage_label' => 'No power',
            'vote_restored_label' => 'Power back',
            'vote_saved_outage' => 'Your opinion was saved: Still no power.',
            'vote_saved_restored' => 'Your opinion was saved: Power is back.',
            'vote_invalid' => 'Invalid vote or incident.',
            'vote_closed' => 'This incident is already resolved.',
            'legend_title' => 'Color Guide',
            'legend_map_red' => 'Active power cut (reported / investigating)',
            'legend_map_orange' => 'Possible restoration',
            'legend_map_green' => 'Community restored',
            'legend_conf_low' => '1 confirmation — check your breaker/fuse',
            'legend_conf_medium' => '2–4 confirmations — multiple reports',
            'legend_conf_high' => '5+ confirmations — confirmed outage',
            'notif_possible_restoration' => 'Community members reported power may be returning in an area you follow.',
            'notif_community_restored' => 'Community members reported power is back in an area you follow.',
            'notif_reopened_outage' => 'Users reported power is still out in an area you follow.',
            'just_now' => 'just now',
            'min_ago_singular' => '1 minute ago',
            'mins_ago' => '%d minutes ago',
            'hour_ago_singular' => '1 hour ago',
            'hours_ago' => '%d hours ago',
            'day_ago_singular' => '1 day ago',
            'days_ago' => '%d days ago',
            'started_ago' => 'Started %s',
            'lasted_duration' => 'Lasted %s',
            'last_updated_ago' => 'Last updated %s',
            'stale_update_note' => 'Older update — confirm current status',
            'auto_restored_note' => 'Status automatically updated by community confirmations',
            'more_confirm_for_restored' => '%d more "Power Is Back" confirmation(s) needed for Community Restored',
            'duration_min_singular' => '1 minute',
            'duration_mins' => '%d minutes',
            'duration_hour_singular' => '1 hour',
            'duration_hours' => '%d hours',
            'duration_hours_mins' => '%s %s',
            'filter_all' => 'All',
            'filter_active' => 'Active Cuts',
            'filter_possible' => 'Possible Restoration',
            'filter_restored' => 'Restored',
            'zoom_to_area' => 'Jump to area...',
            'no_matching_items' => 'No matching incidents for this filter.',
            'issue_type' => 'Issue type (optional)',
            'issue_none' => 'Not specified',
            'issue_sudden_cut' => 'Sudden cut',
            'issue_low_voltage' => 'Low voltage / flickering',
            'issue_storm_rain' => 'Storm / rain',
            'issue_fallen_wire' => 'Fallen tree / wire',
            'issue_transformer_issue' => 'Transformer issue',
            'safety_warning_title' => 'Safety Warning',
            'safety_warning_text' => 'Stay far away from downed power lines, damaged poles, or sparking transformers. Report dangerous faults immediately to the official CEB fault hotline.',
            'share_copy' => 'Copy update',
            'share_copied' => 'Copied!',
            'share_whatsapp' => 'Share on WhatsApp',
            'share_summary_tpl' => 'PowerWatch update — %s: %s (%s). Votes — No power: %d, Power back: %d.',
            'manage_areas_btn' => 'Add / Manage Areas',
            'empty_areas_hint' => 'Select the towns you want to follow so unexpected power cuts appear here.',
            'change_password' => 'Change Password',
            'current_password' => 'Current password',
            'new_password' => 'New password (8+ characters)',
            'confirm_password' => 'Confirm new password',
            'password_wrong' => 'Current password is incorrect.',
            'password_mismatch' => 'New passwords do not match.',
            'password_short' => 'New password must contain at least 8 characters.',
            'password_updated' => 'Password updated successfully.',
            'admin_summary_areas' => 'Areas',
            'admin_summary_incidents' => 'Total Incidents',
            'admin_summary_active' => 'Active Now',
            'manage_areas' => 'Manage Areas',
            'add_area' => 'Add Area',
            'area_name' => 'Area name',
            'latitude' => 'Latitude',
            'longitude' => 'Longitude',
            'area_added' => 'Area added successfully.',
            'area_deleted' => 'Area deleted.',
            'area_invalid' => 'Enter a valid area name and coordinates (lat -90 to 90, lng -180 to 180).',
            'area_in_use' => 'Cannot delete this area because incidents reference it. Delete those incidents first.',
            'area_exists' => 'An area with that name already exists.',
            'delete_btn' => 'Delete',
            'delete_incident_confirm' => 'Delete this incident and all its reports/votes?',
            'delete_area_confirm' => 'Delete this area?',
            'incident_deleted' => 'Incident deleted.',
            'analytics_active_now' => 'Active Now',
            'analytics_restored_resolved' => 'Restored / Resolved',
            'analytics_most_affected' => 'Most Affected Area',
            'analytics_chart_title' => 'Reports by Area',
            'analytics_none' => 'None',
            'active_col' => 'Active',
            'resolved_col' => 'Restored',
            'report_too_long' => 'Description must be 1000 characters or fewer.',
            'report_cooldown' => 'You already submitted a report for this incident recently. Please wait 2 minutes.'
        ],

        'ta' => [
            'home' => 'முகப்பு',
            'map' => 'வரைபடம்',
            'analytics' => 'புள்ளிவிவரங்கள்',
            'dashboard' => 'டாஷ்போர்டு',
            'notifications' => 'அறிவிப்புகள்',
            'login' => 'உள்நுழைவு',
            'register' => 'பதிவு செய்யுங்கள்',
            'logout' => 'வெளியேறு',
            'admin' => 'நிர்வாகம்',
            'choose_language' => 'உங்கள் மொழியைத் தேர்ந்தெடுக்கவும்',
            'language_description' => 'தொடர உங்கள் விருப்பமான மொழியைத் தேர்வு செய்யுங்கள்.',
            'continue' => 'தொடரவும்',
            'community' => 'சமூக மின்சார கண்காணிப்பு',
            'stay_informed' => 'தகவலுடன் இருங்கள்.',
            'stay_connected' => 'இணைந்திருங்கள்.',
            'hero_description' => 'எதிர்பாராத மின்தடைகளை கண்காணித்து, பாதிக்கப்பட்ட பகுதிகளைப் பார்த்து, சமூகத்தின் மூலம் பகிரப்படும் தகவல்களைப் பெறுங்கள்.',
            'get_started' => 'தொடங்குங்கள்',
            'explore_map' => 'வரைபடத்தைப் பாருங்கள்',
            'community_platform' => 'சமூகத்தின் மூலம் இயங்கும் தகவல் தளம்',
            'community_data' => 'சமூகத் தகவல்',
            'electricity_updates' => 'மின்சார அறிவிப்புகள்',
            'area_updates' => 'நீங்கள் தேர்ந்தெடுத்த பகுதிகளின் மின்தடைத் தகவல்களைப் பெறுங்கள்.',
            'area_monitoring' => 'பகுதி கண்காணிப்பு',
            'available' => 'கிடைக்கிறது',
            'area_tracking' => 'பகுதி கண்காணிப்பு',
            'community_map' => 'சமூக வரைபடத்தைப் பாருங்கள்',
            'total_reports' => 'மொத்த அறிக்கைகள்',
            'active_reports' => 'செயலில் உள்ள அறிக்கைகள்',
            'monitored_areas' => 'கண்காணிக்கப்படும் பகுதிகள்',
            'our_features' => 'எங்கள் வசதிகள்',
            'everything' => 'உங்களுக்குத் தேவையான அனைத்தும்',
            'one_platform' => 'ஒரே தளத்தில்',
            'feature_description' => 'மின்தடைத் தகவல்களை அறிந்து பின்தொடர உதவும் வசதிகள்.',
            'area_monitoring_title' => 'பகுதி கண்காணிப்பு',
            'area_monitoring_desc' => 'உங்களுக்கு விருப்பமான பகுதிகளைத் தேர்ந்தெடுத்து மின்சாரத் தகவல்களைப் பின்தொடருங்கள்.',
            'explore' => 'பாருங்கள்',
            'report_title' => 'மின்தடை அறிக்கை',
            'report_desc' => 'உங்கள் பகுதியில் ஏற்படும் எதிர்பாராத மின்தடைகளைப் பதிவு செய்யுங்கள்.',
            'report_now' => 'இப்போது பதிவு செய்யுங்கள்',
            'map_title' => 'ஊடாடும் வரைபடம்',
            'map_desc' => 'சமூகத்தால் அறிவிக்கப்பட்ட பாதிக்கப்பட்ட பகுதிகளை வரைபடத்தில் பாருங்கள்.',
            'view_map' => 'வரைபடத்தைப் பாருங்கள்',
            'notifications_title' => 'அறிவிப்புகள்',
            'notifications_desc' => 'நீங்கள் பின்தொடரும் பகுதிகளின் புதிய தகவல்களைப் பெறுங்கள்.',
            'view_updates' => 'புதிய தகவல்கள்',
            'analytics_title' => 'பகுதி புள்ளிவிவரங்கள்',
            'analytics_desc' => 'சமூக அறிக்கைகளின் அடிப்படையிலான புள்ளிவிவரங்களைப் பாருங்கள்.',
            'view_analytics' => 'புள்ளிவிவரங்களைப் பாருங்கள்',
            'community_updates' => 'சமூகத் தகவல்கள்',
            'community_desc' => 'சமூகம் பகிரும் மின்தடை நிலை மாற்றங்களைப் பின்தொடருங்கள்.',
            'learn_more' => 'மேலும் அறிய',
            'simple_process' => 'எளிய செயல்முறை',
            'how_it_works' => 'PowerWatch எவ்வாறு செயல்படுகிறது?',
            'three_steps' => 'தகவலுடன் இருக்க மூன்று எளிய படிகள்.',
            'create_account' => 'கணக்கை உருவாக்குங்கள்',
            'create_desc' => 'பதிவு செய்து உங்கள் மொழி மற்றும் பகுதிகளைத் தேர்ந்தெடுங்கள்.',
            'follow_updates' => 'தகவல்களைப் பின்தொடருங்கள்',
            'follow_desc' => 'சமூக அறிக்கைகளையும் பாதிக்கப்பட்ட பகுதிகளையும் வரைபடத்தில் பாருங்கள்.',
            'stay_updated' => 'தகவலுடன் இருங்கள்',
            'updated_desc' => 'நீங்கள் பின்தொடரும் பகுதிகளின் புதிய தகவல்களைப் பெறுங்கள்.',
            'join_community' => 'சமூகத்துடன் இணையுங்கள்',
            'your_area' => 'உங்கள் பகுதி.',
            'join_desc' => 'கணக்கை உருவாக்கி மின்தடைத் தகவல்களைப் பின்தொடரத் தொடங்குங்கள்.',
            'join_powerwatch' => 'PowerWatch-ல் இணையுங்கள்',
            'important' => 'முக்கியமான தகவல்',
            'disclaimer' => 'PowerWatch என்பது சுயாதீனமான சமூக அடிப்படையிலான தகவல் தளமாகும். அறிக்கைகள் மற்றும் மின்சாரம் மீண்டும் கிடைத்தது தொடர்பான தகவல்கள் பயனர்கள் மற்றும் நிர்வாகிகள் வழங்கும் தகவல்களின் அடிப்படையில் அமையும். இது CEB நிறுவனத்துடன் அதிகாரப்பூர்வமாக இணைக்கப்படவில்லை. மின்சார நிலையை தானாகக் கண்டறியாது.',
            'site_title' => 'PowerWatch | மின்சார கண்காணிப்பு அமைப்பு',
            'language_page_title' => 'PowerWatch - மொழியைத் தேர்ந்தெடுக்கவும்',
            'language_footer' => 'PowerWatch - மின்சார கண்காணிப்பு அமைப்பு',
            'select_language' => 'மொழியைத் தேர்ந்தெடுக்கவும்',
            'footer_text' => 'PowerWatch · சமூகத் தகவல் மட்டுமே · CEB உடன் இணைக்கப்படவில்லை',
            'invalid_request' => 'தவறான கோரிக்கை. மீண்டும் முயற்சிக்கவும்.',
            'welcome_back' => 'மீண்டும் வருக',
            'email' => 'மின்னஞ்சல்',
            'password' => 'கடவுச்சொல்',
            'invalid_credentials' => 'தவறான மின்னஞ்சல் அல்லது கடவுச்சொல்.',
            'create_your_account' => 'உங்கள் கணக்கை உருவாக்குங்கள்',
            'choose_language_first' => 'முதலில் உங்கள் மொழியைத் தேர்ந்தெடுக்கவும்.',
            'preferred_language' => 'விருப்பமான மொழி',
            'full_name' => 'முழுப் பெயர்',
            'password_min_label' => 'கடவுச்சொல் (8+ எழுத்துகள்)',
            'registration_failed' => 'இந்த மின்னஞ்சல் ஏற்கனவே பதிவு செய்யப்பட்டுள்ளது அல்லது பதிவு தோல்வியடைந்தது.',
            'invalid_registration' => 'சரியான விவரங்களை உள்ளிடவும். கடவுச்சொல்லில் குறைந்தது 8 எழுத்துகள் இருக்க வேண்டும்.',
            'interruption_map' => 'மின்தடை வரைபடம்',
            'community_interruption_map' => 'சமூக மின்தடை வரைபடம்',
            'map_disclaimer' => 'குறியீடுகள் சமூக அறிக்கைகளின் அடிப்படையில் தோராயமான இடங்களைக் காட்டுகின்றன; இது நேரடி சென்சார் அல்லது அதிகாரப்பூர்வ CEB தகவல் அல்ல.',
            'community_report_analytics' => 'சமூக அறிக்கை புள்ளிவிவரங்கள்',
            'analytics_subtitle' => 'சமூக உறுப்பினர்களால் சமர்ப்பிக்கப்பட்ட அறிக்கைகள்.',
            'area' => 'பகுதி',
            'hello_user' => 'வணக்கம்',
            'followed_areas' => 'பின்தொடரும் பகுதிகள்',
            'no_areas_selected' => 'இன்னும் பகுதிகள் தேர்ந்தெடுக்கப்படவில்லை',
            'report_interruption' => 'மின்தடையைப் பதிவு செய்',
            'edit_preferences' => 'விருப்பங்களைத் திருத்து',
            'latest_updates' => 'உங்கள் பகுதிகளின் சமீபத்திய தகவல்கள்',
            'updated' => 'புதுப்பிக்கப்பட்டது',
            'no_area_reports' => 'நீங்கள் பின்தொடரும் பகுதிகளில் இன்னும் அறிக்கைகள் இல்லை.',
            'my_notifications' => 'எனது அறிவிப்புகள்',
            'no_notifications' => 'இன்னும் அறிவிப்புகள் இல்லை.',
            'my_preferences' => 'எனது விருப்பங்கள்',
            'language' => 'மொழி',
            'follow_your_areas' => 'உங்கள் பகுதிகளைப் பின்தொடரவும்',
            'save_preferences' => 'விருப்பங்களைச் சேமி',
            'report_page_title' => 'அறிக்கை',
            'report_heading' => 'மின்தடையைப் பதிவு செய்யுங்கள்',
            'report_privacy_note' => 'உங்கள் வீட்டு முகவரியை உள்ளிட வேண்டாம். பொதுவான பகுதியை மட்டும் தேர்ந்தெடுக்கவும்.',
            'what_happened' => 'என்ன நடந்தது?',
            'report_placeholder' => 'நீங்கள் கவனித்ததை விவரிக்கவும்...',
            'submit_report' => 'அறிக்கையைச் சமர்ப்பி',
            'invalid_area' => 'சரியான பகுதியைத் தேர்ந்தெடுக்கவும்.',
            'description_required' => 'மின்தடை குறித்து விவரிக்கவும்.',
            'confirmation_added' => 'உங்கள் உறுதிப்படுத்தல் ஏற்கனவே உள்ள சம்பவத்தில் சேர்க்கப்பட்டது.',
            'report_submitted' => 'அறிக்கை வெற்றிகரமாகச் சமர்ப்பிக்கப்பட்டது.',
            'admin_dashboard' => 'நிர்வாக டாஷ்போர்டு',
            'admin_access_only' => 'நிர்வாகிக்கு மட்டுமே அனுமதி.',
            'admin_disclaimer' => 'நிர்வாக ஆய்வு தள அறிக்கைகளை மட்டுமே நிர்வகிக்கிறது; மின்சார வலையமைப்பை உறுதிப்படுத்தாது.',
            'invalid_incident_status' => 'தவறான சம்பவம் அல்லது நிலை.',
            'incident_not_found' => 'சம்பவம் கிடைக்கவில்லை.',
            'incident_status_updated' => 'சம்பவ நிலை புதுப்பிக்கப்பட்டது.',
            'update_status' => 'நிலையைப் புதுப்பி',
            'no_incidents' => 'இன்னும் எந்தச் சம்பவமும் பதிவு செய்யப்படவில்லை.',
            'status_reported' => 'பதிவு செய்யப்பட்டது',
            'status_investigating' => 'ஆய்வு செய்யப்படுகிறது',
            'status_possible_restoration' => 'மின்சாரம் திரும்பியிருக்கலாம்',
            'status_community_restored' => 'சமூகத்தால் மீட்டமைக்கப்பட்டது',
            'status_resolved' => 'தீர்க்கப்பட்டது',
            'notif_new_report' => 'நீங்கள் பின்தொடரும் பகுதிக்கு புதிய மின்தடை அறிக்கை சமர்ப்பிக்கப்பட்டுள்ளது.',
            'notif_status_updated' => 'ஒரு சம்பவத்தின் நிலை இவ்வாறு புதுப்பிக்கப்பட்டுள்ளது:',
            'unread_notifications' => 'படிக்காத அறிவிப்புகள்',
            'confirmation_singular' => '1 உறுதிப்படுத்தல்',
            'confirmation_plural' => '%d உறுதிப்படுத்தல்கள்',
            'confidence_low' => 'ஒற்றை அறிக்கை — முதலில் உங்கள் பிரேக்கர்/ஃபியூஸைச் சரிபார்க்கவும்',
            'confidence_medium' => 'பகுதியில் பல அறிக்கைகள்',
            'confidence_high' => 'உறுதிப்படுத்தப்பட்ட சமூக மின்தடை',
            'still_no_power' => 'இன்னும் மின்சாரம் இல்லை',
            'power_is_back' => 'மின்சாரம் வந்துவிட்டது',
            'your_vote' => 'உங்கள் கருத்து',
            'vote_outage_label' => 'மின்சாரம் இல்லை',
            'vote_restored_label' => 'மின்சாரம் திரும்பியது',
            'vote_saved_outage' => 'உங்கள் கருத்து சேமிக்கப்பட்டது: இன்னும் மின்சாரம் இல்லை.',
            'vote_saved_restored' => 'உங்கள் கருத்து சேமிக்கப்பட்டது: மின்சாரம் வந்துவிட்டது.',
            'vote_invalid' => 'தவறான வாக்கு அல்லது சம்பவம்.',
            'vote_closed' => 'இந்தச் சம்பவம் ஏற்கனவே தீர்க்கப்பட்டுவிட்டது.',
            'legend_title' => 'நிற வழிகாட்டி',
            'legend_map_red' => 'செயலில் உள்ள மின்தடை (பதிவு / ஆய்வு)',
            'legend_map_orange' => 'மின்சாரம் திரும்பியிருக்கலாம்',
            'legend_map_green' => 'சமூகத்தால் மீட்டமைக்கப்பட்டது',
            'legend_conf_low' => '1 உறுதிப்படுத்தல் — பிரேக்கர்/ஃபியூஸைச் சரிபார்க்கவும்',
            'legend_conf_medium' => '2–4 உறுதிப்படுத்தல்கள் — பல அறிக்கைகள்',
            'legend_conf_high' => '5+ உறுதிப்படுத்தல்கள் — உறுதிப்படுத்தப்பட்ட மின்தடை',
            'notif_possible_restoration' => 'நீங்கள் பின்தொடரும் பகுதியில் மின்சாரம் திரும்பியிருக்கலாம் என சமூகத்தினர் அறிவித்துள்ளனர்.',
            'notif_community_restored' => 'நீங்கள் பின்தொடரும் பகுதியில் மின்சாரம் வந்துவிட்டது என சமூகத்தினர் அறிவித்துள்ளனர்.',
            'notif_reopened_outage' => 'நீங்கள் பின்தொடரும் பகுதியில் இன்னும் மின்சாரம் இல்லை என பயனர்கள் அறிவித்துள்ளனர்.',
            'just_now' => 'இப்போதுதான்',
            'min_ago_singular' => '1 நிமிடத்திற்கு முன்',
            'mins_ago' => '%d நிமிடங்களுக்கு முன்',
            'hour_ago_singular' => '1 மணி நேரத்திற்கு முன்',
            'hours_ago' => '%d மணி நேரங்களுக்கு முன்',
            'day_ago_singular' => '1 நாளுக்கு முன்',
            'days_ago' => '%d நாட்களுக்கு முன்',
            'started_ago' => '%s தொடங்கியது',
            'lasted_duration' => 'நீடித்த நேரம்: %s',
            'last_updated_ago' => 'கடைசியாகப் புதுப்பிக்கப்பட்டது: %s',
            'stale_update_note' => 'பழைய தகவல் — தற்போதைய நிலையை உறுதிப்படுத்தவும்',
            'auto_restored_note' => 'சமூக உறுதிப்படுத்தல்களால் நிலை தானாகப் புதுப்பிக்கப்பட்டது',
            'more_confirm_for_restored' => 'சமூகத்தால் மீட்டமைக்கப்பட்டது ஆக இன்னும் %d "மின்சாரம் வந்துவிட்டது" உறுதிப்படுத்தல்(கள்) தேவை',
            'duration_min_singular' => '1 நிமிடம்',
            'duration_mins' => '%d நிமிடங்கள்',
            'duration_hour_singular' => '1 மணி நேரம்',
            'duration_hours' => '%d மணி நேரம்',
            'duration_hours_mins' => '%s %s',
            'filter_all' => 'அனைத்தும்',
            'filter_active' => 'செயலில் உள்ள மின்தடைகள்',
            'filter_possible' => 'மின்சாரம் திரும்பியிருக்கலாம்',
            'filter_restored' => 'மீட்டமைக்கப்பட்டது',
            'zoom_to_area' => 'பகுதிக்குச் செல்ல...',
            'no_matching_items' => 'இந்த வடிகட்டிக்குப் பொருந்தும் சம்பவங்கள் இல்லை.',
            'issue_type' => 'பிரச்சனை வகை (விருப்பத்திற்குரியது)',
            'issue_none' => 'குறிப்பிடப்படவில்லை',
            'issue_sudden_cut' => 'திடீர் மின்தடை',
            'issue_low_voltage' => 'குறைந்த மின்னழுத்தம் / மின்னல்',
            'issue_storm_rain' => 'புயல் / மழை',
            'issue_fallen_wire' => 'விழுந்த மரம் / கம்பி',
            'issue_transformer_issue' => 'மின்மாற்றி (டிரான்ஸ்பார்மர்) பிரச்சனை',
            'safety_warning_title' => 'பாதுகாப்பு எச்சரிக்கை',
            'safety_warning_text' => 'அறுந்து விழுந்த மின் கம்பிகள், சேதமடைந்த கம்பங்கள் அல்லது தீப்பொறி வரும் மின்மாற்றிகளிலிருந்து விலகி இருங்கள். உடனடியாக அதிகாரப்பூர்வ CEB பழுது சேவை எண்ணுக்குத் தெரிவிக்கவும்.',
            'share_copy' => 'நகலெடு',
            'share_copied' => 'நகலெடுக்கப்பட்டது!',
            'share_whatsapp' => 'WhatsApp-ல் பகிர்',
            'share_summary_tpl' => 'PowerWatch தகவல் — %s: %s (%s). வாக்குகள் — மின்சாரம் இல்லை: %d, திரும்பியது: %d.',
            'manage_areas_btn' => 'பகுதிகளைச் சேர் / நிர்வகி',
            'empty_areas_hint' => 'எதிர்பாராத மின்தடைகள் இங்கே தோன்ற நீங்கள் பின்தொடர விரும்பும் நகரங்களைத் தேர்ந்தெடுக்கவும்.',
            'change_password' => 'கடவுச்சொல் மாற்று',
            'current_password' => 'தற்போதைய கடவுச்சொல்',
            'new_password' => 'புதிய கடவுச்சொல் (8+ எழுத்துகள்)',
            'confirm_password' => 'புதிய கடவுச்சொல்லை உறுதிப்படுத்துக',
            'password_wrong' => 'தற்போதைய கடவுச்சொல் தவறானது.',
            'password_mismatch' => 'புதிய கடவுச்சொற்கள் பொருந்தவில்லை.',
            'password_short' => 'புதிய கடவுச்சொல்லில் குறைந்தது 8 எழுத்துகள் இருக்க வேண்டும்.',
            'password_updated' => 'கடவுச்சொல் வெற்றிகரமாக மாற்றப்பட்டது.',
            'admin_summary_areas' => 'பகுதிகள்',
            'admin_summary_incidents' => 'மொத்த சம்பவங்கள்',
            'admin_summary_active' => 'தற்போது செயலில்',
            'manage_areas' => 'பகுதிகளை நிர்வகி',
            'add_area' => 'பகுதியைச் சேர்',
            'area_name' => 'பகுதி பெயர்',
            'latitude' => 'அட்சரேகை (Latitude)',
            'longitude' => 'தீர்க்கரேகை (Longitude)',
            'area_added' => 'பகுதி வெற்றிகரமாகச் சேர்க்கப்பட்டது.',
            'area_deleted' => 'பகுதி நீக்கப்பட்டது.',
            'area_invalid' => 'சரியான பகுதி பெயர் மற்றும் ஆயத்தொலைவுகளை உள்ளிடவும் (lat -90..90, lng -180..180).',
            'area_in_use' => 'இந்தப் பகுதியில் சம்பவங்கள் உள்ளதால் நீக்க முடியாது. முதலில் அந்தச் சம்பவங்களை நீக்கவும்.',
            'area_exists' => 'அந்தப் பெயரில் ஏற்கனவே ஒரு பகுதி உள்ளது.',
            'delete_btn' => 'நீக்கு',
            'delete_incident_confirm' => 'இந்தச் சம்பவத்தையும் அதன் அனைத்து அறிக்கைகளையும் வாக்குகளையும் நீக்கவா?',
            'delete_area_confirm' => 'இந்தப் பகுதியை நீக்கவா?',
            'incident_deleted' => 'சம்பவம் நீக்கப்பட்டது.',
            'analytics_active_now' => 'தற்போது செயலில்',
            'analytics_restored_resolved' => 'மீட்டமைக்கப்பட்டது / தீர்க்கப்பட்டது',
            'analytics_most_affected' => 'அதிகம் பாதிக்கப்பட்ட பகுதி',
            'analytics_chart_title' => 'பகுதி வாரியான அறிக்கைகள்',
            'analytics_none' => 'இல்லை',
            'active_col' => 'செயலில்',
            'resolved_col' => 'மீட்டமைக்கப்பட்டது',
            'report_too_long' => 'விளக்கம் 1000 எழுத்துகளுக்கு மிகாமல் இருக்க வேண்டும்.',
            'report_cooldown' => 'இந்தச் சம்பவத்திற்கு நீங்கள் சமீபத்தில் அறிக்கை சமர்ப்பித்துள்ளீர்கள். தயவுசெய்து 2 நிமிடங்கள் காத்திருக்கவும்.'
        ],

        'si' => [
            'home' => 'මුල් පිටුව',
            'map' => 'සිතියම',
            'analytics' => 'විශ්ලේෂණ',
            'dashboard' => 'පාලක පුවරුව',
            'notifications' => 'දැනුම්දීම්',
            'login' => 'පිවිසෙන්න',
            'register' => 'ලියාපදිංචි වන්න',
            'logout' => 'ඉවත් වන්න',
            'admin' => 'පරිපාලක',
            'choose_language' => 'ඔබේ භාෂාව තෝරන්න',
            'language_description' => 'ඉදිරියට යාමට ඔබ කැමති භාෂාව තෝරන්න.',
            'continue' => 'ඉදිරියට යන්න',
            'community' => 'ප්‍රජා විදුලි නිරීක්ෂණය',
            'stay_informed' => 'දැනුවත්ව සිටින්න.',
            'stay_connected' => 'සම්බන්ධව සිටින්න.',
            'hero_description' => 'අනපේක්ෂිත විදුලි බිඳවැටීම් නිරීක්ෂණය කරන්න, බලපෑමට ලක් වූ ප්‍රදේශ බලන්න සහ ප්‍රජා යාවත්කාලීන ලබාගන්න.',
            'get_started' => 'ආරම්භ කරන්න',
            'explore_map' => 'සිතියම බලන්න',
            'community_platform' => 'ප්‍රජාව මත පදනම් වූ තොරතුරු වේදිකාව',
            'community_data' => 'ප්‍රජා දත්ත',
            'electricity_updates' => 'විදුලි යාවත්කාලීන',
            'area_updates' => 'ඔබ කැමති ප්‍රදේශවල විදුලි බිඳවැටීම් පිළිබඳ තොරතුරු ලබාගන්න.',
            'area_monitoring' => 'ප්‍රදේශ නිරීක්ෂණය',
            'available' => 'ලබා ගත හැක',
            'area_tracking' => 'ප්‍රදේශ නිරීක්ෂණය',
            'community_map' => 'ප්‍රජා සිතියම බලන්න',
            'total_reports' => 'මුළු වාර්තා',
            'active_reports' => 'ක්‍රියාකාරී වාර්තා',
            'monitored_areas' => 'නිරීක්ෂණය කරන ප්‍රදේශ',
            'our_features' => 'අපගේ විශේෂාංග',
            'everything' => 'ඔබට අවශ්‍ය සියල්ල',
            'one_platform' => 'එකම වේදිකාවක',
            'feature_description' => 'විදුලි බිඳවැටීම් තොරතුරු දැනගැනීමට සහ අනුගමනය කිරීමට උපකාරී වන මෙවලම්.',
            'area_monitoring_title' => 'ප්‍රදේශ නිරීක්ෂණය',
            'area_monitoring_desc' => 'ඔබ කැමති ප්‍රදේශ තෝරාගෙන ඒවායේ විදුලි තොරතුරු අනුගමනය කරන්න.',
            'explore' => 'ගවේෂණය කරන්න',
            'report_title' => 'බිඳවැටීම වාර්තා කරන්න',
            'report_desc' => 'ඔබේ ප්‍රදේශයේ අනපේක්ෂිත විදුලි බිඳවැටීම් වාර්තා කරන්න.',
            'report_now' => 'දැන් වාර්තා කරන්න',
            'map_title' => 'අන්තර්ක්‍රියාකාරී සිතියම',
            'map_desc' => 'ප්‍රජාව විසින් වාර්තා කරන ලද බලපෑමට ලක් වූ ප්‍රදේශ සිතියමෙන් බලන්න.',
            'view_map' => 'සිතියම බලන්න',
            'notifications_title' => 'දැනුම්දීම්',
            'notifications_desc' => 'ඔබ අනුගමනය කරන ප්‍රදේශවල යාවත්කාලීන ලබාගන්න.',
            'view_updates' => 'යාවත්කාලීන බලන්න',
            'analytics_title' => 'ප්‍රදේශ විශ්ලේෂණ',
            'analytics_desc' => 'ප්‍රජා වාර්තා මත පදනම් වූ සංඛ්‍යාලේඛන බලන්න.',
            'view_analytics' => 'විශ්ලේෂණ බලන්න',
            'community_updates' => 'ප්‍රජා යාවත්කාලීන',
            'community_desc' => 'ප්‍රජාව විසින් බෙදාගන්නා තත්ත්ව යාවත්කාලීන අනුගමනය කරන්න.',
            'learn_more' => 'තව දැනගන්න',
            'simple_process' => 'සරල ක්‍රියාවලිය',
            'how_it_works' => 'PowerWatch ක්‍රියා කරන්නේ කෙසේද?',
            'three_steps' => 'දැනුවත්ව සිටීමට සරල පියවර තුනක්.',
            'create_account' => 'ගිණුමක් සාදන්න',
            'create_desc' => 'ලියාපදිංචි වී ඔබේ භාෂාව සහ ප්‍රදේශ තෝරන්න.',
            'follow_updates' => 'යාවත්කාලීන අනුගමනය කරන්න',
            'follow_desc' => 'ප්‍රජා වාර්තා සහ බලපෑමට ලක් වූ ප්‍රදේශ සිතියමේ බලන්න.',
            'stay_updated' => 'දැනුවත්ව සිටින්න',
            'updated_desc' => 'ඔබ අනුගමනය කරන ප්‍රදේශ පිළිබඳ යාවත්කාලීන ලබාගන්න.',
            'join_community' => 'ප්‍රජාව සමඟ එක්වන්න',
            'your_area' => 'ඔබේ ප්‍රදේශය.',
            'join_desc' => 'ගිණුමක් සාදා විදුලි බිඳවැටීම් තොරතුරු අනුගමනය කරන්න.',
            'join_powerwatch' => 'PowerWatch සමඟ එක්වන්න',
            'important' => 'වැදගත් තොරතුරු',
            'disclaimer' => 'PowerWatch යනු ස්වාධීන ප්‍රජා තොරතුරු වේදිකාවකි. වාර්තා සහ විදුලිය යථා තත්ත්වයට පත්වීම පිළිබඳ යාවත්කාලීන පරිශීලකයින් සහ පරිපාලකයින් ලබාදෙන තොරතුරු මත පදනම් වේ. මෙම වේදිකාව CEB සමඟ නිල වශයෙන් සම්බන්ධ වී නොමැති අතර විදුලි සැපයුම ස්වයංක්‍රීයව හඳුනා නොගනී.',
            'site_title' => 'PowerWatch | විදුලි නිරීක්ෂණ පද්ධතිය',
            'language_page_title' => 'PowerWatch - භාෂාව තෝරන්න',
            'language_footer' => 'PowerWatch - විදුලි නිරීක්ෂණ පද්ධතිය',
            'select_language' => 'භාෂාව තෝරන්න',
            'footer_text' => 'PowerWatch · ප්‍රජා තොරතුරු පමණි · CEB සමඟ සම්බන්ධ නැත',
            'invalid_request' => 'වලංගු නොවන ඉල්ලීමකි. කරුණාකර නැවත උත්සාහ කරන්න.',
            'welcome_back' => 'නැවත සාදරයෙන් පිළිගනිමු',
            'email' => 'විද්‍යුත් තැපෑල',
            'password' => 'මුරපදය',
            'invalid_credentials' => 'වැරදි විද්‍යුත් තැපෑලක් හෝ මුරපදයකි.',
            'create_your_account' => 'ඔබේ ගිණුම සාදන්න',
            'choose_language_first' => 'මුලින්ම ඔබේ භාෂාව තෝරන්න.',
            'preferred_language' => 'කැමති භාෂාව',
            'full_name' => 'සම්පූර්ණ නම',
            'password_min_label' => 'මුරපදය (අකුරු 8+)',
            'registration_failed' => 'විද්‍යුත් තැපෑල දැනටමත් ලියාපදිංචි වී ඇත හෝ ලියාපදිංචිය අසාර්ථක විය.',
            'invalid_registration' => 'වලංගු විස්තර ඇතුළත් කරන්න. මුරපදයේ අවම වශයෙන් අකුරු 8ක් තිබිය යුතුය.',
            'interruption_map' => 'විදුලි බිඳවැටීම් සිතියම',
            'community_interruption_map' => 'ප්‍රජා විදුලි බිඳවැටීම් සිතියම',
            'map_disclaimer' => 'සලකුණු මඟින් ප්‍රජා වාර්තා මත පදනම් වූ ආසන්න ප්‍රදේශ පෙන්වයි; සජීවී සංවේදක හෝ නිල CEB දත්ත නොවේ.',
            'community_report_analytics' => 'ප්‍රජා වාර්තා විශ්ලේෂණ',
            'analytics_subtitle' => 'ප්‍රජා සාමාජිකයින් විසින් ඉදිරිපත් කරන ලද වාර්තා.',
            'area' => 'ප්‍රදේශය',
            'hello_user' => 'ආයුබෝවන්',
            'followed_areas' => 'අනුගමනය කරන ප්‍රදේශ',
            'no_areas_selected' => 'තවම ප්‍රදේශ තෝරා නොමැත',
            'report_interruption' => 'බිඳවැටීම වාර්තා කරන්න',
            'edit_preferences' => 'මනාප සංස්කරණය කරන්න',
            'latest_updates' => 'ඔබේ ප්‍රදේශවල නවතම යාවත්කාලීන',
            'updated' => 'යාවත්කාලීන කළේ',
            'no_area_reports' => 'ඔබ අනුගමනය කරන ප්‍රදේශවල තවම වාර්තා නොමැත.',
            'my_notifications' => 'මගේ දැනුම්දීම්',
            'no_notifications' => 'තවම දැනුම්දීම් නොමැත.',
            'my_preferences' => 'මගේ මනාප',
            'language' => 'භාෂාව',
            'follow_your_areas' => 'ඔබේ ප්‍රදේශ අනුගමනය කරන්න',
            'save_preferences' => 'මනාප සුරකින්න',
            'report_page_title' => 'වාර්තාව',
            'report_heading' => 'විදුලි බිඳවැටීමක් වාර්තා කරන්න',
            'report_privacy_note' => 'ඔබේ නිවසේ ලිපිනය ඇතුළත් නොකරන්න. සාමාන්‍ය ප්‍රදේශය පමණක් තෝරන්න.',
            'what_happened' => 'කුමක්ද සිදු වූයේ?',
            'report_placeholder' => 'ඔබ නිරීක්ෂණය කළ දේ විස්තර කරන්න...',
            'submit_report' => 'වාර්තාව ඉදිරිපත් කරන්න',
            'invalid_area' => 'කරුණාකර වලංගු ප්‍රදේශයක් තෝරන්න.',
            'description_required' => 'කරුණාකර විදුලි බිඳවැටීම විස්තර කරන්න.',
            'confirmation_added' => 'ඔබේ තහවුරු කිරීම දැනට පවතින සිදුවීමට එක් කරන ලදී.',
            'report_submitted' => 'වාර්තාව සාර්ථකව ඉදිරිපත් කරන ලදී.',
            'admin_dashboard' => 'පරිපාලක පාලක පුවරුව',
            'admin_access_only' => 'පරිපාලක ප්‍රවේශය පමණි.',
            'admin_disclaimer' => 'පරිපාලක සමාලෝචනය වේදිකා වාර්තා කළමනාකරණය කරයි; විදුලි ජාලය සත්‍යාපනය නොකරයි.',
            'invalid_incident_status' => 'වලංගු නොවන සිදුවීමක් හෝ තත්ත්වයක්.',
            'incident_not_found' => 'සිදුවීම හමු නොවීය.',
            'incident_status_updated' => 'සිදුවීම් තත්ත්වය යාවත්කාලීන කරන ලදී.',
            'update_status' => 'තත්ත්වය යාවත්කාලීන කරන්න',
            'no_incidents' => 'තවම කිසිදු සිදුවීමක් වාර්තා වී නොමැත.',
            'status_reported' => 'වාර්තා කරන ලදී',
            'status_investigating' => 'විමර්ශනය කෙරෙමින් පවතී',
            'status_possible_restoration' => 'විදුලිය යථා තත්ත්වයට පත්විය හැක',
            'status_community_restored' => 'ප්‍රජාව විසින් යථා තත්ත්වයට පත් කළ බව වාර්තා විය',
            'status_resolved' => 'විසඳන ලදී',
            'notif_new_report' => 'ඔබ අනුගමනය කරන ප්‍රදේශයක් සඳහා නව විදුලි බිඳවැටීම් වාර්තාවක් ඉදිරිපත් කරන ලදී.',
            'notif_status_updated' => 'සිදුවීමක තත්ත්වය මෙසේ යාවත්කාලීන කරන ලදී:',
            'unread_notifications' => 'නොකියවූ දැනුම්දීම්',
            'confirmation_singular' => 'තහවුරු කිරීම් 1',
            'confirmation_plural' => 'තහවුරු කිරීම් %d',
            'confidence_low' => 'තනි වාර්තාවක් — මුලින්ම ඔබේ බ්‍රේකරය/ෆියුසය පරීක්ෂා කරන්න',
            'confidence_medium' => 'ප්‍රදේශයේ බහු වාර්තා',
            'confidence_high' => 'තහවුරු කළ ප්‍රජා විදුලි බිඳවැටීමක්',
            'still_no_power' => 'තවම විදුලිය නැත',
            'power_is_back' => 'විදුලිය ආවා',
            'your_vote' => 'ඔබේ අදහස',
            'vote_outage_label' => 'විදුලිය නැත',
            'vote_restored_label' => 'විදුලිය ආවා',
            'vote_saved_outage' => 'ඔබේ අදහස සුරකින ලදී: තවම විදුලිය නැත.',
            'vote_saved_restored' => 'ඔබේ අදහස සුරකින ලදී: විදුලිය ආවා.',
            'vote_invalid' => 'වලංගු නොවන ඡන්දයක් හෝ සිදුවීමක්.',
            'vote_closed' => 'මෙම සිදුවීම දැනටමත් විසඳා ඇත.',
            'legend_title' => 'වර්ණ මාර්ගෝපදේශය',
            'legend_map_red' => 'ක්‍රියාකාරී විදුලි බිඳවැටීම (වාර්තා කළ / විමර්ශනය)',
            'legend_map_orange' => 'විදුලිය යථා තත්ත්වයට පත්විය හැක',
            'legend_map_green' => 'ප්‍රජාව විසින් යථා තත්ත්වයට පත් කළ බව වාර්තා විය',
            'legend_conf_low' => 'තහවුරු කිරීම් 1 — බ්‍රේකරය/ෆියුසය පරීක්ෂා කරන්න',
            'legend_conf_medium' => 'තහවුරු කිරීම් 2–4 — බහු වාර්තා',
            'legend_conf_high' => 'තහවුරු කිරීම් 5+ — තහවුරු කළ බිඳවැටීමක්',
            'notif_possible_restoration' => 'ඔබ අනුගමනය කරන ප්‍රදේශයේ විදුලිය යථා තත්ත්වයට පත්විය හැකි බව ප්‍රජා සාමාජිකයින් වාර්තා කළහ.',
            'notif_community_restored' => 'ඔබ අනුගමනය කරන ප්‍රදේශයේ විදුලිය නැවත පැමිණි බව ප්‍රජා සාමාජිකයින් වාර්තා කළහ.',
            'notif_reopened_outage' => 'ඔබ අනුගමනය කරන ප්‍රදේශයේ තවම විදුලිය නැති බව පරිශීලකයින් වාර්තා කළහ.',
            'just_now' => 'දැන්ම',
            'min_ago_singular' => 'මිනිත්තු 1කට පෙර',
            'mins_ago' => 'මිනිත්තු %dකට පෙර',
            'hour_ago_singular' => 'පැය 1කට පෙර',
            'hours_ago' => 'පැය %dකට පෙර',
            'day_ago_singular' => 'දින 1කට පෙර',
            'days_ago' => 'දින %dකට පෙර',
            'started_ago' => 'ආරම්භ වූයේ %s',
            'lasted_duration' => 'පැවති කාලය: %s',
            'last_updated_ago' => 'අවසන් වරට යාවත්කාලීන කළේ: %s',
            'stale_update_note' => 'පැරණි යාවත්කාලීනයක් — වත්මන් තත්ත්වය තහවුරු කරන්න',
            'auto_restored_note' => 'ප්‍රජා තහවුරු කිරීම් මගින් තත්ත්වය ස්වයංක්‍රීයව යාවත්කාලීන විය',
            'more_confirm_for_restored' => 'ප්‍රජාව විසින් යථා තත්ත්වයට පත් කළ බවට පත්වීමට තවත් "විදුලිය ආවා" තහවුරු කිරීම් %dක් අවශ්‍යයි',
            'duration_min_singular' => 'මිනිත්තු 1',
            'duration_mins' => 'මිනිත්තු %d',
            'duration_hour_singular' => 'පැය 1',
            'duration_hours' => 'පැය %d',
            'duration_hours_mins' => '%s %s',
            'filter_all' => 'සියල්ල',
            'filter_active' => 'ක්‍රියාකාරී බිඳවැටීම්',
            'filter_possible' => 'යථා තත්ත්වයට පත්විය හැක',
            'filter_restored' => 'යථා තත්ත්වයට පත් විය',
            'zoom_to_area' => 'ප්‍රදේශයට යන්න...',
            'no_matching_items' => 'මෙම පෙරහනට ගැලපෙන සිදුවීම් නොමැත.',
            'issue_type' => 'ගැටළු වර්ගය (අත්‍යවශ්‍ය නොවේ)',
            'issue_none' => 'සඳහන් කර නැත',
            'issue_sudden_cut' => 'හදිසි විදුලි බිඳවැටීම',
            'issue_low_voltage' => 'අඩු වෝල්ටීයතාව / දැල්වීම',
            'issue_storm_rain' => 'කුණාටුව / වර්ෂාව',
            'issue_fallen_wire' => 'කඩා වැටුණු ගස / රැහැන',
            'issue_transformer_issue' => 'ට්‍රාන්ස්ෆෝමර් ගැටළුව',
            'safety_warning_title' => 'ආරක්ෂක අවවාදය',
            'safety_warning_text' => 'කඩා වැටුණු විදුලි රැහැන්, හානි වූ කණු හෝ ගිනි පුපුරු පිටවන ට්‍රාන්ස්ෆෝමර්වලින් ඈත්ව සිටින්න. වහාම නිල CEB දෝෂ දුරකථන අංකයට දැනුම් දෙන්න.',
            'share_copy' => 'පිටපත් කරන්න',
            'share_copied' => 'පිටපත් විය!',
            'share_whatsapp' => 'WhatsApp හි බෙදාගන්න',
            'share_summary_tpl' => 'PowerWatch යාවත්කාලීනය — %s: %s (%s). ඡන්ද — විදුලිය නැත: %d, ආවා: %d.',
            'manage_areas_btn' => 'ප්‍රදේශ එක් කරන්න / කළමනාකරණය',
            'empty_areas_hint' => 'අනපේක්ෂිත විදුලි බිඳවැටීම් මෙහි පෙන්වීමට ඔබට අනුගමනය කිරීමට අවශ්‍ය නගර තෝරන්න.',
            'change_password' => 'මුරපදය වෙනස් කරන්න',
            'current_password' => 'වත්මන් මුරපදය',
            'new_password' => 'නව මුරපදය (අකුරු 8+)',
            'confirm_password' => 'නව මුරපදය තහවුරු කරන්න',
            'password_wrong' => 'වත්මන් මුරපදය වැරදියි.',
            'password_mismatch' => 'නව මුරපද ගැලපෙන්නේ නැත.',
            'password_short' => 'නව මුරපදයේ අවම වශයෙන් අකුරු 8ක් තිබිය යුතුය.',
            'password_updated' => 'මුරපදය සාර්ථකව වෙනස් කරන ලදී.',
            'admin_summary_areas' => 'ප්‍රදේශ',
            'admin_summary_incidents' => 'මුළු සිදුවීම්',
            'admin_summary_active' => 'දැන් ක්‍රියාකාරී',
            'manage_areas' => 'ප්‍රදේශ කළමනාකරණය',
            'add_area' => 'ප්‍රදේශයක් එක් කරන්න',
            'area_name' => 'ප්‍රදේශයේ නම',
            'latitude' => 'අක්ෂාංශ (Latitude)',
            'longitude' => 'දේශාංශ (Longitude)',
            'area_added' => 'ප්‍රදේශය සාර්ථකව එක් කරන ලදී.',
            'area_deleted' => 'ප්‍රදේශය මකා දමන ලදී.',
            'area_invalid' => 'වලංගු ප්‍රදේශ නමක් සහ ඛණ්ඩාංක ඇතුළත් කරන්න (lat -90..90, lng -180..180).',
            'area_in_use' => 'මෙම ප්‍රදේශයට සිදුවීම් සම්බන්ධ වී ඇති නිසා මැකිය නොහැක. මුලින්ම එම සිදුවීම් මකන්න.',
            'area_exists' => 'එම නමින් ප්‍රදේශයක් දැනටමත් පවතී.',
            'delete_btn' => 'මකන්න',
            'delete_incident_confirm' => 'මෙම සිදුවීම සහ එහි සියලු වාර්තා/ඡන්ද මකා දමන්නද?',
            'delete_area_confirm' => 'මෙම ප්‍රදේශය මකා දමන්නද?',
            'incident_deleted' => 'සිදුවීම මකා දමන ලදී.',
            'analytics_active_now' => 'දැන් ක්‍රියාකාරී',
            'analytics_restored_resolved' => 'යථා තත්ත්වයට පත් වූ / විසඳූ',
            'analytics_most_affected' => 'වැඩිම බලපෑමක් ඇති ප්‍රදේශය',
            'analytics_chart_title' => 'ප්‍රදේශය අනුව වාර්තා',
            'analytics_none' => 'කිසිවක් නැත',
            'active_col' => 'ක්‍රියාකාරී',
            'resolved_col' => 'යථා තත්ත්වයට',
            'report_too_long' => 'විස්තරය අකුරු 1000කට වඩා අඩු විය යුතුය.',
            'report_cooldown' => 'ඔබ මෑතකදී මෙම සිදුවීමට වාර්තාවක් ඉදිරිපත් කර ඇත. කරුණාකර මිනිත්තු 2ක් රැඳී සිටින්න.'
        ]
    ];

    $lang = current_language();

    return $translations[$lang][$key]
        ?? $translations['en'][$key]
        ?? $key;
}

function t_status($status) {
    $key = 'status_' . $status;
    $label = t($key);
    return $label !== $key ? $label : str_replace('_', ' ', (string)$status);
}

function status_labels() {
    $statuses = [
        'reported',
        'investigating',
        'possible_restoration',
        'community_restored',
        'resolved'
    ];
    $labels = [];
    foreach ($statuses as $status) {
        $labels[$status] = t_status($status);
    }
    return $labels;
}

function translate_notification_message($message) {
    $message = (string)$message;
    $exactMap = [
        'A new interruption report was submitted for an area you follow.' => 'notif_new_report',
        'Community members reported power may be returning in an area you follow.' => 'notif_possible_restoration',
        'Community members reported power is back in an area you follow.' => 'notif_community_restored',
        'Users reported power is still out in an area you follow.' => 'notif_reopened_outage'
    ];
    if (isset($exactMap[$message])) {
        return t($exactMap[$message]);
    }
    $prefix = 'An incident status was updated to: ';
    if (strpos($message, $prefix) === 0) {
        $rawStatus = trim(substr($message, strlen($prefix)));
        $statusKey = str_replace(' ', '_', $rawStatus);
        return t('notif_status_updated') . ' ' . t_status($statusKey);
    }
    return $message;
}

/* Notifications */

function unread_notifications_count($pdo, $userId) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmt->execute([$userId]);
        return (int)$stmt->fetchColumn();
    } catch (PDOException $e) {
        return 0;
    }
}

/* Confirmation & confidence */

function confirmation_level($count) {
    $count = max(1, (int)$count);
    if ($count >= 5) {
        return 'high';
    }
    if ($count >= 2) {
        return 'medium';
    }
    return 'low';
}

function confirmation_text($count) {
    $count = max(1, (int)$count);
    if ($count === 1) {
        return t('confirmation_singular');
    }
    return sprintf(t('confirmation_plural'), $count);
}

function confidence_label($count) {
    return t('confidence_' . confirmation_level($count));
}

function t_area($name) {
    $name = (string)$name;
    $lang = current_language();
    if ($lang === 'en') {
        return $name;
    }
    $map = [
        'ta' => [
            'Vavuniya Town' => 'வவுனியா நகரம்',
            'Nallur' => 'நல்லூர்',
            'Jaffna Town' => 'யாழ்ப்பாணம் நகரம்',
            'Kilinochchi Town' => 'கிளிநொச்சி நகரம்',
            'Mannar Town' => 'மன்னார் நகரம்',
            'Mullaitivu Town' => 'முல்லைத்தீவு நகரம்',
            'Colombo' => 'கொழும்பு'
        ],
        'si' => [
            'Vavuniya Town' => 'වවුනියාව නගරය',
            'Nallur' => 'නල්ලූර්',
            'Jaffna Town' => 'යාපනය නගරය',
            'Kilinochchi Town' => 'කිලිනොච්චිය නගරය',
            'Mannar Town' => 'මන්නාරම නගරය',
            'Mullaitivu Town' => 'මුලතිව් නගරය',
            'Colombo' => 'කොළඹ'
        ]
    ];
    return $map[$lang][$name] ?? $name;
}

function map_popup_labels() {
    return [
        'confirmation_singular' => t('confirmation_singular'),
        'confirmation_plural' => t('confirmation_plural'),
        'confidence_low' => t('confidence_low'),
        'confidence_medium' => t('confidence_medium'),
        'confidence_high' => t('confidence_high'),
        'vote_outage_label' => t('vote_outage_label'),
        'vote_restored_label' => t('vote_restored_label'),
        'stale_update_note' => t('stale_update_note'),
        'issue_labels' => issue_tags()
    ];
}

function live_time_labels() {
    return [
        'just_now' => t('just_now'),
        'min_ago_singular' => t('min_ago_singular'),
        'mins_ago' => t('mins_ago'),
        'hour_ago_singular' => t('hour_ago_singular'),
        'hours_ago' => t('hours_ago'),
        'day_ago_singular' => t('day_ago_singular'),
        'days_ago' => t('days_ago'),
        'started_ago' => t('started_ago'),
        'lasted_duration' => t('lasted_duration'),
        'last_updated_ago' => t('last_updated_ago'),
        'duration_min_singular' => t('duration_min_singular'),
        'duration_mins' => t('duration_mins'),
        'duration_hour_singular' => t('duration_hour_singular'),
        'duration_hours' => t('duration_hours'),
        'duration_hours_mins' => t('duration_hours_mins')
    ];
}

function is_stale_incident($incident, $hoursThreshold = 6) {
    $status = $incident['status'] ?? '';
    if (in_array($status, ['community_restored', 'resolved'], true)) {
        return false;
    }
    $updated = $incident['updated_at'] ?? ($incident['created_at'] ?? '');
    $ts = strtotime((string)$updated);
    if (!$ts) {
        return false;
    }
    return (time() - $ts) >= ($hoursThreshold * 3600);
}

function restoration_hint($status, $outageVotes, $restoredVotes) {
    $outageVotes = (int)$outageVotes;
    $restoredVotes = (int)$restoredVotes;
    if ($status === 'community_restored') {
        return t('auto_restored_note');
    }
    if ($status === 'possible_restoration') {
        $need = max(2 - $restoredVotes, ($outageVotes + 1) - $restoredVotes, 1);
        return sprintf(t('more_confirm_for_restored'), $need);
    }
    return '';
}

function issue_tags() {
    return [
        'sudden_cut' => t('issue_sudden_cut'),
        'low_voltage' => t('issue_low_voltage'),
        'storm_rain' => t('issue_storm_rain'),
        'fallen_wire' => t('issue_fallen_wire'),
        'transformer_issue' => t('issue_transformer_issue')
    ];
}

function t_issue_tag($tag) {
    if (!$tag) {
        return '';
    }
    $tags = issue_tags();
    return $tags[$tag] ?? '';
}

function time_ago($datetime) {
    $ts = strtotime((string)$datetime);
    if (!$ts) {
        return (string)$datetime;
    }
    $diff = max(0, time() - $ts);
    if ($diff < 60) {
        return t('just_now');
    }
    if ($diff < 3600) {
        $m = (int)floor($diff / 60);
        return $m === 1 ? t('min_ago_singular') : sprintf(t('mins_ago'), $m);
    }
    if ($diff < 86400) {
        $h = (int)floor($diff / 3600);
        return $h === 1 ? t('hour_ago_singular') : sprintf(t('hours_ago'), $h);
    }
    $d = (int)floor($diff / 86400);
    return $d === 1 ? t('day_ago_singular') : sprintf(t('days_ago'), $d);
}

function format_duration($start, $end) {
    $s = strtotime((string)$start);
    $e = strtotime((string)$end);
    if (!$s || !$e || $e <= $s) {
        return t('duration_min_singular');
    }
    $mins = max(1, (int)round(($e - $s) / 60));
    if ($mins < 60) {
        return $mins === 1 ? t('duration_min_singular') : sprintf(t('duration_mins'), $mins);
    }
    $hrs = (int)floor($mins / 60);
    $rem = $mins % 60;
    $hText = $hrs === 1 ? t('duration_hour_singular') : sprintf(t('duration_hours'), $hrs);
    if ($rem === 0) {
        return $hText;
    }
    $mText = $rem === 1 ? t('duration_min_singular') : sprintf(t('duration_mins'), $rem);
    return sprintf(t('duration_hours_mins'), $hText, $mText);
}

function incident_time_label($incident) {
    $status = $incident['status'] ?? '';
    $created = $incident['created_at'] ?? '';
    $updated = $incident['updated_at'] ?? $created;
    if (in_array($status, ['community_restored', 'resolved'], true) && $created && $updated) {
        return sprintf(t('lasted_duration'), format_duration($created, $updated));
    }
    return sprintf(t('started_ago'), time_ago($created ?: $updated));
}

function last_updated_label($datetime) {
    return sprintf(t('last_updated_ago'), time_ago($datetime));
}

function filter_group_for_status($status) {
    if (in_array($status, ['community_restored', 'resolved'], true)) {
        return 'restored';
    }
    if ($status === 'possible_restoration') {
        return 'possible';
    }
    return 'active';
}

function build_share_text($incident) {
    return sprintf(
        t('share_summary_tpl'),
        t_area($incident['area_name'] ?? ''),
        t_status($incident['status'] ?? 'reported'),
        confirmation_text($incident['report_count'] ?? 1),
        (int)($incident['outage_votes'] ?? 0),
        (int)($incident['restored_votes'] ?? 0)
    );
}

function recalculate_incident_status_from_votes($pdo, $incidentId) {
    $s = $pdo->prepare("SELECT area_id, status FROM incidents WHERE id = ?");
    $s->execute([$incidentId]);
    $incident = $s->fetch();
    if (!$incident || $incident['status'] === 'resolved') {
        return;
    }

    $v = $pdo->prepare(
        "SELECT
            SUM(CASE WHEN vote = 'outage' THEN 1 ELSE 0 END) AS outage_votes,
            SUM(CASE WHEN vote = 'restored' THEN 1 ELSE 0 END) AS restored_votes
         FROM incident_votes
         WHERE incident_id = ?"
    );
    $v->execute([$incidentId]);
    $counts = $v->fetch() ?: ['outage_votes' => 0, 'restored_votes' => 0];
    $outageVotes = (int)($counts['outage_votes'] ?? 0);
    $restoredVotes = (int)($counts['restored_votes'] ?? 0);

    $currentStatus = $incident['status'];
    $newStatus = $currentStatus;

    if ($restoredVotes >= 2 && $restoredVotes > $outageVotes) {
        $newStatus = 'community_restored';
    } elseif ($restoredVotes >= 1) {
        $newStatus = 'possible_restoration';
    } elseif ($outageVotes > 0 && in_array($currentStatus, ['possible_restoration', 'community_restored'], true)) {
        $newStatus = 'reported';
    }

    if ($newStatus !== $currentStatus) {
        $pdo->prepare("UPDATE incidents SET status = ?, updated_at = NOW() WHERE id = ?")
            ->execute([$newStatus, $incidentId]);

        $notifMap = [
            'possible_restoration' => 'Community members reported power may be returning in an area you follow.',
            'community_restored' => 'Community members reported power is back in an area you follow.',
            'reported' => 'Users reported power is still out in an area you follow.'
        ];
        if (isset($notifMap[$newStatus])) {
            notify_area_users($pdo, $incident['area_id'], $notifMap[$newStatus]);
        }
    }
}

function notify_area_users($pdo, $areaId, $message) {

    $q = $pdo->prepare(
        "SELECT user_id FROM user_area_subscriptions WHERE area_id=?"
    );

    $q->execute([$areaId]);

    $ins = $pdo->prepare(
        "INSERT INTO notifications(user_id,message) VALUES(?,?)"
    );

    foreach ($q->fetchAll() as $u) {
        $ins->execute([$u['user_id'], $message]);
    }
}
