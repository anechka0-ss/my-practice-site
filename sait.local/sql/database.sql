
CREATE DATABASE IF NOT EXISTS beauty_salon;
USE beauty_salon;

CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    role ENUM('user', 'admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS services (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    duration INT NOT NULL COMMENT 'Длительность в минутах',
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS masters (
    id INT PRIMARY KEY AUTO_INCREMENT,
    full_name VARCHAR(100) NOT NULL,
    specialization VARCHAR(100),
    phone VARCHAR(20),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS appointments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    service_id INT NOT NULL,
    master_id INT NOT NULL,
    appointment_title VARCHAR(200) NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    payment_method ENUM('cash', 'card') NOT NULL,
    status ENUM('new', 'in_review', 'in_progress', 'completed', 'cancelled') DEFAULT 'new',
    review TEXT,
    rating INT CHECK (rating >= 1 AND rating <= 5),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id),
    FOREIGN KEY (master_id) REFERENCES masters(id)
);

INSERT INTO users (username, password, full_name, phone, email, role) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Администратор', '8(999)999-99-99', 'admin@beautysalon.ru', 'admin');

INSERT INTO services (name, description, price, duration) VALUES
('Стрижка женская', 'Стрижка любой сложности с укладкой и советами по уходу', 1500.00, 60),
('Стрижка мужская', 'Классическая или модельная мужская стрижка', 800.00, 30),
('Окрашивание', 'Окрашивание волос любой сложности профессиональными красителями', 3500.00, 120),
('Маникюр', 'Классический/аппаратный маникюр с покрытием гель-лак', 1200.00, 60),
('Педикюр', 'Комплексный педикюр с уходом за стопами', 1800.00, 90),
('Укладка', 'Вечерняя или повседневная укладка любой сложности', 1000.00, 45),
('Ламинирование ресниц', 'Ламинирование ресниц с питательным уходом', 2500.00, 90),
('Брови', 'Коррекция и окрашивание бровей', 800.00, 30);

INSERT INTO masters (full_name, specialization, phone) VALUES
('Анна Иванова', 'Женские стрижки, окрашивание', '8(999)111-22-33'),
('Валерия Славина', 'Мужские стрижки, укладки', '8(999)222-33-44'),
('Карина Горячая', 'Маникюр, педикюр', '8(999)333-44-55'),
('Анна Сидней', 'Окрашивание, ламинирование ресниц', '8(999)444-55-66'),
('Цырен Цыпкин', 'Мужские стрижки, брови', '8(999)555-66-77');