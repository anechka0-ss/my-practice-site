<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';

$error = '';
$username = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "SELECT * FROM users WHERE username = :username";
    $stmt = $db->prepare($query);
    $stmt->execute([':username' => $username]);
    
    if($user = $stmt->fetch(PDO::FETCH_ASSOC)) {
        if(password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            
            header('Location: /');
            exit();
        } else {
            $error = 'Неверный пароль';
        }
    } else {
        $error = 'Пользователь с таким логином не найден';
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Вход - Beauty Salon</title>
    <link rel="icon" type="image/x-icon" href="/favicon.png">
    <link rel="shortcut icon" href="/favicon.png">
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include $_SERVER['DOCUMENT_ROOT'] . '/includes/header.php'; ?>
    
    <main class="auth-page">
        <div class="auth-container">
            <h2><i class="fas fa-sign-in-alt"></i> Авторизация</h2>
            
            <?php if($error): ?>
                <div class="alert error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" class="auth-form">
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Логин</label>
                    <input type="text" name="username" required 
                           value="<?php echo htmlspecialchars($username); ?>"
                           placeholder="Введите ваш логин">
                    <small>Логин может содержать латиницу и цифры</small>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-key"></i> Пароль</label>
                    <input type="password" name="password" required 
                           placeholder="Введите пароль">
                </div>
                
                <button type="submit" class="btn btn-primary">Войти</button>
            </form>
            
            <div class="auth-links" style="margin-top: 1.5rem; text-align: center;">
                <a href="/pages/register.php">Еще не зарегистрированы? Регистрация</a>
            </div>
            
            <div class="admin-info" style="margin-top: 2rem; padding: 1rem; background: #f8f9fa; border-radius: 8px; text-align: center;">
                <small style="color: #6c757d;">
                    <i class="fas fa-info-circle"></i> 
                    Демо-доступ администратора:<br>
                    <strong>Логин:</strong> admin &nbsp;|&nbsp; 
                    <strong>Пароль:</strong> 12345678
                </small>
            </div>
        </div>
    </main>
    
    <?php include $_SERVER['DOCUMENT_ROOT'] . '/includes/footer.php'; ?>
    <script src="/js/main.js"></script>
</body>
</html>