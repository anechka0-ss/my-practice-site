<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /pages/login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$date_filter = isset($_GET['date']) ? $_GET['date'] : '';

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$query = "SELECT a.*, u.full_name as user_name, u.phone as user_phone, u.email as user_email,
          s.name as service_name, s.price, s.photo as service_photo, m.full_name as master_name 
          FROM appointments a 
          JOIN users u ON a.user_id = u.id 
          JOIN services s ON a.service_id = s.id 
          JOIN masters m ON a.master_id = m.id 
          WHERE 1=1";

$params = [];

if($status_filter != 'all') {
    $query .= " AND a.status = :status";
    $params[':status'] = $status_filter;
}

if($date_filter) {
    $query .= " AND a.appointment_date = :date";
    $params[':date'] = $date_filter;
}

$count_query = str_replace("a.*, u.full_name as user_name, u.phone as user_phone, u.email as user_email, s.name as service_name, s.price, s.photo as service_photo, m.full_name as master_name", "COUNT(*) as total", $query);
$count_stmt = $db->prepare($count_query);
foreach($params as $key => $value) {
    $count_stmt->bindValue($key, $value);
}
$count_stmt->execute();
$total = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total / $limit);

$query .= " ORDER BY a.created_at DESC LIMIT :limit OFFSET :offset";
$stmt = $db->prepare($query);
foreach($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
а
$status_change_success = false;
$status_change_error = '';

if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $appointment_id = (int)$_POST['appointment_id'];
    $new_status = $_POST['new_status'];
    
    $valid_statuses = ['new', 'in_review', 'in_progress', 'completed', 'cancelled'];
    
    if(in_array($new_status, $valid_statuses)) {
        $update_query = "UPDATE appointments SET status = :status WHERE id = :id";
        $update_stmt = $db->prepare($update_query);
        
        if($update_stmt->execute([':status' => $new_status, ':id' => $appointment_id])) {
            $status_change_success = true;
        } else {
            $status_change_error = 'Ошибка при обновлении статуса';
        }
    } else {
        $status_change_error = 'Неверный статус';
    }
}

$dates_query = "SELECT DISTINCT appointment_date FROM appointments ORDER BY appointment_date DESC";
$dates_stmt = $db->prepare($dates_query);
$dates_stmt->execute();
$dates = $dates_stmt->fetchAll(PDO::FETCH_COLUMN);

$statuses = [
    'new' => ['name' => 'Новая', 'class' => 'status-new', 'icon' => 'fa-clock'],
    'in_review' => ['name' => 'В рассмотрении', 'class' => 'status-review', 'icon' => 'fa-eye'],
    'in_progress' => ['name' => 'В работе', 'class' => 'status-progress', 'icon' => 'fa-spinner'],
    'completed' => ['name' => 'Выполнено', 'class' => 'status-completed', 'icon' => 'fa-check-circle'],
    'cancelled' => ['name' => 'Отменено', 'class' => 'status-cancelled', 'icon' => 'fa-times-circle']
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
    <title>Панель администратора - Beauty Salon</title>
    <link rel="icon" type="image/x-icon" href="/favicon.png">
    <link rel="shortcut icon" href="/favicon.png">
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include $_SERVER['DOCUMENT_ROOT'] . '/includes/header.php'; ?>
    
    <main class="admin-page">
        <div class="container">
            <h2><i class="fas fa-user-shield"></i> Панель администратора</h2>
            
            <?php if($status_change_success): ?>
                <div class="alert success">
                    <i class="fas fa-check-circle"></i>
                    Статус записи успешно обновлен!
                </div>
            <?php endif; ?>
            
            <?php if($status_change_error): ?>
                <div class="alert error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $status_change_error; ?>
                </div>
            <?php endif; ?>
            
            <div class="admin-stats">
                <?php
                $stats_query = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'new' THEN 1 ELSE 0 END) as new,
                    SUM(CASE WHEN status = 'in_review' THEN 1 ELSE 0 END) as in_review,
                    SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled
                    FROM appointments";
                $stats_stmt = $db->prepare($stats_query);
                $stats_stmt->execute();
                $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
                ?>
                
                <div class="stat-card">
                    <i class="fas fa-calendar-alt"></i>
                    <div class="stat-number"><?php echo $stats['total']; ?></div>
                    <div class="stat-label">Всего записей</div>
                </div>
                <div class="stat-card new">
                    <i class="fas fa-clock"></i>
                    <div class="stat-number"><?php echo $stats['new']; ?></div>
                    <div class="stat-label">Новые</div>
                </div>
                <div class="stat-card in-progress">
                    <i class="fas fa-spinner"></i>
                    <div class="stat-number"><?php echo $stats['in_progress']; ?></div>
                    <div class="stat-label">В работе</div>
                </div>
                <div class="stat-card completed">
                    <i class="fas fa-check-circle"></i>
                    <div class="stat-number"><?php echo $stats['completed']; ?></div>
                    <div class="stat-label">Выполнено</div>
                </div>
            </div>
            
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
                    <p>Записей не найдено.</p>
                </div>
            <?php else: ?>
                <div class="table-container">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Фото</th>
                                <th>Клиент</th>
                                <th>Услуга</th>
                                <th>Мастер</th>
                                <th>Дата/Время</th>
                                <th>Способ оплаты</th>
                                <th>Статус</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($appointments as $appointment): ?>
                                <tr class="appointment-row" data-id="<?php echo $appointment['id']; ?>">
                                    <td>#<?php echo $appointment['id']; ?></td>
                                    <td>
                                        <?php 
                                        $photo = isset($appointment['service_photo']) && !empty($appointment['service_photo']) 
                                                 ? $appointment['service_photo'] 
                                                 : 'default-service.jpg';
                                        ?>
                                        <img src="/images/services/<?php echo htmlspecialchars($photo); ?>" 
                                             alt="<?php echo htmlspecialchars($appointment['service_name']); ?>"
                                             style="width: 50px; height: 50px; object-fit: cover; border-radius: 10px;">
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($appointment['user_name']); ?></strong><br>
                                        <small><?php echo htmlspecialchars($appointment['user_phone']); ?></small><br>
                                        <small><?php echo htmlspecialchars($appointment['user_email']); ?></small>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($appointment['service_name']); ?></strong><br>
                                        <small><?php echo number_format($appointment['price'], 0, '', ' '); ?> ₽</small>
                                    </td>
                                    <td><?php echo htmlspecialchars($appointment['master_name']); ?></td>
                                    <td>
                                        <?php echo date('d.m.Y', strtotime($appointment['appointment_date'])); ?><br>
                                        <?php echo substr($appointment['appointment_time'], 0, 5); ?>
                                    </td>
                                    <td>
                                        <i class="fas <?php echo $payment_methods[$appointment['payment_method']]['icon']; ?>"></i>
                                        <?php echo $payment_methods[$appointment['payment_method']]['name']; ?>
                                    </td>
                                    <td>
                                        <span class="status-badge <?php echo $statuses[$appointment['status']]['class']; ?>">
                                            <i class="fas <?php echo $statuses[$appointment['status']]['icon']; ?>"></i>
                                            <?php echo $statuses[$appointment['status']]['name']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn-change-status" onclick="showStatusModal(<?php echo $appointment['id']; ?>, '<?php echo $appointment['status']; ?>')">
                                            <i class="fas fa-edit"></i> Изменить статус
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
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
    
    <div id="statusModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-exchange-alt"></i> Изменение статуса записи</h3>
                <span class="close">&times;</span>
            </div>
            <div class="modal-body">
                <form method="POST" action="" id="statusForm">
                    <input type="hidden" name="appointment_id" id="modal_appointment_id">
                    <div class="form-group">
                        <label>Новый статус:</label>
                        <select name="new_status" id="modal_new_status" required>
                            <option value="new">Новая</option>
                            <option value="in_review">В рассмотрении</option>
                            <option value="in_progress">В работе</option>
                            <option value="completed">Выполнено</option>
                            <option value="cancelled">Отменено</option>
                        </select>
                    </div>
                    <div class="modal-actions">
                        <button type="submit" name="update_status" class="btn btn-primary">Сохранить</button>
                        <button type="button" class="btn btn-secondary" onclick="closeModal()">Отмена</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <?php include $_SERVER['DOCUMENT_ROOT'] . '/includes/footer.php'; ?>
    
    <style>
        .admin-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        
        .stat-card i {
            font-size: 2rem;
            color: #ff6b6b;
            margin-bottom: 0.5rem;
        }
        
        .stat-card .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .stat-card .stat-label {
            color: #6c757d;
            margin-top: 0.25rem;
        }
        
        .table-container {
            overflow-x: auto;
            margin-top: 2rem;
        }
        
        .admin-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .admin-table th {
            background: linear-gradient(135deg, #ff6b6b, #ff5252);
            color: white;
            padding: 1rem;
            text-align: left;
        }
        
        .admin-table td {
            padding: 1rem;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .admin-table tr:hover {
            background: #f8f9fa;
        }
        
        .btn-change-status {
            background: none;
            border: none;
            color: #ff6b6b;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 5px;
            transition: all 0.3s ease;
        }
        
        .btn-change-status:hover {
            background: #ff6b6b;
            color: white;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            animation: fadeIn 0.3s ease;
        }
        
        .modal-content {
            background-color: white;
            margin: 15% auto;
            padding: 0;
            width: 90%;
            max-width: 500px;
            border-radius: 15px;
            box-shadow: 0 5px 30px rgba(0,0,0,0.3);
            animation: slideDown 0.3s ease;
        }
        
        .modal-header {
            padding: 1rem 1.5rem;
            background: linear-gradient(135deg, #ff6b6b, #ff5252);
            color: white;
            border-radius: 15px 15px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-header h3 {
            margin: 0;
        }
        
        .modal-header .close {
            font-size: 1.5rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .modal-header .close:hover {
            transform: scale(1.1);
        }
        
        .modal-body {
            padding: 1.5rem;
        }
        
        .modal-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @media (max-width: 768px) {
            .admin-stats {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .admin-table th,
            .admin-table td {
                padding: 0.5rem;
                font-size: 0.85rem;
            }
            
            .modal-content {
                margin: 30% auto;
                width: 95%;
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
        
        let currentModal = null;
        
        function showStatusModal(id, currentStatus) {
            currentModal = document.getElementById('statusModal');
            document.getElementById('modal_appointment_id').value = id;
            const select = document.getElementById('modal_new_status');
            select.value = currentStatus;
            currentModal.style.display = 'block';
        }
        
        function closeModal() {
            if(currentModal) {
                currentModal.style.display = 'none';
            }
        }
        
        window.onclick = function(event) {
            if(event.target == currentModal) {
                closeModal();
            }
        }
        
        document.querySelector('.close')?.addEventListener('click', closeModal);
    </script>
</body>
</html>