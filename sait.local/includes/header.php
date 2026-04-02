<header>
    <nav class="navbar">
        <div class="nav-container">
            <a href="/" class="logo">
                <i class="fas fa-spa"></i>
                <span>Beauty Salon</span>
            </a>
            <button class="nav-toggle" aria-label="Toggle navigation">
                <span></span>
                <span></span>
                <span></span>
            </button>
            <ul class="nav-menu">
                <li><a href="/"><i class="fas fa-home"></i> Главная</a></li>
                <?php if(isset($_SESSION['user_id'])): ?>
                    <li><a href="/pages/appointments.php"><i class="fas fa-calendar-alt"></i> Мои записи</a></li>
                    <li><a href="/pages/create_appointment.php"><i class="fas fa-plus-circle"></i> Новая запись</a></li>
                    <?php if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                        <li><a href="/pages/admin.php"><i class="fas fa-user-shield"></i> Админ панель</a></li>
                    <?php endif; ?>
                    <li class="user-welcome">
                        <i class="fas fa-user-circle"></i>
                        <span><?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
                    </li>
                    <li><a href="/pages/logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Выйти</a></li>
                <?php else: ?>
                    <li><a href="/pages/login.php"><i class="fas fa-sign-in-alt"></i> Вход</a></li>
                    <li><a href="/pages/register.php"><i class="fas fa-user-plus"></i> Регистрация</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>
</header>