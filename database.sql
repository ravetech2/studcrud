-- Senior High School Management System database schema and starter records.
CREATE DATABASE IF NOT EXISTS senior_high_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE senior_high_db;

CREATE TABLE admin (
  admin_id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(80) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  fullname VARCHAR(150) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE year_levels (
  year_level_id INT AUTO_INCREMENT PRIMARY KEY,
  year_level_name VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE strands (
  strand_id INT AUTO_INCREMENT PRIMARY KEY,
  strand_code VARCHAR(20) NOT NULL UNIQUE,
  strand_name VARCHAR(120) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE students (
  student_id INT AUTO_INCREMENT PRIMARY KEY,
  student_number VARCHAR(40) NOT NULL UNIQUE,
  firstname VARCHAR(80) NOT NULL,
  middlename VARCHAR(80) NULL,
  lastname VARCHAR(80) NOT NULL,
  gender ENUM('Male','Female','Other') NULL,
  birthdate DATE NULL,
  email VARCHAR(160) UNIQUE NULL,
  password VARCHAR(255) NOT NULL,
  contact_number VARCHAR(40) NULL,
  address TEXT NULL,
  year_level_id INT NOT NULL,
  semester ENUM('1st Semester','2nd Semester') NOT NULL DEFAULT '1st Semester',
  strand_id INT NOT NULL,
  enrollment_status ENUM('Enrolled','Pending','Graduated','Dropped') NOT NULL DEFAULT 'Pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_student_year FOREIGN KEY (year_level_id) REFERENCES year_levels(year_level_id),
  CONSTRAINT fk_student_strand FOREIGN KEY (strand_id) REFERENCES strands(strand_id)
) ENGINE=InnoDB;

CREATE TABLE subjects (
  subject_id INT AUTO_INCREMENT PRIMARY KEY,
  subject_code VARCHAR(30) NOT NULL UNIQUE,
  subject_name VARCHAR(150) NOT NULL,
  description TEXT NULL,
  units DECIMAL(4,1) DEFAULT 3.0,
  year_level_id INT NOT NULL,
  strand_id INT NULL,
  semester ENUM('1st Semester','2nd Semester') NOT NULL,
  FOREIGN KEY (year_level_id) REFERENCES year_levels(year_level_id),
  FOREIGN KEY (strand_id) REFERENCES strands(strand_id)
) ENGINE=InnoDB;

CREATE TABLE student_subjects (
  enrollment_id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  subject_id INT NOT NULL,
  school_year VARCHAR(20) NOT NULL,
  semester ENUM('1st Semester','2nd Semester') NOT NULL,
  enrollment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id) REFERENCES students(student_id),
  FOREIGN KEY (subject_id) REFERENCES subjects(subject_id),
  UNIQUE KEY unique_enrollment (student_id,subject_id,school_year,semester)
) ENGINE=InnoDB;

CREATE TABLE grades (
  grade_id INT AUTO_INCREMENT PRIMARY KEY,
  enrollment_id INT NOT NULL,
  grading_period ENUM('1st Quarter','2nd Quarter','3rd Quarter','4th Quarter') NOT NULL,
  grade DECIMAL(5,2) NULL,
  remarks VARCHAR(100) NULL,
  date_recorded TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (enrollment_id) REFERENCES student_subjects(enrollment_id),
  UNIQUE KEY unique_grade (enrollment_id,grading_period),
  CHECK (grade IS NULL OR (grade >= 0 AND grade <= 100))
) ENGINE=InnoDB;

INSERT INTO year_levels (year_level_name) VALUES ('Grade 11'),('Grade 12');
INSERT INTO strands (strand_code,strand_name) VALUES
('STEM','Science, Technology, Engineering and Mathematics'),
('ABM','Accountancy, Business and Management'),
('HUMSS','Humanities and Social Sciences'),
('GAS','General Academic Strand'),
('TVL-ICT','Technical-Vocational-Livelihood - ICT'),
('TVL-HE','Technical-Vocational-Livelihood - Home Economics'),
('ADT','Arts and Design Track');

-- Subjects (Grade 11-12). strand_id NULL = core/applied subjects taken by all strands.
INSERT INTO subjects (subject_code,subject_name,description,units,year_level_id,strand_id,semester) VALUES
('CORE-11-01','Oral Communication','Core',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),NULL,'1st Semester'),
('CORE-11-02','Reading and Writing Skills','Core',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),NULL,'2nd Semester'),
('CORE-11-03','Komunikasyon at Pananaliksik sa Wika at Kulturang Pilipino','Core',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),NULL,'1st Semester'),
('CORE-11-04','Pagbasa at Pagsusuri ng Iba''t Ibang Teksto Tungo sa Pananaliksik','Core',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),NULL,'2nd Semester'),
('CORE-11-05','21st Century Literature from the Philippines and the World','Core',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),NULL,'2nd Semester'),
('CORE-11-06','Contemporary Philippine Arts from the Regions','Core',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),NULL,'2nd Semester'),
('CORE-11-07','Media and Information Literacy','Core',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),NULL,'2nd Semester'),
('CORE-11-08','General Mathematics','Core',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),NULL,'1st Semester'),
('CORE-11-09','Statistics and Probability','Core',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),NULL,'2nd Semester'),
('CORE-11-10','Earth and Life Science','Core',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),NULL,'1st Semester'),
('CORE-11-11','Physical Science','Core',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),NULL,'2nd Semester'),
('CORE-11-12','Personal Development','Core',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),NULL,'2nd Semester'),
('CORE-11-13','Understanding Culture, Society and Politics','Core',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),NULL,'1st Semester'),
('CORE-11-14','Introduction to the Philosophy of the Human Person','Core',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),NULL,'2nd Semester'),
('CORE-11-15','Physical Education and Health 1','Core',2.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),NULL,'1st Semester'),
('CORE-11-16','Physical Education and Health 2','Core',2.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),NULL,'2nd Semester'),
('CORE-12-01','Physical Education and Health 3','Core',2.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 12'),NULL,'1st Semester'),
('CORE-12-02','Physical Education and Health 4','Core',2.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 12'),NULL,'2nd Semester'),
('CORE-11-17','English for Academic and Professional Purposes','Applied',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),NULL,'1st Semester'),
('CORE-11-18','Practical Research 1','Applied',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),NULL,'2nd Semester'),
('CORE-12-03','Practical Research 2','Applied',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 12'),NULL,'1st Semester'),
('CORE-12-04','Filipino sa Piling Larang','Applied',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 12'),NULL,'2nd Semester'),
('CORE-11-19','Empowerment Technologies','Applied',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),NULL,'1st Semester'),
('CORE-12-05','Entrepreneurship','Applied',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 12'),NULL,'1st Semester'),
('CORE-12-06','Inquiries, Investigations and Immersion','Applied',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 12'),NULL,'2nd Semester'),
('ABM-11-01','Applied Economics','Specialized',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),(SELECT strand_id FROM strands WHERE strand_code='ABM'),'1st Semester'),
('ABM-11-02','Business Ethics and Social Responsibility','Specialized',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),(SELECT strand_id FROM strands WHERE strand_code='ABM'),'1st Semester'),
('ABM-11-03','Fundamentals of Accountancy, Business and Management 1','Specialized',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),(SELECT strand_id FROM strands WHERE strand_code='ABM'),'2nd Semester'),
('ABM-11-04','Fundamentals of Accountancy, Business and Management 2','Specialized',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),(SELECT strand_id FROM strands WHERE strand_code='ABM'),'2nd Semester'),
('ABM-12-01','Business Mathematics','Specialized',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 12'),(SELECT strand_id FROM strands WHERE strand_code='ABM'),'1st Semester'),
('ABM-12-02','Business Finance','Specialized',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 12'),(SELECT strand_id FROM strands WHERE strand_code='ABM'),'1st Semester'),
('ABM-12-03','Organization and Management','Specialized',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 12'),(SELECT strand_id FROM strands WHERE strand_code='ABM'),'1st Semester'),
('ABM-12-04','Principles of Marketing','Specialized',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 12'),(SELECT strand_id FROM strands WHERE strand_code='ABM'),'2nd Semester'),
('ABM-12-05','Business Enterprise Simulation','Specialized',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 12'),(SELECT strand_id FROM strands WHERE strand_code='ABM'),'2nd Semester'),
('STEM-11-01','Pre-Calculus','Specialized',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),(SELECT strand_id FROM strands WHERE strand_code='STEM'),'1st Semester'),
('STEM-11-02','Basic Calculus','Specialized',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),(SELECT strand_id FROM strands WHERE strand_code='STEM'),'1st Semester'),
('STEM-11-03','General Biology 1','Specialized',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),(SELECT strand_id FROM strands WHERE strand_code='STEM'),'2nd Semester'),
('STEM-11-04','General Biology 2','Specialized',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),(SELECT strand_id FROM strands WHERE strand_code='STEM'),'2nd Semester'),
('STEM-12-01','General Physics 1','Specialized',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 12'),(SELECT strand_id FROM strands WHERE strand_code='STEM'),'1st Semester'),
('STEM-12-02','General Physics 2','Specialized',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 12'),(SELECT strand_id FROM strands WHERE strand_code='STEM'),'1st Semester'),
('STEM-12-03','General Chemistry 1','Specialized',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 12'),(SELECT strand_id FROM strands WHERE strand_code='STEM'),'1st Semester'),
('STEM-12-04','General Chemistry 2','Specialized',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 12'),(SELECT strand_id FROM strands WHERE strand_code='STEM'),'2nd Semester'),
('STEM-12-05','Research / Capstone Project','Specialized',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 12'),(SELECT strand_id FROM strands WHERE strand_code='STEM'),'2nd Semester'),
('HUMSS-11-01','Creative Writing / Malikhaing Pagsulat','Specialized',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),(SELECT strand_id FROM strands WHERE strand_code='HUMSS'),'1st Semester'),
('HUMSS-11-02','Creative Nonfiction','Specialized',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),(SELECT strand_id FROM strands WHERE strand_code='HUMSS'),'1st Semester'),
('HUMSS-11-03','Introduction to World Religions and Belief Systems','Specialized',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),(SELECT strand_id FROM strands WHERE strand_code='HUMSS'),'2nd Semester'),
('HUMSS-11-04','Philippine Politics and Governance','Specialized',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),(SELECT strand_id FROM strands WHERE strand_code='HUMSS'),'2nd Semester'),
('HUMSS-12-01','Community Engagement, Solidarity and Citizenship','Specialized',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 12'),(SELECT strand_id FROM strands WHERE strand_code='HUMSS'),'1st Semester'),
('HUMSS-12-02','Disciplines and Ideas in the Social Sciences','Specialized',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 12'),(SELECT strand_id FROM strands WHERE strand_code='HUMSS'),'1st Semester'),
('HUMSS-12-03','Disciplines and Ideas in the Applied Social Sciences','Specialized',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 12'),(SELECT strand_id FROM strands WHERE strand_code='HUMSS'),'1st Semester'),
('HUMSS-12-04','Trends, Networks, and Critical Thinking in the 21st Century','Specialized',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 12'),(SELECT strand_id FROM strands WHERE strand_code='HUMSS'),'2nd Semester'),
('HUMSS-12-05','Work Immersion / Research / Culminating Activity','Specialized',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 12'),(SELECT strand_id FROM strands WHERE strand_code='HUMSS'),'2nd Semester'),
('GAS-11-01','Academic Elective 1 (school-offered)','Specialized',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),(SELECT strand_id FROM strands WHERE strand_code='GAS'),'1st Semester'),
('GAS-11-02','Academic Elective 2 (school-offered)','Specialized',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),(SELECT strand_id FROM strands WHERE strand_code='GAS'),'2nd Semester'),
('GAS-12-01','Academic Elective 3 (school-offered)','Specialized',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 12'),(SELECT strand_id FROM strands WHERE strand_code='GAS'),'1st Semester'),
('GAS-12-02','Academic Elective 4 (school-offered)','Specialized',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 12'),(SELECT strand_id FROM strands WHERE strand_code='GAS'),'2nd Semester'),
('ADT-11-01','Creative Industries I: Arts and Design Appreciation and Production','Specialized',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),(SELECT strand_id FROM strands WHERE strand_code='ADT'),'1st Semester'),
('ADT-11-02','Creative Industries II: Performing Arts','Specialized',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),(SELECT strand_id FROM strands WHERE strand_code='ADT'),'1st Semester'),
('ADT-11-03','Creative Industries III: Visual Arts','Specialized',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),(SELECT strand_id FROM strands WHERE strand_code='ADT'),'2nd Semester'),
('ADT-12-01','Creative Industries IV: Media Arts','Specialized',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 12'),(SELECT strand_id FROM strands WHERE strand_code='ADT'),'1st Semester'),
('ADT-12-02','Applied Arts and Design','Specialized',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 12'),(SELECT strand_id FROM strands WHERE strand_code='ADT'),'1st Semester'),
('ADT-12-03','Exhibition / Production','Specialized',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 12'),(SELECT strand_id FROM strands WHERE strand_code='ADT'),'2nd Semester'),
('ADT-12-04','Work Immersion / Apprenticeship','Specialized',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 12'),(SELECT strand_id FROM strands WHERE strand_code='ADT'),'2nd Semester'),
('TVL-ICT-11-01','Computer Systems Servicing (CSS)','TVL specialization / competency',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),(SELECT strand_id FROM strands WHERE strand_code='TVL-ICT'),'1st Semester'),
('TVL-ICT-11-02','Programming','TVL specialization / competency',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),(SELECT strand_id FROM strands WHERE strand_code='TVL-ICT'),'1st Semester'),
('TVL-ICT-11-03','Web Development','TVL specialization / competency',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),(SELECT strand_id FROM strands WHERE strand_code='TVL-ICT'),'1st Semester'),
('TVL-ICT-11-04','Animation','TVL specialization / competency',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),(SELECT strand_id FROM strands WHERE strand_code='TVL-ICT'),'2nd Semester'),
('TVL-ICT-11-05','Computer Programming','TVL specialization / competency',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),(SELECT strand_id FROM strands WHERE strand_code='TVL-ICT'),'2nd Semester'),
('TVL-ICT-12-01','Work Immersion','TVL specialization / competency',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 12'),(SELECT strand_id FROM strands WHERE strand_code='TVL-ICT'),'2nd Semester'),
('TVL-HE-11-01','Cookery','TVL specialization / competency',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),(SELECT strand_id FROM strands WHERE strand_code='TVL-HE'),'1st Semester'),
('TVL-HE-11-02','Bread and Pastry Production','TVL specialization / competency',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),(SELECT strand_id FROM strands WHERE strand_code='TVL-HE'),'1st Semester'),
('TVL-HE-11-03','Food and Beverage Services','TVL specialization / competency',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),(SELECT strand_id FROM strands WHERE strand_code='TVL-HE'),'1st Semester'),
('TVL-HE-11-04','Housekeeping','TVL specialization / competency',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),(SELECT strand_id FROM strands WHERE strand_code='TVL-HE'),'2nd Semester'),
('TVL-HE-11-05','Caregiving','TVL specialization / competency',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),(SELECT strand_id FROM strands WHERE strand_code='TVL-HE'),'2nd Semester'),
('TVL-HE-11-06','Tourism Promotion Services','TVL specialization / competency',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 11'),(SELECT strand_id FROM strands WHERE strand_code='TVL-HE'),'2nd Semester'),
('TVL-HE-12-01','Work Immersion','TVL specialization / competency',3.0,(SELECT year_level_id FROM year_levels WHERE year_level_name='Grade 12'),(SELECT strand_id FROM strands WHERE strand_code='TVL-HE'),'2nd Semester');
