
CREATE TABLE IF NOT EXISTS users (
    id int(11) NOT NULL AUTO_INCREMENT,
    name varchar(255) NOT NULL,
    student_id varchar(50) NOT NULL,
    role enum('student','admin') NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY student_id (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS courses (
    id int(11) NOT NULL AUTO_INCREMENT,
    name varchar(255) NOT NULL,
    year_level int(11) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS attendance (
    id int(11) NOT NULL AUTO_INCREMENT,
    student_id int(11) NOT NULL,
    course_id int(11) NOT NULL,
    date date NOT NULL,
    time time NOT NULL,
    is_late tinyint(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY student_attendance (student_id,course_id,date),
    KEY course_id (course_id),
    CONSTRAINT attendance_ibfk_1 FOREIGN KEY (student_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT attendance_ibfk_2 FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS excuse_letters (
    id int(11) NOT NULL AUTO_INCREMENT,
    user_id int(11) NOT NULL,
    course_id int(11) NOT NULL,
    letter_file_path varchar(255) NOT NULL,
    status enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
    date_submitted timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY user_id (user_id),
    KEY course_id (course_id),
    CONSTRAINT excuse_letters_ibfk_1 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT excuse_letters_ibfk_2 FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;