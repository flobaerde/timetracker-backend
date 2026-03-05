CREATE TABLE IF NOT EXISTS pauses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    work_time_id INT NOT NULL,
    start_time DATETIME NOT NULL,
    end_time DATETIME,
    FOREIGN KEY (work_time_id) REFERENCES work_times(id) ON DELETE CASCADE
);
