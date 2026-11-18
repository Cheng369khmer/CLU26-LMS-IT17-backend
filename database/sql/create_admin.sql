-- Creates the first admin account (new schema from lms_a2.sql).
-- Run in phpMyAdmin AFTER importing lms_a2.sql (the `roles` table must already contain role 1 = admin).
--   email:    admin@clu.edu.kh
--   password: admin12345        <- demo password, change it before real use
--   phone:    000000000         <- placeholder, `phone` is NOT NULL in the new schema
-- Safe to run more than once: if this email already exists nothing is inserted.
-- (lms_a2.sql already creates this admin, so you only need this file to re-create it.)
-- Note: INSERT IGNORE is not used on purpose, because it would also hide a missing-role error.
USE `clu26_lms_it17`;

INSERT INTO `users` (`role_id`, `full_name`, `email`, `phone`, `password_hash`)
SELECT 1, 'Admin CLU-LMS', 'admin@clu.edu.kh', '000000000',
       '$2y$12$c/xxXrPQuUcE7DDnySvGGexJvispeg.h5LJDrbWuhij/dg9PzIYda'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `users` WHERE `email` = 'admin@clu.edu.kh');