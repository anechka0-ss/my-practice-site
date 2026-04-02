<?php
session_start();
require_once '../config/database.php';

if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$success = false;
$errors = [];
$form_data = [];

$database = new Database();
$db = $database->getConnection();

$services_query = "SELECT * FROM services WHERE is_active = 1 ORDER BY name";
$services_stmt = $db->prepare($services_query);
$services_stmt->execute();
$services = $services_stmt->fetchAll(PDO::FETCH_ASSOC);

$masters_query = "SELECT * FROM masters WHERE is_active = 1 ORDER BY full_name";
$masters_stmt = $db->prepare($masters_query);
$masters_stmt->execute();
$masters = $masters_stmt->fetchAll(PDO::FETCH_ASSOC);

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title']);
    $service_id = $_POST['service_id'];
    $master_id = $_POST['master_id'];
    $date = $_POST['date'];
    $time = $_POST['time'];
    $payment_method = $_POST['payment_method'];
    
    $form_data = compact('title', 'service_id', 'master_id', 'date', 'time', 'payment_method');
    
    if(empty($title)) {
        $errors['title'] = 'Введите название записи';
    } elseif(strlen($title) < 3) {
        $errors['title'] = 'Название должно содержать не менее 3 символов';
    }
    
    if(empty($service_id)) {
        $errors['service_id'] = 'Выберите услугу';
    }
    
    if(empty($master_id)) {
        $errors['master_id'] = 'Выберите мастера';
    }
    
    if(empty($date)) {
        $errors['date'] = 'Выберите дату';
    } else {
        $today = date('Y-m-d');
        if($date < $today) {
            $errors['date'] = 'Дата не может быть в прошлом';
        }
    }
    
    if(empty($time)) {
        $errors['time'] = 'Выберите время';
    } else {
        // Проверка рабочего времени (9:00 - 21:00)
        $time_hour = intval(substr($time, 0, 2));
        if($time_hour < 9 || $time_hour >= 21) {
            $errors['time'] = 'Время работы: с 9:00 до 21:00';
        }
    }
    
    if(empty($payment_method)) {
        $errors['payment_method'] = 'Выберите способ оплаты';
    }
    
    if(empty($errors) && $master_id && $date && $time) {
        $check_query = "SELECT id FROM appointments 
                        WHERE master_id = :master_id 
                        AND appointment_date = :date 
                        AND appointment_time = :time 
                        AND status NOT IN ('cancelled', 'completed')";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->execute([
            ':master_id' => $master_id,
            ':date' => $date,
            ':time' => $time
        ]);
        
        if($check_stmt->rowCount() > 0) {
            $errors['time'] = 'Этот мастер уже занят в выбранное время. Пожалуйста, выберите другое время.';
        }
    }
    
    if(empty($errors)) {
        $insert_query = "INSERT INTO appointments (user_id, service_id, master_id, appointment_title, 
                        appointment_date, appointment_time, payment_method, status) 
                        VALUES (:user_id, :service_id, :master_id, :title, :date, :time, :payment_method, 'new')";
        $stmt = $db->prepare($insert_query);
        
        if($stmt->execute([
            ':user_id' => $_SESSION['user_id'],
            ':service_id' => $service_id,
            ':master_id' => $master_id,
            ':title' => $title,
            ':date' => $date,
            ':time' => $time,
            ':payment_method' => $payment_method
        ])) {
            $success = true;
        } else {
            $errors['db'] = 'Ошибка при создании записи. Попробуйте позже.';
        }
    }
}

$selected_service = isset($_GET['service_id']) ? (int)$_GET['service_id'] : null;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Новая запись - Beauty Salon</title>
    <link rel="icon" type="image/x-icon" href="/favicon.png">
    <link rel="shortcut icon" href="/favicon.png">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <main class="appointment-page">
        <div class="container">
            <h2><i class="fas fa-plus-circle"></i> Новая запись</h2>
            
            <?php if($success): ?>
                <div class="alert success">
                    <i class="fas fa-check-circle"></i>
                    Запись успешно создана! 
                    <a href="appointments.php" style="color: #155724; font-weight: bold;">Перейти к моим записям</a>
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
                
                <form method="POST" action="" class="appointment-form">
                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Название записи *</label>
                        <input type="text" name="title" required 
                               value="<?php echo htmlspecialchars($form_data['title'] ?? ''); ?>"
                               placeholder="Например: Стрижка и укладка">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-cut"></i> Услуга *</label>
                        <select name="service_id" required>
                            <option value="">Выберите услугу</option>
                            <?php foreach($services as $service): ?>
                                <option value="<?php echo $service['id']; ?>" 
                                    <?php echo (($selected_service && $selected_service == $service['id']) || 
                                              (isset($form_data['service_id']) && $form_data['service_id'] == $service['id'])) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($service['name']); ?> - 
                                    <?php echo number_format($service['price'], 0, '', ' '); ?> ₽ 
                                    (<?php echo $service['duration']; ?> мин)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-user-md"></i> Мастер *</label>
                        <select name="master_id" required>
                            <option value="">Выберите мастера</option>
                            <?php foreach($masters as $master): ?>
                                <option value="<?php echo $master['id']; ?>"
                                    <?php echo (isset($form_data['master_id']) && $form_data['master_id'] == $master['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($master['full_name']); ?> - 
                                    <?php echo htmlspecialchars($master['specialization']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-calendar"></i> Дата *</label>
                            <input type="date" name="date" required 
                                   min="<?php echo date('Y-m-d'); ?>"
                                   value="<?php echo htmlspecialchars($form_data['date'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-clock"></i> Время *</label>
                            <input type="time" name="time" required 
                                   min="09:00" max="21:00"
                                   value="<?php echo htmlspecialchars($form_data['time'] ?? ''); ?>">
                            <small>Рабочее время: 9:00 - 21:00</small>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-credit-card"></i> Способ оплаты *</label>
                        <div class="radio-group">
                            <label>
                                <input type="radio" name="payment_method" value="cash" 
                                    <?php echo (isset($form_data['payment_method']) && $form_data['payment_method'] == 'cash') ? 'checked' : ''; ?> required> 
                                <i class="fas fa-money-bill"></i> Наличные
                            </label>
                            <label>
                                <input type="radio" name="payment_method" value="card" 
                                    <?php echo (isset($form_data['payment_method']) && $form_data['payment_method'] == 'card') ? 'checked' : ''; ?> required> 
                                <i class="fas fa-credit-card"></i> Карта
                            </label>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Отправить запись</button>
                </form>
            <?php endif; ?>
        </div>
    </main>
    
    <?php include '../includes/footer.php'; ?>
    <script src="../js/main.js"></script>
</body>
</html>