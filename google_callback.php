
<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/google_config.php';

// Check Google's response
if (isset($_GET['error'])) {
    exit("Google login was cancelled or failed.");
}

// Verify OAuth state
$state = $_GET['state'] ?? '';

if (
    empty($_SESSION['google_oauth_state']) ||
    !hash_equals($_SESSION['google_oauth_state'], $state)
) {
    exit("Invalid OAuth request. Please try again.");
}

unset($_SESSION['google_oauth_state']);

$code = $_GET['code'] ?? '';

if (empty($code)) {
    exit("Google authorization code is missing.");
}

// Exchange authorization code for tokens
$ch = curl_init('https://oauth2.googleapis.com/token');

curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query([
        'code' => $code,
        'client_id' => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri' => GOOGLE_REDIRECT_URI,
        'grant_type' => 'authorization_code'
    ]),
    CURLOPT_RETURNTRANSFER => true
]);

$response = curl_exec($ch);

if ($response === false) {
    curl_close($ch);
    exit("Unable to contact Google.");
}

curl_close($ch);

$tokens = json_decode($response, true);

if (empty($tokens['id_token'])) {
    exit("Google authentication failed.");
}

// Verify ID token with Google
$ch = curl_init(
    'https://oauth2.googleapis.com/tokeninfo?id_token=' .
    urlencode($tokens['id_token'])
);

curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$profileResponse = curl_exec($ch);
curl_close($ch);

$googleUser = json_decode($profileResponse, true);

// Validate Google account
if (
    !is_array($googleUser) ||
    ($googleUser['aud'] ?? '') !== GOOGLE_CLIENT_ID ||
    ($googleUser['email_verified'] ?? '') !== 'true' ||
    empty($googleUser['sub']) ||
    empty($googleUser['email'])
) {
    exit("Google account verification failed.");
}

$email = $googleUser['email'];
$name = $googleUser['name'] ?? 'Google User';

// Check whether the account already exists
$stmt = $conn->prepare(
    "SELECT user_id, name, email, role
     FROM users
     WHERE email = ?
     LIMIT 1"
);

$stmt->bind_param("s", $email);
$stmt->execute();

$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Existing user: login directly
if ($user) {

    session_regenerate_id(true);

    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['name'] = $user['name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];

    redirectDashboard();
}

// New user: save verified Google details temporarily
$_SESSION['google_new_user'] = [
    'name' => $name,
    'email' => $email,
    'google_id' => $googleUser['sub']
];

// Redirect to role selection page
header("Location: " . BASE_URL . "google_select_role.php");
exit;
