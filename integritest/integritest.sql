-- Teacher accounts for class isolation
CREATE TABLE teachers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Exams created by specific teachers
CREATE TABLE exams (
    id INT AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT NOT NULL,
    exam_code VARCHAR(20) NOT NULL UNIQUE,
    exam_title VARCHAR(150) NOT NULL,
    class_section VARCHAR(100) NOT NULL,
    long_question_threshold INT DEFAULT 60, -- Seconds before flagging "took too long"
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE
);

-- Individual student exam sessions
CREATE TABLE exam_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exam_id INT NOT NULL,
    student_name VARCHAR(100) NOT NULL,
    student_number VARCHAR(50) NOT NULL,
    session_token CHAR(64) NULL,            -- Random token issued at start; required on every log/end request
    tab_switches INT DEFAULT 0,
    new_tabs_opened INT DEFAULT 0,
    unfocused_seconds INT DEFAULT 0,
    copy_attempts INT DEFAULT 0,
    started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ended_at TIMESTAMP NULL,                -- Set by end_session.php when student clicks "End Exam Session"
    last_active TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE,
    UNIQUE KEY uq_session_token (session_token)
);

-- Detailed logs (copied text, slow questions, timestamps)
CREATE TABLE behavior_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id INT NOT NULL,
    event_type ENUM('TAB_SWITCH', 'NEW_TAB', 'COPY_ATTEMPT', 'LONG_QUESTION') NOT NULL,
    details TEXT,
    duration_seconds INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (session_id) REFERENCES exam_sessions(id) ON DELETE CASCADE
);