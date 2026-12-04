-- 지혜로운빌딩 홈페이지 DB 스키마 + 초기 데이터
-- MySQL 8 / MariaDB 10.6 이상, utf8mb4
-- 사이트가 처음 DB에 연결될 때 자동으로 실행됩니다(app/db.php 의 migrate).
-- 직접 실행해도 되며, 여러 번 실행해도 안전합니다(IF NOT EXISTS / INSERT IGNORE).
-- 관리자 계정은 비밀번호 해시가 필요하므로 SQL이 아니라 배포 설정(ADMIN_PASSWORD)으로 만듭니다.

CREATE TABLE IF NOT EXISTS consults (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name          VARCHAR(50)  NOT NULL,
  phone         VARCHAR(20)  NOT NULL,
  agree_privacy TINYINT(1)   NOT NULL DEFAULT 0,
  status        VARCHAR(10)  NOT NULL DEFAULT '미확인',
  is_duplicate  TINYINT(1)   NOT NULL DEFAULT 0,
  notified      TINYINT(1)   NOT NULL DEFAULT 0,
  notify_error  VARCHAR(255) NULL,
  memo          TEXT         NULL,
  ip            VARCHAR(45)  NULL,
  user_agent    VARCHAR(255) NULL,
  created_at    DATETIME     NOT NULL,
  PRIMARY KEY (id),
  KEY idx_created (created_at),
  KEY idx_phone_created (phone, created_at),
  KEY idx_ip_created (ip, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS media_items (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  outlet     VARCHAR(50)  NOT NULL,
  label      VARCHAR(50)  NOT NULL DEFAULT '',
  title      VARCHAR(255) NOT NULL,
  url        VARCHAR(500) NOT NULL,
  sort_order INT          NOT NULL DEFAULT 0,
  is_visible TINYINT(1)   NOT NULL DEFAULT 1,
  created_at DATETIME     NOT NULL,
  PRIMARY KEY (id),
  KEY idx_order (sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
  `key`      VARCHAR(64) NOT NULL,
  `value`    TEXT        NULL,
  updated_at DATETIME    NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admins (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  login_id      VARCHAR(50)  NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  last_login_at DATETIME     NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_login (login_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
  ip           VARCHAR(45) NOT NULL,
  fails        INT         NOT NULL DEFAULT 0,
  locked_until DATETIME    NULL,
  updated_at   DATETIME    NOT NULL,
  PRIMARY KEY (ip)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 초기 데이터: 미디어 출연(최신순 = sort_order 오름차순)
INSERT IGNORE INTO media_items (id, outlet, label, title, url, sort_order, is_visible, created_at) VALUES
  (1, '요이땅', '유튜브', '"제발 몸만 와주세요" 월세 0원 가로수길, 노홍철이 최근 줍줍한 이유', 'https://www.youtube.com/watch?v=-8csONmZJ4g', 1, 1, NOW()),
  (2, '땅집고', '2026.04.28', '창업 3년 만에 2200억에 팔린 ''런베뮤'' 옆 디퓨저 회사의 비결', 'https://realty.chosun.com/site/data/html_dir/2026/04/28/2026042803381.html', 2, 1, NOW());

-- 초기 데이터: 설정
INSERT IGNORE INTO settings (`key`, `value`, updated_at) VALUES
  ('phone', '010-3008-1253', NOW()),
  ('youtube_url', 'https://youtu.be/quoDQGFdg1w', NOW()),
  ('sns_youtube', 'https://www.youtube.com/@지혜로운빌딩', NOW()),
  ('sns_instagram', 'https://www.instagram.com/ii1253ii', NOW()),
  ('sns_blog', 'https://blog.naver.com/ii1253ii', NOW()),
  ('sns_threads', 'https://www.threads.net/@ii1253ii', NOW()),
  ('notify_phone', '010-3008-1253', NOW()),
  ('notify_email', '', NOW()),
  ('retention_days', '365', NOW()),
  ('force_https', '0', NOW()),
  ('office_name', '', NOW()),
  ('office_address', '', NOW()),
  ('office_reg_no', '', NOW()),
  ('office_ceo', '', NOW()),
  ('naver_verify', '', NOW()),
  ('google_verify', '', NOW());
