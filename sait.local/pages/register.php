<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';

$errors = [];
$success = false;
$form_data = [];

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    
    $form_data = compact('username', 'full_name', 'phone', 'email');
    
    if(!preg_match('/^[a-zA-Z0-9]{5,}$/', $username)) {
        $errors['username'] = 'Логин должен содержать не менее 5 символов (латиница и цифры)';
    }
    
    if(strlen($password) < 8) {
        $errors['password'] = 'Пароль должен содержать не менее 8 символов';
    }
    
    if($password !== $confirm_password) {
        $errors['confirm_password'] = 'Пароли не совпадают';
    }
    
    if(!preg_match('/^[а-яА-ЯёЁ\s]+$/u', $full_name)) {
        $errors['full_name'] = 'ФИО должно содержать только буквы кириллицы и пробелы';
    }
    
    if(!preg_match('/^8\(\d{3}\)\d{3}-\d{2}-\d{2}$/', $phone)) {
        $errors['phone'] = 'Телефон должен быть в формате 8(XXX)XXX-XX-XX';
    }
    
    if(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Некорректный email';
    }
    
    if(empty($errors)) {
        $database = new Database();
        $db = $database->getConnection();
        
        $check_query = "SELECT id FROM users WHERE username = :username OR email = :email";
        $stmt = $db->prepare($check_query);
        $stmt->execute([':username' => $username, ':email' => $email]);
        
        if($stmt->rowCount() > 0) {
            $errors['unique'] = 'Пользователь с таким логином или email уже существует';
        }
    }
    
    if(empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $insert_query = "INSERT INTO users (username, password, full_name, phone, email) 
                        VALUES (:username, :password, :full_name, :phone, :email)";
        $stmt = $db->prepare($insert_query);
        
        if($stmt->execute([
            ':username' => $username,
            ':password' => $hashed_password,
            ':full_name' => $full_name,
            ':phone' => $phone,
            ':email' => $email
        ])) {
            $success = true;
        } else {
            $errors['db'] = 'Ошибка при регистрации. Попробуйте позже.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Регистрация - Beauty Salon</title>
    <link rel="icon" type="image/x-icon" href="/favicon.png">
    <link rel="shortcut icon" href="/favicon.png">
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include $_SERVER['DOCUMENT_ROOT'] . '/includes/header.php'; ?>
    
    <main class="auth-page">
        <div class="auth-container">
            <h2><i class="fas fa-user-plus"></i> Регистрация</h2>
            
            <?php if($success): ?>
                <div class="alert success">
                    <i class="fas fa-check-circle"></i>
                    Регистрация успешна! 
                    <a href="/pages/login.php" style="color: #155724; font-weight: bold;">Войти в аккаунт</a>
                </div>
            <?php else: ?>
                <?php if(!empty($errors)): ?>
                    <div class="alert error">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php foreach($errors as $error): ?>
                            <div><?php echo $error; ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" class="auth-form" id="registerForm">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Логин *</label>
                        <input type="text" name="username" required 
                               pattern="[a-zA-Z0-9]{5,}" 
                               title="Латинские буквы и цифры, не менее 5 символов"
                               value="<?php echo htmlspecialchars($form_data['username'] ?? ''); ?>">
                        <small>Только латиница и цифры, минимум 5 символов</small>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-key"></i> Пароль *</label>
                        <input type="password" name="password" id="password" required minlength="8">
                        <small>Минимум 8 символов</small>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-key"></i> Подтверждение пароля *</label>
                        <input type="password" name="confirm_password" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-user-circle"></i> ФИО *</label>
                        <input type="text" name="full_name" required 
                               pattern="[а-яА-ЯёЁ\s]+" 
                               title="Только буквы кириллицы и пробелы"
                               value="<?php echo htmlspecialchars($form_data['full_name'] ?? ''); ?>">
                        <small>Только буквы кириллицы и пробелы</small>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> Телефон *</label>
                        <input type="tel" name="phone" required 
                               pattern="8\(\d{3}\)\d{3}-\d{2}-\d{2}" 
                               placeholder="8(XXX)XXX-XX-XX"
                               value="<?php echo htmlspecialchars($form_data['phone'] ?? ''); ?>">
                        <small>Формат: 8(XXX)XXX-XX-XX</small>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email *</label>
                        <input type="email" name="email" required 
                               value="<?php echo htmlspecialchars($form_data['email'] ?? ''); ?>">
                        <small>Введите корректный email адрес</small>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Создать пользователя</button>
                </form>
                
                <div class="auth-links" style="margin-top: 1.5rem; text-align: center;">
                    <a href="/pages/login.php">Уже есть аккаунт? Войти</a>
                </div>
            <?php endif; ?>
        </div>
    </main>
    
    <?php include $_SERVER['DOCUMENT_ROOT'] . '/includes/footer.php'; ?>
    <script src="/js/main.js"></script>
</body>
</html>