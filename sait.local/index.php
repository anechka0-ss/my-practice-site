<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Beauty Salon - Запись в салон красоты</title>
     <link rel="icon" type="image/x-icon" href="/favicon.png">
    <link rel="shortcut icon" href="/favicon.png">
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include $_SERVER['DOCUMENT_ROOT'] . '/includes/header.php'; ?>
    
    <main>
        
        <div class="slider-container">
            <div class="slider">
                <div class="slide active">
                    <img src="/images/slider/slide1.jpg" alt="Салон красоты">
                    <div class="slide-caption">
                        <h2>Добро пожаловать в Beauty Salon</h2>
                        <p>Профессиональный уход и стильные образы</p>
                    </div>
                </div>
                <div class="slide">
                    <img src="/images/slider/slide2.jpg" alt="Стрижки">
                    <div class="slide-caption">
                        <h2>Современные стрижки</h2>
                        <p>Индивидуальный подход к каждому клиенту</p>
                    </div>
                </div>
                <div class="slide">
                    <img src="/images/slider/slide3.jpg" alt="Маникюр">
                    <div class="slide-caption">
                        <h2>Идеальный маникюр</h2>
                        <p>Качественные материалы и стерильные инструменты</p>
                    </div>
                </div>
                <div class="slide">
                    <img src="/images/slider/slide4.jpg" alt="Окрашивание">
                    <div class="slide-caption">
                        <h2>Профессиональное окрашивание</h2>
                        <p>Трендовые техники и безопасные составы</p>
                    </div>
                </div>
            </div>
            <button class="slider-btn prev"><i class="fas fa-chevron-left"></i></button>
            <button class="slider-btn next"><i class="fas fa-chevron-right"></i></button>
            <div class="slider-dots"></div>
        </div>

        <section class="services-section">
            <h2>Наши услуги</h2>
            <div class="services-grid">
                <?php
                try {
                    $query = "SELECT * FROM services WHERE is_active = 1 LIMIT 6";
                    $stmt = $db->prepare($query);
                    $stmt->execute();
                    
                    if($stmt->rowCount() > 0) {
                        while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                            $photo = !empty($row['photo']) ? $row['photo'] : 'default-service.jpg';
                            echo '<div class="service-card">';
                            echo '<div class="service-image">';
                            echo '<img src="/images/services/' . htmlspecialchars($photo) . '" alt="' . htmlspecialchars($row['name']) . '">';
                            echo '</div>';
                            echo '<div class="service-content">';
                            echo '<h3>' . htmlspecialchars($row['name']) . '</h3>';
                            echo '<p>' . htmlspecialchars($row['description']) . '</p>';
                            echo '<div class="price">' . number_format($row['price'], 0, '', ' ') . ' ₽</div>';
                            echo '<div class="duration"><i class="far fa-clock"></i> ' . $row['duration'] . ' мин</div>';
                            if(isset($_SESSION['user_id'])) {
                                echo '<a href="/pages/create_appointment.php?service_id=' . $row['id'] . '" class="btn">Записаться</a>';
                            } else {
                                echo '<a href="/pages/login.php" class="btn">Войдите, чтобы записаться</a>';
                            }
                            echo '</div></div>';
                        }
                    } else {
                        echo '<p class="no-data">Услуги пока не добавлены</p>';
                    }
                } catch(PDOException $e) {
                    echo '<p class="no-data">Ошибка загрузки услуг</p>';
                }
                ?>
            </div>
        </section>

        <section class="masters-section">
            <h2>Наши мастера</h2>
            <div class="masters-grid">
                <?php
                try {
                    $query = "SELECT * FROM masters WHERE is_active = 1";
                    $stmt = $db->prepare($query);
                    $stmt->execute();
                    
                    if($stmt->rowCount() > 0) {
                        while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                            $photo = !empty($row['photo']) ? $row['photo'] : 'default-master.jpg';
                            echo '<div class="master-card">';
                            echo '<div class="master-photo">';
                            echo '<img src="/images/masters/' . htmlspecialchars($photo) . '" alt="' . htmlspecialchars($row['full_name']) . '">';
                            echo '</div>';
                            echo '<h3>' . htmlspecialchars($row['full_name']) . '</h3>';
                            echo '<p class="specialization"><i class="fas fa-scissors"></i> ' . htmlspecialchars($row['specialization']) . '</p>';
                            echo '<p><i class="fas fa-phone"></i> ' . htmlspecialchars($row['phone']) . '</p>';
                            echo '</div>';
                        }
                    } else {
                        echo '<p class="no-data">Мастера пока не добавлены</p>';
                    }
                } catch(PDOException $e) {
                    echo '<p class="no-data">Ошибка загрузки мастеров</p>';
                }
                ?>
            </div>
        </section>
        
        <section class="features-section">
            <h2>Почему выбирают нас</h2>
            <div class="features-grid">
                <div class="feature-card">
                    <i class="fas fa-certificate"></i>
                    <h3>Профессионалы</h3>
                    <p>Опытные мастера с многолетним стажем</p>
                </div>
                <div class="feature-card">
                    <i class="fas fa-clock"></i>
                    <h3>Удобное время</h3>
                    <p>Работаем ежедневно с 9:00 до 21:00</p>
                </div>
                <div class="feature-card">
                    <i class="fas fa-star"></i>
                    <h3>Качество</h3>
                    <p>Только проверенные материалы и средства</p>
                </div>
                <div class="feature-card">
                    <i class="fas fa-hand-holding-heart"></i>
                    <h3>Индивидуальный подход</h3>
                    <p>Учитываем все пожелания клиентов</p>
                </div>
            </div>
        </section>
    </main>
    
    <?php include $_SERVER['DOCUMENT_ROOT'] . '/includes/footer.php'; ?>
    
    <script src="/js/main.js"></script>
</body>
</html>