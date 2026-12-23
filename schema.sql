CREATE TABLE IF NOT EXISTS companies (
 id INT AUTO_INCREMENT PRIMARY KEY, code VARCHAR(16) UNIQUE NOT NULL,
 name VARCHAR(100) NOT NULL, contact VARCHAR(100) NOT NULL, active INT DEFAULT 1,
 zone VARCHAR(64) DEFAULT 'America/Sao_Paulo', plan VARCHAR(60) DEFAULT '480,480,480,480,480,0,0',
 pause_min INT DEFAULT 0, bonus INT DEFAULT 50
);
CREATE TABLE IF NOT EXISTS accounts (
 id INT AUTO_INCREMENT PRIMARY KEY, cid INT NOT NULL, login VARCHAR(32) NOT NULL,
 nickname VARCHAR(80) NOT NULL, kind VARCHAR(12) NOT NULL, secret VARCHAR(255) NOT NULL,
 temporary INT DEFAULT 1, revision INT DEFAULT 1, cents INT, UNIQUE(cid,login)
);
CREATE TABLE IF NOT EXISTS attempts (bucket VARCHAR(64) PRIMARY KEY, hits INT NOT NULL);
CREATE TABLE IF NOT EXISTS audit (
 id INT AUTO_INCREMENT PRIMARY KEY,cid INT NOT NULL,actor INT NOT NULL,
 subject INT NOT NULL, action_name VARCHAR(32) NOT NULL, created DATETIME NOT NULL
);
CREATE TABLE IF NOT EXISTS punches (
 id INT AUTO_INCREMENT PRIMARY KEY,cid INT NOT NULL,subject INT NOT NULL,
 event_type INT NOT NULL, moment DATETIME NOT NULL, created DATETIME NOT NULL,
 actor INT NOT NULL, reason VARCHAR(255) NOT NULL, original_id INT,
 token VARCHAR(64) NOT NULL UNIQUE, UNIQUE(cid,subject,moment,id), UNIQUE(cid,subject,original_id,id)
);
CREATE TABLE IF NOT EXISTS schedules (
 cid INT NOT NULL,subject INT NOT NULL,day_key CHAR(10) NOT NULL,
 minutes INT NOT NULL, PRIMARY KEY(cid,subject,day_key)
);
CREATE TABLE IF NOT EXISTS closures (
 cid INT NOT NULL,subject INT NOT NULL,period_key CHAR(7) NOT NULL,
 version_no INT NOT NULL, actor INT NOT NULL, created DATETIME NOT NULL,
 snapshot LONGTEXT NOT NULL, PRIMARY KEY(cid,subject,period_key,version_no)
);
CREATE TABLE IF NOT EXISTS pin_issues (
 id INT AUTO_INCREMENT PRIMARY KEY, created DATETIME NOT NULL
);
CREATE TABLE IF NOT EXISTS salary_policy (
 cid INT PRIMARY KEY, enabled INT NOT NULL, notice_version VARCHAR(16) NOT NULL, updated DATETIME NOT NULL
);
CREATE TABLE IF NOT EXISTS salary_months (
 cid INT NOT NULL, subject INT NOT NULL, period_key CHAR(7) NOT NULL,
 salary_cents INT NOT NULL, divisor_hours INT NOT NULL,
 PRIMARY KEY(cid,subject,period_key)
);
CREATE TABLE IF NOT EXISTS salary_closures (
 cid INT NOT NULL, subject INT NOT NULL, period_key CHAR(7) NOT NULL, version_no INT NOT NULL,
 salary_cents INT NOT NULL, divisor_hours INT NOT NULL, extra_cents BIGINT NOT NULL,
 PRIMARY KEY(cid,subject,period_key,version_no)
);
CREATE TABLE IF NOT EXISTS salary_profiles (
 cid INT NOT NULL, subject INT NOT NULL, salary_cents INT NOT NULL, divisor_hours INT NOT NULL,
 pay_mode VARCHAR(12) NOT NULL, updated DATETIME NOT NULL,
 PRIMARY KEY(cid,subject)
);
CREATE TABLE IF NOT EXISTS salary_modes (
 cid INT NOT NULL, subject INT NOT NULL, period_key CHAR(7) NOT NULL, version_no INT NOT NULL,
 pay_mode VARCHAR(12) NOT NULL, discount_cents BIGINT NOT NULL,
 PRIMARY KEY(cid,subject,period_key,version_no)
);
CREATE TABLE IF NOT EXISTS pin_requests (
 cid INT NOT NULL, subject INT NOT NULL, created BIGINT NOT NULL,
 status VARCHAR(12) NOT NULL, expires BIGINT NOT NULL,
 PRIMARY KEY(cid,subject)
);
CREATE TABLE IF NOT EXISTS pin_limits (
 bucket VARCHAR(64) PRIMARY KEY, hits INT NOT NULL, expires BIGINT NOT NULL
);
CREATE TABLE IF NOT EXISTS shifts (
 cid INT NOT NULL, subject INT NOT NULL, slot_key VARCHAR(10) NOT NULL,
 starts VARCHAR(5), ends VARCHAR(5), minutes INT NOT NULL, pause_min INT NOT NULL,
 PRIMARY KEY(cid,subject,slot_key)
);
CREATE TABLE IF NOT EXISTS print_names (
 cid INT NOT NULL, subject INT NOT NULL, alias_text VARCHAR(80) NOT NULL,
 PRIMARY KEY(cid,subject)
);
CREATE TABLE IF NOT EXISTS closure_sums (
 cid INT NOT NULL, subject INT NOT NULL, period_key CHAR(7) NOT NULL, version_no INT NOT NULL,
 expected INT NOT NULL, worked INT NOT NULL, extra INT NOT NULL, pending INT NOT NULL, until_day CHAR(10) NOT NULL,
 PRIMARY KEY(cid,subject,period_key,version_no)
);
CREATE TABLE IF NOT EXISTS staff_breaks (
 cid INT NOT NULL, subject INT NOT NULL, ended CHAR(10) NOT NULL, resumed CHAR(10),
 PRIMARY KEY(cid,subject,ended)
);
CREATE TABLE IF NOT EXISTS store_days (
 cid INT NOT NULL, day_key CHAR(10) NOT NULL, minutes INT NOT NULL,
 PRIMARY KEY(cid,day_key)
);
CREATE TABLE IF NOT EXISTS day_notes (
 cid INT NOT NULL, subject INT NOT NULL, day_key CHAR(10) NOT NULL, reason_code INT NOT NULL,
 hint VARCHAR(5), created DATETIME NOT NULL, status VARCHAR(12) NOT NULL,
 PRIMARY KEY(cid,subject,day_key)
);
CREATE TABLE IF NOT EXISTS company_origins (cid INT PRIMARY KEY, ref VARCHAR(40) NOT NULL, created DATETIME NOT NULL);
CREATE TABLE IF NOT EXISTS feedbacks (
 id INT AUTO_INCREMENT PRIMARY KEY, cid INT, role VARCHAR(12) NOT NULL, kind VARCHAR(12) NOT NULL, page VARCHAR(24) NOT NULL,
 message TEXT NOT NULL, contact VARCHAR(120), company_name VARCHAR(100), created DATETIME NOT NULL,
 delivered DATETIME, attempts INT NOT NULL DEFAULT 0, tried DATETIME
);
