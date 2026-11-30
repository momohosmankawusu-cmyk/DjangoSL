-- ============================================================
-- DjangoSpark SL — PostgreSQL Database Schema & Initial Data
-- Database Name: Django_Spark_SL
-- Limkokwing University of Creative Technology – Sierra Leone
-- ============================================================

-- Drop existing tables if re-importing
DROP TABLE IF EXISTS projects CASCADE;
DROP TABLE IF EXISTS mentorship_requests CASCADE;
DROP TABLE IF EXISTS forum_replies CASCADE;
DROP TABLE IF EXISTS forum_topics CASCADE;
DROP TABLE IF EXISTS user_progress CASCADE;
DROP TABLE IF EXISTS event_registrations CASCADE;
DROP TABLE IF EXISTS resources CASCADE;
DROP TABLE IF EXISTS events CASCADE;
DROP TABLE IF EXISTS users CASCADE;

-- 1. Users Table
CREATE TABLE users (
    id         SERIAL PRIMARY KEY,
    username   VARCHAR(50)  NOT NULL UNIQUE,
    email      VARCHAR(100) NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    full_name  VARCHAR(100) NOT NULL,
    role       VARCHAR(20)  NOT NULL DEFAULT 'member', -- 'member', 'mentor', 'admin'
    avatar     TEXT         DEFAULT NULL,
    bio        TEXT         DEFAULT NULL,
    interests  TEXT         DEFAULT NULL,
    phone      VARCHAR(30)  DEFAULT NULL,
    created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

-- 2. Events & Workshops Table
CREATE TABLE events (
    id          SERIAL PRIMARY KEY,
    title       VARCHAR(200) NOT NULL,
    description TEXT         NOT NULL,
    category    VARCHAR(50)  NOT NULL, -- 'Workshop', 'Training', 'Bootcamp', 'Webinar'
    event_date  TIMESTAMP    NOT NULL,
    location    VARCHAR(150) NOT NULL,
    speaker     VARCHAR(100) NOT NULL,
    capacity    INTEGER      DEFAULT 50,
    created_by  INTEGER      DEFAULT 1 REFERENCES users(id) ON DELETE SET NULL,
    created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

-- 3. Event Registrations Table
CREATE TABLE event_registrations (
    id            SERIAL PRIMARY KEY,
    event_id      INTEGER NOT NULL REFERENCES events(id) ON DELETE CASCADE,
    user_id       INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    status        VARCHAR(20) NOT NULL DEFAULT 'registered',
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT unique_event_user UNIQUE(event_id, user_id)
);

-- 4. Learning Resources & Tutorials Table
CREATE TABLE resources (
    id            SERIAL PRIMARY KEY,
    title         VARCHAR(200) NOT NULL,
    description   TEXT         NOT NULL,
    category      VARCHAR(50)  NOT NULL, -- 'Python Basics', 'Django Framework', 'Frontend & UI', 'DevOps & Git'
    resource_type VARCHAR(50)  NOT NULL, -- 'Tutorial', 'Video Guide', 'Cheatsheet', 'Project'
    link_url      TEXT         NOT NULL,
    difficulty    VARCHAR(20)  NOT NULL DEFAULT 'Beginner',
    created_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

-- 5. User Training Progress Table
CREATE TABLE user_progress (
    id           SERIAL PRIMARY KEY,
    user_id      INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    resource_id  INTEGER NOT NULL REFERENCES resources(id) ON DELETE CASCADE,
    completed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT unique_user_resource UNIQUE(user_id, resource_id)
);

-- 6. Community Forum Topics Table
CREATE TABLE forum_topics (
    id         SERIAL PRIMARY KEY,
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    title      VARCHAR(250) NOT NULL,
    category   VARCHAR(50)  NOT NULL,
    content    TEXT         NOT NULL,
    views      INTEGER      DEFAULT 0,
    created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

-- 7. Community Forum Replies Table
CREATE TABLE forum_replies (
    id         SERIAL PRIMARY KEY,
    topic_id   INTEGER NOT NULL REFERENCES forum_topics(id) ON DELETE CASCADE,
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    content    TEXT    NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 8. Mentorship Connections Table
CREATE TABLE mentorship_requests (
    id         SERIAL PRIMARY KEY,
    member_id  INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    mentor_id  INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    topic      VARCHAR(200) NOT NULL,
    message    TEXT         NOT NULL,
    status     VARCHAR(20)  NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

-- 9. Member & Learning Projects Showcase Table (Portfolio)
CREATE TABLE projects (
    id          SERIAL PRIMARY KEY,
    title       VARCHAR(180) NOT NULL,
    description TEXT         NOT NULL,
    category    VARCHAR(60)  NOT NULL DEFAULT 'Web Development',
    repo_url    VARCHAR(255) DEFAULT '',
    demo_url    VARCHAR(255) DEFAULT '',
    status      VARCHAR(20)  NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'completed', 'archived')),
    created_by  INTEGER      DEFAULT NULL REFERENCES users(id) ON DELETE SET NULL,
    created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- Initial Seed Data (Default Password for all: password123)
-- ============================================================

INSERT INTO users (username, email, password, full_name, role, bio, interests) VALUES
('admin', 'admin@djangogirls-sl.org', '$2y$10$W1jZ0vYx1z3vQ3b2Bf4b7eIqgUq7UvV0rX2qI8u4T6nZ9yH5h6rS2', 'Osman Kawusu Momoh (Lead)', 'admin', 'Lead Administrator and Developer for DjangoSpark SL community platform.', 'System Architecture, Django, Community Leadership'),
('aminata_sesay', 'aminata@techwomen.sl', '$2y$10$W1jZ0vYx1z3vQ3b2Bf4b7eIqgUq7UvV0rX2qI8u4T6nZ9yH5h6rS2', 'Aminata Sesay', 'mentor', 'Senior Python Developer with 6+ years experience mentoring women in tech.', 'Python, Django REST Framework, PostgreSQL'),
('fatmata_koroma', 'fatmata@djangogirls-sl.org', '$2y$10$W1jZ0vYx1z3vQ3b2Bf4b7eIqgUq7UvV0rX2qI8u4T6nZ9yH5h6rS2', 'Fatmata Koroma', 'mentor', 'Full-stack software engineer & open source contributor.', 'Frontend, UI/UX Design, Django'),
('mariama_conteh', 'mariama@gmail.com', '$2y$10$W1jZ0vYx1z3vQ3b2Bf4b7eIqgUq7UvV0rX2qI8u4T6nZ9yH5h6rS2', 'Mariama Conteh', 'member', 'Aspiring web developer excited to build my first blog application with Django.', 'Python Basics, Web Development'),
('isatu_kamara', 'isatu@gmail.com', '$2y$10$W1jZ0vYx1z3vQ3b2Bf4b7eIqgUq7UvV0rX2qI8u4T6nZ9yH5h6rS2', 'Isatu Kamara', 'member', 'Computer Science student learning backend development and databases.', 'Databases, APIs, Machine Learning');

INSERT INTO events (title, description, category, event_date, location, speaker, capacity) VALUES
('Django Girls Freetown 2026 Bootcamp', 'Hands-on beginner workshop to build your first Django web app.', 'Workshop', NOW() + INTERVAL '5 days', 'Limkokwing University Tech Lab / Freetown', 'Aminata Sesay & Osman Momoh', 45),
('Mastering Python Fundamentals for Web Developers', 'Interactive training on Python data structures, functions, and OOP.', 'Training', NOW() + INTERVAL '12 days', 'Virtual Zoom Room & Innovation Hub', 'Fatmata Koroma', 60),
('Introduction to Git, GitHub, and Open Source Collaboration', 'Learn how to version control your code and collaborate with teams.', 'Workshop', NOW() + INTERVAL '18 days', 'Freetown Tech Hub, 24 Siaka Stevens St', 'Osman Kawusu Momoh', 50),
('Building RESTful APIs with Django REST Framework', 'Deep dive into REST endpoints, serializers, and JWT authentication.', 'Bootcamp', NOW() + INTERVAL '28 days', 'Virtual Livestream & Lab 3', 'Guest Engineer (Andela Alumni)', 75);

INSERT INTO resources (title, description, category, resource_type, link_url, difficulty) VALUES
('Official Django Girls Tutorial (Updated)', 'Comprehensive tutorial to build a complete blog application from scratch.', 'Django Framework', 'Tutorial', 'https://tutorial.djangogirls.org/', 'Beginner'),
('Python for Absolute Beginners: Syntax & Flow Control', 'An interactive guide covering variables, loops, functions, and data structures.', 'Python Basics', 'Tutorial', 'https://docs.python.org/3/tutorial/', 'Beginner'),
('Modern CSS Grid and Flexbox for Responsive Layouts', 'Master layout techniques and glassmorphism web aesthetics.', 'Frontend & UI', 'Cheatsheet', 'https://developer.mozilla.org/en-US/docs/Learn/CSS', 'Beginner'),
('Django Models, ORM, and Database Migrations Guide', 'Learn how ORM works, creating relations, and executing migrations.', 'Django Framework', 'Video Guide', 'https://docs.djangoproject.com/en/stable/topics/db/', 'Intermediate'),
('Git & GitHub Cheatsheet for Collaborators', 'Essential commands for branching, merging, commits, and PRs.', 'DevOps & Git', 'Cheatsheet', 'https://education.github.com/git-cheat-sheet-education.pdf', 'Beginner');

INSERT INTO event_registrations (event_id, user_id, status) VALUES 
(1, 4, 'registered'),
(2, 4, 'registered'),
(1, 5, 'registered');

INSERT INTO user_progress (user_id, resource_id) VALUES 
(4, 1),
(4, 2),
(5, 2);

INSERT INTO forum_topics (user_id, title, category, content, views) VALUES
(1, 'Welcome to DjangoSpark SL – Official Community Portal! 🇸🇱🎉', 'General', 'We are thrilled to welcome all new and returning members to DjangoSpark SL! Here you can register for bootcamps, explore tutorials, connect with mentors, and collaborate.', 55),
(4, 'How to resolve database connection issues in local development?', 'Python & Django', 'Hi everyone! What are the best practices when setting up local database connections and environments?', 24);

INSERT INTO forum_replies (topic_id, user_id, content) VALUES
(1, 4, 'Thank you! Excited to learn Python and Django with the community!'),
(1, 2, 'Welcome Mariama! The mentors are here to support your journey.');

INSERT INTO mentorship_requests (member_id, mentor_id, topic, message, status) VALUES
(4, 2, 'Guidance on Django Models and Database Relationships', 'Hello Mentor Aminata, I would love 30 minutes of guidance on database relationships.', 'accepted');

INSERT INTO projects (title, description, category, repo_url, demo_url, status, created_by) VALUES
('Personal Portfolio Starter', 'A clean, responsive starter template for members to publish their first web development portfolio.', 'HTML/CSS', 'https://github.com/momohosmankawusu-cmyk/DjangoSL', 'http://localhost:8000', 'active', 1),
('Beginner Blog App Guide', 'Step-by-step sample project demonstrating Django models, forms, templates, and database storage.', 'Python / Django', 'https://github.com/example/beginner-blog', '', 'completed', 2),
('Student Attendance & Grade Tracker', 'PHP and PostgreSQL portal for university students to log lecture attendance and compute GPAs.', 'PHP & SQL', 'https://github.com/example/attendance-tracker', '', 'active', 3),
('Django Girls SL Community Portal', 'Official full-stack community management system with event RSVPs, mentorship, and learning trackers.', 'Full Stack', 'https://github.com/momohosmankawusu-cmyk/DjangoSL', 'http://localhost:8000', 'active', 1);
