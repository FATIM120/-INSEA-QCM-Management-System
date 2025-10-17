<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Include database configuration
include_once '../config/database.php';

// Include language configuration
include_once '../config/languages.php';

// Handle language change before any output
if (isset($_GET['lang']) && !empty($_GET['lang'])) {
    setLanguage($_GET['lang']);
    $redirect_url = strtok($_SERVER['REQUEST_URI'], '?');
    header("Location: $redirect_url");
    exit();
}

// Check if user is logged in and redirect if necessary
if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
        header("Location: ../admin/dashboard.php");
        exit();
    } else {
        header("Location: ../student/dashboard.php");
        exit();
    }
}

// Create database connection
$database = new Database();
$db = $database->getConnection();

$error = '';
$success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $login = $database->sanitize($_POST['login']);
    $password = $database->sanitize($_POST['password']);
    $user_type = $database->sanitize($_POST['user_type']);
    
    if (empty($login) || empty($password)) {
        $error = __('fill_all_fields');
    } else {
        try {
            if ($user_type === "student") {
                $query = "SELECT ID_etud, Nom_etud, Prenom, Login_etud, MP_etud, photo_etud 
                          FROM etudiants 
                          WHERE Login_etud = :login";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':login', $login);
                $stmt->execute();
                
                if ($stmt->rowCount() > 0) {
                    $row = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if (password_verify($password, $row['MP_etud']) || $password === $row['MP_etud']) {
                        $_SESSION['user_id'] = $row['ID_etud'];
                        $_SESSION['prenom'] = $row['Prenom'];
                        $_SESSION['nom'] = $row['Nom_etud'];
                        $_SESSION['user_role'] = 'student';
                        $_SESSION['photo_etud'] = $row['photo_etud'];
                        
                        header("Location: ../student/dashboard.php");
                        exit();
                    } else {
                        $error = __('incorrect_password');
                    }
                } else {
                    $error = __('user_not_found');
                }
            } elseif ($user_type === "admin") {
                $query = "SELECT id_admin, nom_admin, prenom_admin, login_admin, mp_admin 
                          FROM administrateurs 
                          WHERE login_admin = :login";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':login', $login);
                $stmt->execute();
                
                if ($stmt->rowCount() > 0) {
                    $row = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if (password_verify($password, $row['mp_admin']) || $password === $row['mp_admin']) {
                        $_SESSION['user_id'] = $row['id_admin'];
                        $_SESSION['user_name'] = $row['prenom_admin'] . ' ' . $row['nom_admin'];
                        $_SESSION['user_role'] = 'admin';
                        
                        header("Location: ../admin/dashboard.php");
                        exit();
                    } else {
                        $error = __('incorrect_password');
                    }
                } else {
                    $error = __('admin_not_found');
                }
            }
        } catch (PDOException $e) {
            $error = __('connection_error') . ": " . $e->getMessage();
        }
    }
}

// Include header after all redirects
include_once '../includes/header.php';
?>
<style>
.background2 {
    background-image: url('/projet_web/assets/image/background2.jpg');
}

.password-wrapper {
    position: relative;
}

.password-wrapper input {
    padding-right: 40px;
}

.password-wrapper .toggle-password {
    position: absolute;
    top: 50%;
    right: 10px;
    transform: translateY(-50%);
    cursor: pointer;
    color: #555;
}
</style>
<div class="background2">
<div class="login-register-form">
    <h2><?php echo __('login'); ?></h2>
    
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
        <div class="form-group">
            <label for="user_type"><?php echo __('user_type'); ?></label>
            <select class="form-control" id="user_type" name="user_type" required>
                <option value="student"><?php echo __('student'); ?></option>
                <option value="admin"><?php echo __('admin'); ?></option>
            </select>
        </div>
        
        <div class="form-group">
            <label for="login"><?php echo __('username'); ?></label>
            <input type="text" class="form-control" id="login" name="login" required>
        </div>
        
        <div class="form-group">
            <label for="password"><?php echo __('password'); ?></label>
            <div class="password-wrapper">
                <input type="password" class="form-control" id="password" name="password" required>
                <span class="toggle-password" onclick="togglePassword()">
                    👁️
                </span>
            </div>
        </div>
        
        <button type="submit" class="btn btn-success"><?php echo __('sign_in'); ?></button>
    </form>
    
    <div style="margin-top: 20px; text-align: center;">
        <p><?php echo __('dont_have_account'); ?> <a href="register.php"><?php echo __('sign_up'); ?></a></p>
    </div>
</div>
    </div>
<script>
function togglePassword() {
    var input = document.getElementById("password");
    input.type = input.type === "password" ? "text" : "password";
}
</script>

<?php include_once '../includes/footer.php'; ?>