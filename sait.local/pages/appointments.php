<?php
session_start();
require_once '../config/database.php';

if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$date_filter = isset($_GET['date']) ? $_GET['date'] : '';

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 5;
$offset = ($page - 1) * $limit;

$query = "SELECT a.*, s.name as service_name, s.price, m.full_name as master_name 
          FROM appointments a 
          JOIN services s ON a.service_id = s.id 
          JOIN masters m ON a.master_id = m.id 
          WHERE a.user_id = :user_id";

$params = [':user_id' => $_SESSION['user_id']];

if($status_filter != 'all') {
    $query .= " AND a.status = :status";
    $params[':status'] = $status_filter;
}

if($date_filter) {
    $query .= " AND a.appointment_date = :date";
    $params[':date'] = $date_filter;
}

$count_query = str_replace("a.*, s.name as service_name, s.price, m.full_name as master_name", "COUNT(*) as total", $query);
$count_stmt = $db->prepare($count_query);
foreach($params as $key => $value) {
    $count_stmt->bindValue($key, $value);
}
$count_stmt->execute();
$total = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total / $limit);

// Добавляем пагинацию и сортировку
$query .= " ORDER BY a.appointment_date DESC, a.appointment_time DESC LIMIT :limit OFFSET :offset";
$stmt = $db->prepare($query);
foreach($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Обработка отзыва
$review_success = false;
$review_error = '';

if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_review'])) {
    $appointment_id = (int)$_POST['appointment_id'];
    $review = trim($_POST['review']);
    $rating = (int)$_POST['rating'];
   
    if(empty($review)) {
        $review_error = 'Пожалуйста, напишите отзыв';
    } elseif(strlen($review) < 10) {
        $review_error = 'Отзыв должен содержать не менее 10 символов';
    } elseif($rating < 1 || $rating > 5) {
        $review_error = 'Оценка должна быть от 1 до 5';
    } else {
        $update_query = "UPDATE appointments SET review = :review, rating = :rating 
                        WHERE id = :id AND user_id = :user_id AND status = 'completed'";
        $update_stmt = $db->prepare($update_query);
        
        if($update_stmt->execute([
            ':review' => $review,
            ':rating' => $rating,
            ':id' => $appointment_id,
            ':user_id' => $_SESSION['user_id']
        ])) {
            $review_success = true;
            // Обновляем данные в текущем массиве
            foreach($appointments as &$app) {
                if($app['id'] == $appointment_id) {
                    $app['review'] = $review;
                    $app['rating'] = $rating;
                    break;
                }
            }
        } else {
            $review_error = 'Ошибка при сохранении отзыва';
        }
    }
}

$dates_query = "SELECT DISTINCT appointment_date FROM appointments WHERE user_id = :user_id ORDER BY appointment_date DESC";
$dates_stmt = $db->prepare($dates_query);
$dates_stmt->execute([':user_id' => $_SESSION['user_id']]);
$dates = $dates_stmt->fetchAll(PDO::FETCH_COLUMN);

$statuses = [
    'new' => ['name' => 'Новая', 'class' => 'status-new', 'icon' => 'fa-clock', 'color' => '#17a2b8'],
    'in_review' => ['name' => 'В рассмотрении', 'class' => 'status-review', 'icon' => 'fa-eye', 'color' => '#ffc107'],
    'in_progress' => ['name' => 'В работе', 'class' => 'status-progress', 'icon' => 'fa-spinner', 'color' => '#007bff'],
    'completed' => ['name' => 'Выполнено', 'class' => 'status-completed', 'icon' => 'fa-check-circle', 'color' => '#28a745'],
    'cancelled' => ['name' => 'Отменено', 'class' => 'status-cancelled', 'icon' => 'fa-times-circle', 'color' => '#dc3545']
];

$payment_methods = [
    'cash' => ['name' => 'Наличные', 'icon' => 'fa-money-bill'],
    'card' => ['name' => 'Карта', 'icon' => 'fa-credit-card']
];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Мои записи - Beauty Salon</title>
    <link rel="icon" type="image/x-icon" href="/favicon.png">
    <link rel="shortcut icon" href="/favicon.png">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <main class="appointments-page">
        <div class="container">
            <h2><i class="fas fa-calendar-alt"></i> Мои записи</h2>
            
            <?php if($review_success): ?>
                <div class="alert success">
                    <i class="fas fa-check-circle"></i>
                    Спасибо за ваш отзыв!
                </div>
            <?php endif; ?>
            
            <?php if($review_error): ?>
                <div class="alert error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $review_error; ?>
                </div>
            <?php endif; ?>
            
            <!-- Фильтры -->
            <div class="filters">
                <div class="filter-group">
                    <label><i class="fas fa-filter"></i> Статус:</label>
                    <select id="statusFilter" onchange="updateFilters()">
                        <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>Все статусы</option>
                        <?php foreach($statuses as $key => $status): ?>
                            <option value="<?php echo $key; ?>" <?php echo $status_filter == $key ? 'selected' : ''; ?>>
                                <?php echo $status['name']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label><i class="fas fa-calendar"></i> Дата:</label>
                    <select id="dateFilter" onchange="updateFilters()">
                        <option value="">Все даты</option>
                        <?php foreach($dates as $date): ?>
                            <option value="<?php echo $date; ?>" <?php echo $date_filter == $date ? 'selected' : ''; ?>>
                                <?php echo date('d.m.Y', strtotime($date)); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <button onclick="resetFilters()" class="btn btn-secondary" style="padding: 0.5rem 1rem;">
                        <i class="fas fa-undo"></i> Сбросить
                    </button>
                </div>
            </div>
            
            <?php if(empty($appointments)): ?>
                <div class="alert info" style="text-align: center;">
                    <i class="fas fa-info-circle"></i>
                    <p>У вас пока нет записей.</p>
                    <a href="create_appointment.php" class="btn btn-primary" style="margin-top: 1rem; display: inline-block;">
                        <i class="fas fa-plus-circle"></i> Создать запись
                    </a>
                </div>
            <?php else: ?>
                <div class="appointments-list">
                    <?php foreach($appointments as $appointment): ?>
                        <div class="appointment-card" data-id="<?php echo $appointment['id']; ?>">
                            <div class="appointment-header">
                                <div class="appointment-title">
                                    <h3><i class="fas fa-tag"></i> <?php echo htmlspecialchars($appointment['appointment_title']); ?></h3>
                                    <span class="status-badge <?php echo $statuses[$appointment['status']]['class']; ?>">
                                        <i class="fas <?php echo $statuses[$appointment['status']]['icon']; ?>"></i>
                                        <?php echo $statuses[$appointment['status']]['name']; ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="appointment-details">
                                <div class="detail-item">
                                    <i class="fas fa-cut"></i>
                                    <span><strong>Услуга:</strong> <?php echo htmlspecialchars($appointment['service_name']); ?></span>
                                    <span class="price"><?php echo number_format($appointment['price'], 0, '', ' '); ?> ₽</span>
                                </div>
                                <div class="detail-item">
                                    <i class="fas fa-user-md"></i>
                                    <span><strong>Мастер:</strong> <?php echo htmlspecialchars($appointment['master_name']); ?></span>
                                </div>
                                <div class="detail-item">
                                    <i class="fas fa-calendar-day"></i>
                                    <span><strong>Дата:</strong> <?php echo date('d.m.Y', strtotime($appointment['appointment_date'])); ?></span>
                                    <span><strong>Время:</strong> <?php echo substr($appointment['appointment_time'], 0, 5); ?></span>
                                </div>
                                <div class="detail-item">
                                    <i class="fas fa-credit-card"></i>
                                    <span><strong>Оплата:</strong> 
                                        <i class="fas <?php echo $payment_methods[$appointment['payment_method']]['icon']; ?>"></i>
                                        <?php echo $payment_methods[$appointment['payment_method']]['name']; ?>
                                    </span>
                                </div>
                                <div class="detail-item">
                                    <i class="fas fa-calendar-alt"></i>
                                    <span><strong>Создана:</strong> <?php echo date('d.m.Y H:i', strtotime($appointment['created_at'])); ?></span>
                                </div>
                            </div>
                            
                            <!-- Отзыв -->
                            <?php if($appointment['status'] == 'completed'): ?>
                                <div class="review-section">
                                    <?php if(!empty($appointment['review'])): ?>
                                        <div class="review-display">
                                            <div class="review-header">
                                                <i class="fas fa-star"></i>
                                                <span>Ваш отзыв:</span>
                                                <div class="rating">
                                                    <?php for($i = 1; $i <= 5; $i++): ?>
                                                        <i class="fas fa-star <?php echo $i <= $appointment['rating'] ? 'active' : ''; ?>"></i>
                                                    <?php endfor; ?>
                                                </div>
                                            </div>
                                            <p><?php echo htmlspecialchars($appointment['review']); ?></p>
                                        </div>
                                    <?php else: ?>
                                        <button class="btn-review" onclick="showReviewForm(<?php echo $appointment['id']; ?>)">
                                            <i class="fas fa-pen"></i> Оставить отзыв
                                        </button>
                                        
                                        <form method="POST" action="" class="review-form hidden" id="review-form-<?php echo $appointment['id']; ?>">
                                            <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
                                            <div class="form-group">
                                                <label>Оценка:</label>
                                                <div class="rating-input">
                                                    <?php for($i = 1; $i <= 5; $i++): ?>
                                                        <i class="far fa-star" data-rating="<?php echo $i; ?>" onclick="setRating(this, <?php echo $appointment['id']; ?>)"></i>
                                                    <?php endfor; ?>
                                                </div>
                                                <input type="hidden" name="rating" id="rating-<?php echo $appointment['id']; ?>" required>
                                            </div>
                                            <div class="form-group">
                                                <label>Ваш отзыв:</label>
                                                <textarea name="review" rows="3" required placeholder="Расскажите о качестве обслуживания..."></textarea>
                                            </div>
                                            <div class="review-actions">
                                                <button type="submit" name="add_review" class="btn btn-primary">Отправить отзыв</button>
                                                <button type="button" class="btn btn-secondary" onclick="hideReviewForm(<?php echo $appointment['id']; ?>)">Отмена</button>
                                            </div>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Пагинация -->
                <?php if($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if($page > 1): ?>
                            <a href="?page=<?php echo $page-1; ?>&status=<?php echo $status_filter; ?>&date=<?php echo $date_filter; ?>">
                                <i class="fas fa-chevron-left"></i> Назад
                            </a>
                        <?php endif; ?>
                        
                        <?php for($i = 1; $i <= $total_pages; $i++): ?>
                            <?php if($i == $page): ?>
                                <span class="active"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?page=<?php echo $i; ?>&status=<?php echo $status_filter; ?>&date=<?php echo $date_filter; ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if($page < $total_pages): ?>
                            <a href="?page=<?php echo $page+1; ?>&status=<?php echo $status_filter; ?>&date=<?php echo $date_filter; ?>">
                                Вперед <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </main>
    
    <?php include '../includes/footer.php'; ?>
    
    <style>
        .appointment-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }
        
        .appointment-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        
        .appointment-header {
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .appointment-title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .appointment-title h3 {
            margin: 0;
            color: #2c3e50;
        }
        
        .appointment-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 0.8rem;
            margin-bottom: 1rem;
        }
        
        .detail-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #6c757d;
        }
        
        .detail-item i {
            width: 20px;
            color: #ff6b6b;
        }
        
        .detail-item .price {
            margin-left: auto;
            color: #ff6b6b;
            font-weight: bold;
        }
        
        .review-section {
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #e0e0e0;
        }
        
        .review-display {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 10px;
        }
        
        .review-header {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
        }
        
        .review-header .rating {
            display: flex;
            gap: 0.2rem;
        }
        
        .review-header .rating i {
            color: #ffc107;
        }
        
        .btn-review {
            background: none;
            border: none;
            color: #ff6b6b;
            cursor: pointer;
            padding: 0.5rem;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }
        
        .btn-review:hover {
            color: #ff5252;
            transform: translateX(5px);
        }
        
        .review-form {
            margin-top: 1rem;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 10px;
            animation: slideDown 0.3s ease;
        }
        
        .review-form.hidden {
            display: none;
        }
        
        .rating-input {
            display: flex;
            gap: 0.5rem;
            cursor: pointer;
        }
        
        .rating-input i {
            font-size: 1.5rem;
            color: #ddd;
            transition: all 0.3s ease;
        }
        
        .rating-input i:hover,
        .rating-input i.active {
            color: #ffc107;
        }
        
        .review-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
        }
        
        @media (max-width: 768px) {
            .appointment-details {
                grid-template-columns: 1fr;
            }
            
            .appointment-title {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
    
    <script>
        function updateFilters() {
            const status = document.getElementById('statusFilter').value;
            const date = document.getElementById('dateFilter').value;
            let url = '?';
            if(status !== 'all') url += 'status=' + status;
            if(date) url += (status !== 'all' ? '&' : '') + 'date=' + date;
            window.location.href = url || '?';
        }
        
        function resetFilters() {
            window.location.href = '?';
        }
        
        function showReviewForm(id) {
            document.getElementById('review-form-' + id).classList.remove('hidden');
        }
        
        function hideReviewForm(id) {
            document.getElementById('review-form-' + id).classList.add('hidden');
        }
        
        function setRating(element, id) {
            const rating = element.dataset.rating;
            const stars = element.parentElement.querySelectorAll('i');
            stars.forEach((star, index) => {
                if(index < rating) {
                    star.classList.remove('far');
                    star.classList.add('fas');
                    star.classList.add('active');
                } else {
                    star.classList.remove('fas');
                    star.classList.add('far');
                    star.classList.remove('active');
                }
            });
            document.getElementById('rating-' + id).value = rating;
        }
    </script>
</body>
</html>