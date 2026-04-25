-- Community Forum Database Setup
CREATE DATABASE IF NOT EXISTS community_forum CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE community_forum;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    avatar_letter VARCHAR(2) NOT NULL DEFAULT 'U',
    bio TEXT DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS threads (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    category VARCHAR(50) DEFAULT 'General',
    upvotes INT DEFAULT 0,
    views INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS replies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    thread_id INT NOT NULL,
    user_id INT NOT NULL,
    content TEXT NOT NULL,
    upvotes INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (thread_id) REFERENCES threads(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS thread_upvotes (
    user_id INT NOT NULL,
    thread_id INT NOT NULL,
    PRIMARY KEY (user_id, thread_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (thread_id) REFERENCES threads(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS reply_upvotes (
    user_id INT NOT NULL,
    reply_id INT NOT NULL,
    PRIMARY KEY (user_id, reply_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (reply_id) REFERENCES replies(id) ON DELETE CASCADE
);

-- Sample data
INSERT INTO users (username, email, password_hash, avatar_letter, bio) VALUES
('alexmora', 'alex@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'AM', 'Software developer passionate about open source.'),
('leenguyen', 'lee@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'LN', 'UX designer & community builder.');

INSERT INTO threads (user_id, title, content, category, upvotes, views) VALUES
(1, 'What makes a great API design?', 'I have been thinking a lot about what separates a frustrating API from one that developers genuinely enjoy working with. Consistency, good error messages, and predictability seem to top the list. What do you all think?', 'Technology', 14, 230),
(2, 'The quiet power of reading fiction as a developer', 'We talk a lot about technical books and documentation. But I have found that reading novels has improved my communication skills, empathy in code reviews, and even my ability to architect complex systems.', 'Life', 27, 415),
(1, 'How do you handle burnout in tech?', 'Burnout hit me hard last quarter. I took a week off, changed my work routine, and started being more deliberate about saying no. Curious what strategies others have found helpful.', 'Career', 38, 680);

INSERT INTO replies (thread_id, user_id, content, upvotes) VALUES
(1, 2, 'Versioning from day one is something I wish every API did. Retrofitting versioning is painful for everyone involved.', 9),
(1, 1, 'Documentation with real-world examples beats auto-generated docs every time. Show me what it does, not just what it is.', 12),
(2, 1, 'This resonates deeply. Dostoevsky made me a better system designer — seriously!', 7),
(3, 2, 'Burnout is real. For me, strict working hours and no Slack after 6pm changed everything.', 15);
